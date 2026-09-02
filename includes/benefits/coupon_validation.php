<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Server-side entitlement validation for Wolve-managed coupons.
 *
 * Wolve creates shared-code coupons in WooCommerce (tier milestone coupons,
 * birthday, welcome and campaign coupons) where one coupon code is shared by
 * every member. The Wolve benefits box on checkout validates entitlement
 * against the platform before applying a coupon, but WooCommerce's native
 * "apply discount code" field performs no such check: anyone with the shared
 * code could use it, and a member who already redeemed theirs could keep
 * applying the code.
 *
 * This file hooks `woocommerce_coupon_is_valid` and asks the Wolve platform
 * whether the current customer may use the coupon being validated:
 *   - "not_ours" -> coupon is not managed by Wolve, never interfere
 *   - "allowed"  -> member is entitled, leave WooCommerce's verdict as-is
 *   - "denied"   -> block the coupon with a friendly message
 *
 * Any failure (timeout, non-200, unparseable body, endpoint not yet deployed)
 * FAILS OPEN: a Wolve outage must never block checkouts.
 */

/**
 * Per-request registry of coupon IDs we denied, so the
 * `woocommerce_coupon_error` filter can show a friendly message for them.
 *
 * @param string|null $coupon_id Pass a coupon ID to register it as denied.
 * @return array Denied coupon IDs as keys.
 */
function wolve_loyalty_coupon_denied_registry($coupon_id = null)
{
    static $denied = array();

    if ($coupon_id !== null) {
        $denied[strval($coupon_id)] = true;
    }

    return $denied;
}

/**
 * Fetch the entitlement verdict for a (customer, coupon) pair, with caching.
 *
 * The `woocommerce_coupon_is_valid` filter fires multiple times per page
 * load (cart recalculations), so successful verdicts are cached in a
 * transient for ~2 minutes. Failures are never cached in the transient –
 * only memoized for the current request so a slow/unreachable API is not
 * hit repeatedly within a single page load.
 *
 * @return string|null 'not_ours', 'allowed', 'denied' or null on failure.
 */
function wolve_loyalty_get_coupon_entitlement_verdict($coupon_id, $email, $phone_number)
{
    static $request_cache = array();

    $identity = !empty($email) ? $email : $phone_number;
    $cache_key = 'wolve_loyalty_cv_' . md5($identity . '|' . $coupon_id);

    if (array_key_exists($cache_key, $request_cache)) {
        return $request_cache[$cache_key];
    }

    $cached_verdict = get_transient($cache_key);
    if ($cached_verdict !== false) {
        $request_cache[$cache_key] = $cached_verdict;
        return $cached_verdict;
    }

    $wolve_loyalty_api = new Wolve_Loyalty_PlatformAPI();
    $verdict = $wolve_loyalty_api->validate_coupon_entitlement($coupon_id, $email, $phone_number);

    // Do NOT cache failures in the transient – fail open for this request
    // only, and re-check as soon as the platform is reachable again.
    if ($verdict !== null) {
        set_transient($cache_key, $verdict, 2 * MINUTE_IN_SECONDS);
    }

    $request_cache[$cache_key] = $verdict;

    return $verdict;
}

/**
 * Validate coupon entitlement against the Wolve platform.
 *
 * Hooked into `woocommerce_coupon_is_valid`.
 *
 * @param bool      $valid  WooCommerce's verdict so far.
 * @param WC_Coupon $coupon The coupon being validated.
 * @return bool
 */
function wolve_loyalty_validate_coupon_entitlement($valid, $coupon)
{
    // Keep the filter cheap outside the storefront cart/checkout path.
    if (!$valid) {
        return $valid;
    }
    if (is_admin() && !wp_doing_ajax()) {
        return $valid;
    }
    if (!function_exists('WC') || !class_exists('WC_Coupon')) {
        return $valid;
    }
    if (!($coupon instanceof WC_Coupon) || !$coupon->get_id()) {
        return $valid;
    }
    if (empty(wolve_loyalty_fetch_stored_api_key())) {
        return $valid;
    }

    $coupon_id = strval($coupon->get_id());

    // Identity: prefer the logged-in user's account email / Wolve phone.
    $email = Wolve_Loyalty_Auth::get_current_user_email();
    $phone_number = Wolve_Loyalty_Auth::get_current_user_phone_number();

    // Guests: fall back to the billing email on the WooCommerce session
    // customer, if the shopper has entered one during checkout.
    if (empty($email) && empty($phone_number) && !is_null(WC()->customer)) {
        $email = WC()->customer->get_billing_email();
    }

    // LIMITATION: the coupon-validate endpoint requires an identifier, so for
    // guests without any email/phone we cannot ask the platform who this
    // shopper is and cannot distinguish "not_ours" from "denied". We fail
    // open (allow) rather than risk blocking legitimate store campaign codes
    // for anonymous shoppers.
    if (empty($email) && empty($phone_number)) {
        // The filter fires multiple times per page load – log this once.
        static $guest_skip_logged = false;
        if (!$guest_skip_logged) {
            error_log('Wolve: coupon entitlement check skipped for coupon ' . $coupon_id . ' – no email/phone available (guest), failing open');
            $guest_skip_logged = true;
        }
        return $valid;
    }

    $verdict = wolve_loyalty_get_coupon_entitlement_verdict($coupon_id, $email, $phone_number);

    if ($verdict === 'denied') {
        // Log only on the first denial this request – the filter re-fires
        // on every cart recalculation.
        $already_denied = wolve_loyalty_coupon_denied_registry();
        if (!isset($already_denied[$coupon_id])) {
            error_log('Wolve: coupon ' . $coupon_id . ' denied by entitlement check');
        }
        wolve_loyalty_coupon_denied_registry($coupon_id);
        return false;
    }

    // "allowed", "not_ours" or a failed lookup (fail open) all leave the
    // original WooCommerce verdict untouched.
    return $valid;
}
add_filter('woocommerce_coupon_is_valid', 'wolve_loyalty_validate_coupon_entitlement', 10, 2);

/**
 * Show a friendly message when a coupon was blocked by the entitlement check.
 *
 * Hooked into `woocommerce_coupon_error`.
 *
 * @param string    $err      The error message WooCommerce would show.
 * @param int       $err_code The coupon error code.
 * @param WC_Coupon $coupon   The coupon the error relates to.
 * @return string
 */
function wolve_loyalty_coupon_denied_error_message($err, $err_code, $coupon)
{
    // Code 100 (E_WC_COUPON_INVALID_FILTERED) is what WooCommerce raises when
    // a `woocommerce_coupon_is_valid` filter returns false.
    if (intval($err_code) !== WC_Coupon::E_WC_COUPON_INVALID_FILTERED) {
        return $err;
    }

    if (!($coupon instanceof WC_Coupon)) {
        return $err;
    }

    $denied = wolve_loyalty_coupon_denied_registry();
    if (!isset($denied[strval($coupon->get_id())])) {
        return $err;
    }

    $message = get_option('wolve_loyalty_coupon_denied_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_coupon_denied_text'));
    if (empty($message)) {
        $message = __('This coupon is linked to your membership and is not currently available.', 'wolve-loyalty');
    }

    return $message;
}
add_filter('woocommerce_coupon_error', 'wolve_loyalty_coupon_denied_error_message', 10, 3);

/**
 * Invalidate cached entitlement verdicts for the coupons used on a completed
 * order, so a just-redeemed shared coupon is re-checked against the platform
 * immediately instead of riding out the remainder of the transient TTL.
 *
 * Hooked into `woocommerce_thankyou`, matching the existing post-order
 * cleanup in benefits_display.php.
 *
 * @param int $order_id The completed order ID.
 */
function wolve_loyalty_clear_coupon_entitlement_cache($order_id)
{
    if (!function_exists('wc_get_order')) {
        return;
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }

    $coupon_codes = $order->get_coupon_codes();
    if (empty($coupon_codes)) {
        return;
    }

    // Every identity this shopper may have been validated under.
    $identities = array_filter(array_unique(array(
        Wolve_Loyalty_Auth::get_current_user_email(),
        Wolve_Loyalty_Auth::get_current_user_phone_number(),
        $order->get_billing_email(),
    )));

    foreach ($coupon_codes as $coupon_code) {
        $coupon_id = wc_get_coupon_id_by_code($coupon_code);
        if (!$coupon_id) {
            continue;
        }

        foreach ($identities as $identity) {
            delete_transient('wolve_loyalty_cv_' . md5($identity . '|' . strval($coupon_id)));
        }
    }
}
add_action('woocommerce_thankyou', 'wolve_loyalty_clear_coupon_entitlement_cache', 10);

?>
