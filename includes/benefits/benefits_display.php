<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    require_once plugin_dir_path(__FILE__) . '../platform-api.php';
});

function wolve_loyalty_display_benefits()
{

    $wolve_loyalty_api = new Wolve_Loyalty_PlatformAPI();
    $wolve_loyalty_benefits = $wolve_loyalty_api->get_loyalty_rewards();

    // Check if data is retrieved
    if (empty($wolve_loyalty_benefits)) {
        echo '<p>' . esc_html__( 'No benefits available at this time.', 'wolve-loyalty' ) . '</p>';
        return;
    }

    ob_start(); ?>

<div class="wolve-loyalty-benefits-container">
    <h3><?php esc_html_e( 'Your benefits', 'wolve-loyalty' ); ?></h3>
    <label class="wolve-loyalty-benefit-item">
        <input type="radio" name="wolve_loyalty_benefit" value="0" data-wolve-loyalty-type="none"
            class="wolve-loyalty-benefit-use" checked>
        <div class="wolve-loyalty-benefit-details">
            <span class="wolve-loyalty-benefit-title"><?php esc_html_e( 'Dont use benefits', 'wolve-loyalty' ); ?></span>
        </div>
    </label>
    <?php foreach ($wolve_loyalty_benefits['cashpoints'] as $index => $cashpoint): ?>
    <label class="wolve-loyalty-benefit-item">
        <input type="radio" name="wolve_loyalty_benefit" value="<?php echo esc_attr($cashpoint['id']); ?>"
            data-wolve-loyalty-type="cashpoints" class="wolve-loyalty-benefit-use"
            data-wolve-loyalty-value="<?php echo esc_attr($cashpoint['points']); ?>">
        <div class="wolve-loyalty-benefit-details">
            <span class="wolve-loyalty-benefit-title">Bonus</span>
            <span class="notranslate" translate="no"><?php echo esc_html( $cashpoint['points'] . ' ' . $cashpoint['title'] ); ?></span>
        </div>
    </label>
    <?php endforeach; ?>

    <?php foreach ( $wolve_loyalty_benefits['coupons'] as $index => $coupon ) : ?>
        <?php
        $wolve_loyalty_benefit_id = $coupon['id'];
        // Some API payloads use externalId, others couponId – fall back gracefully.
        $wolve_loyalty_external_id = isset( $coupon['externalId'] ) ? $coupon['externalId'] : ( $coupon['couponId'] ?? '' );

        $wolve_loyalty_wccoupon   = new WC_Coupon( $wolve_loyalty_external_id );
        $wolve_loyalty_coupon_code = '';
        if ( $wolve_loyalty_wccoupon->get_id() ) {
            $wolve_loyalty_coupon_code = $wolve_loyalty_wccoupon->get_code();
        }

        // Decide how to display the amount
        $amount_display = $coupon['discountType'] === 'PERCENTAGE'
            ? $coupon['amount'] . '%'
            : $coupon['amount'] . ' kr';
        ?>
        <label class="wolve-loyalty-benefit-item <?php echo $coupon['status'] === 'EXPIRED' ? 'wolve-loyalty-expired' : ''; ?>">
            <input type="radio" name="wolve_loyalty_benefit" value="<?php echo esc_attr( $wolve_loyalty_external_id ); ?>"
                data-wolve-loyalty-type="coupon"
                data-wolve-loyalty-value="<?php echo esc_attr( $coupon['amount'] ); ?>"
                data-wolve-loyalty-coupon-code="<?php echo esc_attr( $wolve_loyalty_coupon_code ); ?>"
                data-wolve-loyalty-benefit-id="<?php echo esc_attr( $wolve_loyalty_benefit_id ); ?>"
                class="wolve-loyalty-benefit-use">
            <div class="wolve-loyalty-benefit-details">
                <span class="wolve-loyalty-benefit-title"><?php echo esc_html( $coupon['title'] ); ?></span>
                <span class="notranslate" translate="no"><?php echo esc_html( $amount_display ); ?></span>
            </div>
        </label>
    <?php endforeach; ?>

    <?php // ---------------- Tier information ----------------
    if ( ! empty( $wolve_loyalty_benefits['tier'] ) ) :
        $tier = $wolve_loyalty_benefits['tier'];
        $points_current = isset( $tier['points'] ) ? intval( $tier['points'] ) : 0;
        $points_to_next = isset( $tier['pointsUntilNextTier'] ) ? intval( $tier['pointsUntilNextTier'] ) : 0;
        ?>
        <label class="wolve-loyalty-benefit-item wolve-loyalty-tier-item" style="cursor:default;">
            <div class="wolve-loyalty-benefit-details">
                <span class="wolve-loyalty-benefit-title"><?php echo esc_html( $tier['title'] ); ?></span>
                <span class="notranslate" translate="no"><?php printf( 'Progress: %d / %d', $points_current, ( $points_current + $points_to_next ) ); ?></span>
                <small class="wolve-loyalty-tier-next"><?php printf( 'Next tier: %s', esc_html( $tier['currentTierName'] ) ); ?></small>
            </div>
        </label>
    <?php endif; ?>
</div>
<?php
        return ob_get_clean();
}

// Register the shortcode
add_shortcode('benefits_display', 'wolve_loyalty_display_benefits');

function wolve_loyalty_add_benefits_to_checkout()
{
    $allowed_tags = array(
        'input' => array(
            'type' => array(),
            'name' => array(),
            'value' => array(),
            'class' => array(),
            'id' => array(),
            'placeholder' => array(),
            'checked' => array(),
            'disabled' => array(),
            'data-wolve-loyalty-type' => array(),
            'data-wolve-loyalty-value' => array(),
            'data-wolve-loyalty-coupon-code' => array(),
            'data-wolve-loyalty-benefit-id' => array(),
        ),
        'div' => array(
            'class' => array(),
            'id' => array(),
        ),
        'label' => array(
            'for' => array(),
            'class' => array(),
        ),
        'span' => array(
            'class' => array(),
        ),
        'h3' => array(),
        'p' => array(),
        'br' => array(),
    );

    $benefits_content = wolve_loyalty_display_benefits();

    echo wp_kses($benefits_content, $allowed_tags);
}


add_action('woocommerce_before_checkout_form', 'wolve_loyalty_add_benefits_to_checkout', 5);

add_action('wp_ajax_wolve_loyalty_apply_benefit_discount', 'wolve_loyalty_apply_benefit_discount');
add_action('wp_ajax_nopriv_wolve_loyalty_apply_benefit_discount', 'wolve_loyalty_apply_benefit_discount');

/**
 * Apply Benefit Discount Based on POST Data
 */
function wolve_loyalty_apply_benefit_discount()
{
    error_log('(wolve_loyalty_apply_benefit_discount) runs');
    if (isset($_POST['wolve_loyalty_benefit_type'], $_POST['wolve_loyalty_benefit_value'], $_POST['wolve_loyalty_benefit_id'])) {
        $wolve_loyalty_benefit_type = sanitize_text_field($_POST['wolve_loyalty_benefit_type']);
        $wolve_loyalty_benefit_value = floatval($_POST['wolve_loyalty_benefit_value']);
        $wolve_loyalty_benefit_id = sanitize_text_field($_POST['wolve_loyalty_benefit_id']);
        error_log('(wolve_loyalty_apply_benefit_discount) benefit' . $wolve_loyalty_benefit_type . $wolve_loyalty_benefit_value . $wolve_loyalty_benefit_id);

        // Verify the nonce for security (assuming a nonce is sent)
        if (
            !isset($_POST['wolve_loyalty_apply_discount_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wolve_loyalty_apply_discount_nonce'])), 'wolve_loyalty_apply_discount_action')
        ) {
            error_log('Nonce verification failed.');
            wp_die(esc_html__('Security check failed.', 'wolve-loyalty'), '', ['response' => 403]);
        }

        // Validate the benefit_type against allowed values
        $allowed_benefit_types = ['cashpoints', 'coupon', 'none'];
        if (!in_array($wolve_loyalty_benefit_type, $allowed_benefit_types, true)) {
            error_log('Invalid benefit type received: ' . $wolve_loyalty_benefit_type);
            wp_die(esc_html__('Invalid benefit type.', 'wolve-loyalty'), '', ['response' => 400]);
        }

        $wolve_loyalty_applied_benefit = WC()->session->get('wolve_loyalty_applied_benefit');
        if ($wolve_loyalty_applied_benefit) {
            wolve_loyalty_remove_applied_benefit();
        }
        if ($wolve_loyalty_benefit_type === 'none') {
            wp_die();
        }

        $cart_total = WC()->cart->get_cart_contents_total();

        if ($wolve_loyalty_benefit_value >= $cart_total) {
            $new_value = $cart_total;
            $wolve_loyalty_benefit_value = $new_value;
        }

        // Only set wolve_loyalty_benefit_used if it is cashpoints
        if ($wolve_loyalty_benefit_type === 'cashpoints') {
            WC()->session->set('wolve_loyalty_benefit_discount', -$wolve_loyalty_benefit_value);
            WC()->session->set('wolve_loyalty_benefit_used', $wolve_loyalty_benefit_value);
        }
        if ($wolve_loyalty_benefit_type === 'coupon') {
            $wolve_loyalty_wccoupon = new WC_Coupon($wolve_loyalty_benefit_id);
            if ($wolve_loyalty_wccoupon->get_id()) {
                $wolve_loyalty_coupon_code = $wolve_loyalty_wccoupon->get_code();
                WC()->cart->apply_coupon($wolve_loyalty_coupon_code);
            }
        }
        WC()->session->set('wolve_loyalty_applied_benefit', ['benefit_type' => $wolve_loyalty_benefit_type, 'benefit_id' => $wolve_loyalty_benefit_id,]);
        
    }

    wp_die();
}



// Remove the discount
add_action('wp_ajax_wolve_loyalty_remove_benefit_discount', 'wolve_loyalty_remove_benefit_discount');
add_action('wp_ajax_nopriv_wolve_loyalty_remove_benefit_discount', 'wolve_loyalty_remove_benefit_discount');

function wolve_loyalty_remove_benefit_discount()
{
    error_log('(wolve_loyalty_remove_benefit_discount) runs');
    wolve_loyalty_remove_applied_benefit();
    wp_die();
}

function wolve_loyalty_remove_applied_benefit() {
    error_log('(wolve_loyalty_remove_applied_benefit) runs');

    $wolve_loyalty_applied_benefit = WC()->session->get('wolve_loyalty_applied_benefit');
     
    if ($wolve_loyalty_applied_benefit) {
        $wolve_loyalty_benefit_type = $wolve_loyalty_applied_benefit['benefit_type'];
        $wolve_loyalty_benefit_id = $wolve_loyalty_applied_benefit['benefit_id'];

        if ($wolve_loyalty_benefit_type === 'cashpoints') {
            WC()->session->__unset('wolve_loyalty_benefit_discount');
            WC()->session->__unset('wolve_loyalty_benefit_used');
        } elseif ($wolve_loyalty_benefit_type === 'coupon') {
            $wolve_loyalty_wccoupon = new WC_Coupon($wolve_loyalty_benefit_id);
            if ($wolve_loyalty_wccoupon->get_id()) {
                $wolve_loyalty_coupon_code = $wolve_loyalty_wccoupon->get_code();
                WC()->cart->remove_coupon($wolve_loyalty_coupon_code);
            }
        }

        WC()->session->__unset('wolve_loyalty_applied_benefit');
    } else {
        error_log('No applied benefit found in session.');
    }
}
// Apply the discount to the cart total
add_filter('woocommerce_cart_calculate_fees', 'wolve_loyalty_add_benefit_discount', 10, 1);

function wolve_loyalty_add_benefit_discount($cart)
{
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }

    $discount = WC()->session->get('wolve_loyalty_benefit_discount', 0);

    if ($discount != 0) {
        $cart->add_fee( __( 'Bonusprogram', 'wolve-loyalty' ), $discount );
    }
}

// Clear the benefit discount session data after order is completed
add_action('woocommerce_thankyou', 'wolve_loyalty_clear_benefit_discount_after_purchase');
function wolve_loyalty_clear_benefit_discount_after_purchase($order_id)
{
    WC()->session->__unset('wolve_loyalty_benefit_discount');
    WC()->session->__unset('wolve_loyalty_benefit_used'); // Clear bonus used session data
}

// Function to store the benefit discount in the order meta
add_action('woocommerce_checkout_create_order', 'wolve_loyalty_store_benefit_discount_in_order', 20, 2);
function wolve_loyalty_store_benefit_discount_in_order($order, $data)
{
    $discount = WC()->session->get('wolve_loyalty_benefit_discount', 0);
    $points_used = WC()->session->get('wolve_loyalty_benefit_used', 0);

    if ($discount != 0) {
        $order->update_meta_data('wolve_loyalty_benefit_discount', $discount);
        $order->update_meta_data('wolve_loyalty_points_used', $points_used);
    }
}

// Ensure the discount actually appears as an order fee even if cart fee was
// stripped by another plugin during checkout processing.
add_action( 'woocommerce_checkout_create_order', 'wolve_loyalty_copy_benefit_fee_to_order', 30, 2 );
function wolve_loyalty_copy_benefit_fee_to_order( $order, $data ) {
    $discount = WC()->session->get( 'wolve_loyalty_benefit_discount', 0 );
    if ( $discount != 0 ) {
        // Remove any pre-existing fee line with the same name to avoid dupes.
        foreach ( $order->get_items( 'fee' ) as $item_id => $fee_item ) {
            if ( $fee_item->get_name() === __( 'Bonusprogram', 'wolve-loyalty' ) ) {
                $order->remove_item( $item_id );
            }
        }

        $item = new WC_Order_Item_Fee();
        $item->set_name( __( 'Bonusprogram', 'wolve-loyalty' ) );
        $item->set_amount( $discount ); // negative value.
        $item->set_total( $discount );
        $order->add_item( $item );
    }
}

add_action('woocommerce_before_calculate_totals', 'wolve_loyalty_clear_benefit_discount_on_refresh');

function wolve_loyalty_clear_benefit_discount_on_refresh( $cart ) {

    /*
     * Avoid clearing the discount while the customer is interacting with the
     * cart / checkout or immediately after completing the order.  Only wipe
     * the temporary session keys on other front-end page loads.
     */

    if ( is_admin() || defined( 'DOING_AJAX' ) ) {
        return; // Backend and AJAX must keep session intact.
    }

    if ( is_cart() || is_checkout() || is_order_received_page() ) {
        return; // Keep discount visible until the order is finished.
    }

    WC()->session->__unset( 'wolve_loyalty_benefit_discount' );
    WC()->session->__unset( 'wolve_loyalty_benefit_used' );

    error_log( 'Wolve Loyalty: cleared benefit_discount outside cart/checkout.' );
}

function enqueue_wolve_loyalty_scripts()
{
    if (class_exists('WooCommerce')) {
        wp_enqueue_script('wc-cart');
        wp_enqueue_script('wc-checkout');
    }
    wp_enqueue_script('wolve-loyalty-benefits-script', plugin_dir_url(__FILE__) . 'benefits.js', array('jquery', 'wc-cart-fragments', 'wc-cart', 'wc-checkout'), '1.0', true);
    wp_enqueue_style('wolve-loyalty-benefits-display-styles', plugin_dir_url(__FILE__) . 'benefits.css');
    // Generate a nonce and pass it to JavaScript
    wp_localize_script('wolve-loyalty-benefits-script', 'wolveLoyaltyParams', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'apply_discount_nonce' => wp_create_nonce('wolve_loyalty_apply_discount_action'),
    ));
}
add_action('wp_enqueue_scripts', 'enqueue_wolve_loyalty_scripts');

?>