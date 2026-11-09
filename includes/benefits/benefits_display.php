<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    require_once plugin_dir_path(__FILE__) . '../platform-api.php';
});

// Helper function to create lighter color for gradient
function wolve_adjust_hex_brightness($hex, $percent = 30) {
    // Remove # if present
    $hex = ltrim($hex, '#');

    // Convert to RGB
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));

    // Make brighter
    $r = min(255, $r + (255 - $r) * $percent / 100);
    $g = min(255, $g + (255 - $g) * $percent / 100);
    $b = min(255, $b + (255 - $b) * $percent / 100);

    // Convert back to hex
    return '#' . sprintf('%02x%02x%02x', $r, $g, $b);
}

function wolve_loyalty_display_benefits()
{

    $wolve_loyalty_api = new Wolve_Loyalty_PlatformAPI();
    $wolve_loyalty_benefits = $wolve_loyalty_api->get_loyalty_rewards();

    // Check if data is retrieved
    if (empty($wolve_loyalty_benefits)) {
        $no_available_rewards_text = get_option('wolve_loyalty_no_available_rewards_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_no_available_rewards_text'));
        echo '<p>' . esc_html($no_available_rewards_text) . '</p>';
        return;
    }

    ob_start(); 
    
    // Get custom benefits heading or use default
    $benefits_heading = get_option('wolve_loyalty_benefits_heading', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_benefits_heading'));

    // Get custom no rewards text or use default
    $no_rewards_text = get_option('wolve_loyalty_no_rewards_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_no_rewards_text'));

    // Get tile color settings
    $tile_bg_color = get_option('wolve_loyalty_tile_bg_color', '#ffffff');
    $tile_selected_bg_color = get_option('wolve_loyalty_tile_selected_bg_color', '#f0fbfa');
    $tile_accent_color = get_option('wolve_loyalty_tile_accent_color', '#5bcfde');
    $tile_border_color = get_option('wolve_loyalty_tile_border_color', '#e2e8f0');
    $tile_text_color = get_option('wolve_loyalty_tile_text_color', '#2d3748');
    $tile_text_secondary_color = get_option('wolve_loyalty_tile_text_secondary_color', '#718096');

    // Get stampcard color settings
    $stamp_filled_color = get_option('wolve_loyalty_stamp_filled_color', '#5bcfde');
    $stamp_empty_color = get_option('wolve_loyalty_stamp_empty_color', '#e0e0e0');
    $stamp_empty_border_color = get_option('wolve_loyalty_stamp_empty_border_color', '#cccccc');
    ?>

<div class="wolve-loyalty-benefits-container" style="--tile-bg: <?php echo esc_attr($tile_bg_color); ?>; --tile-selected-bg: <?php echo esc_attr($tile_selected_bg_color); ?>; --tile-accent: <?php echo esc_attr($tile_accent_color); ?>; --tile-border: <?php echo esc_attr($tile_border_color); ?>; --tile-text: <?php echo esc_attr($tile_text_color); ?>; --tile-text-secondary: <?php echo esc_attr($tile_text_secondary_color); ?>; --stamp-filled: <?php echo esc_attr($stamp_filled_color); ?>; --stamp-empty: <?php echo esc_attr($stamp_empty_color); ?>; --stamp-empty-border: <?php echo esc_attr($stamp_empty_border_color); ?>;">
    <h3><?php echo esc_html($benefits_heading); ?></h3>
    <label class="wolve-loyalty-benefit-item">
        <input type="radio" name="wolve_loyalty_benefit" value="0" data-wolve-loyalty-type="none"
            class="wolve-loyalty-benefit-use" checked>
        <div class="wolve-loyalty-benefit-details">
            <span
                class="wolve-loyalty-benefit-title"><?php echo esc_html($no_rewards_text); ?></span>
        </div>
    </label>
    <?php foreach ($wolve_loyalty_benefits['cashpoints'] as $index => $cashpoint): ?>
    <label class="wolve-loyalty-benefit-item">
        <input type="radio" name="wolve_loyalty_benefit" value="<?php echo esc_attr($cashpoint['id']); ?>"
            data-wolve-loyalty-type="cashpoints" class="wolve-loyalty-benefit-use"
            data-wolve-loyalty-value="<?php echo esc_attr($cashpoint['pointsAsCurrency']); ?>"
            data-wolve-loyalty-points="<?php echo esc_attr($cashpoint['points']); ?>">
        <div class="wolve-loyalty-benefit-details">
            <span class="wolve-loyalty-benefit-title">Bonus</span>
            <span class="notranslate"
                translate="no"><?php echo esc_html( $cashpoint['points'] . ' ' . $cashpoint['title'] ); ?></span>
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
    <label
        class="wolve-loyalty-benefit-item <?php echo $coupon['status'] === 'EXPIRED' ? 'wolve-loyalty-expired' : ''; ?>">
        <input type="radio" name="wolve_loyalty_benefit" value="<?php echo esc_attr( $wolve_loyalty_external_id ); ?>"
            data-wolve-loyalty-type="coupon" data-wolve-loyalty-value="<?php echo esc_attr( $coupon['amount'] ); ?>"
            data-wolve-loyalty-coupon-code="<?php echo esc_attr( $wolve_loyalty_coupon_code ); ?>"
            data-wolve-loyalty-benefit-id="<?php echo esc_attr( $wolve_loyalty_benefit_id ); ?>"
            class="wolve-loyalty-benefit-use">
        <div class="wolve-loyalty-benefit-details">
            <span class="wolve-loyalty-benefit-title"><?php echo esc_html( $coupon['title'] ); ?></span>
            <span class="notranslate" translate="no"><?php echo esc_html( $amount_display ); ?></span>
        </div>
    </label>
    <?php endforeach; ?>

    <?php // ---------------- Tier information with progress bar ----------------
    if ( ! empty( $wolve_loyalty_benefits['tier'] ) ) :
        $tier = $wolve_loyalty_benefits['tier'];
        $points_current = isset( $tier['points'] ) ? intval( $tier['points'] ) : 0;
        $points_to_next = isset( $tier['pointsUntilNextTier'] ) ? intval( $tier['pointsUntilNextTier'] ) : 0;
        $points_total = $points_current + $points_to_next;
        $progress_percentage = $points_total > 0 ? ($points_current / $points_total) * 100 : 0;

        // Ensure minimum visible width if there's any progress
        if ($progress_percentage > 0 && $progress_percentage < 2) {
            $progress_percentage = 2; // Minimum 2% for visibility
        }

        // Get admin settings for progress bar
        $progress_enabled = get_option('wolve_loyalty_tier_progress_enabled', 'yes');
        $progress_color = get_option('wolve_loyalty_tier_progress_color', '#3de2c0');
        $progress_bg_color = get_option('wolve_loyalty_tier_progress_bg_color', '#e0e0e0');
        $progress_style = get_option('wolve_loyalty_tier_progress_style', 'default');

        // Get tier text customization settings
        $points_label = get_option('wolve_loyalty_tier_points_label', '');
        if (empty($points_label)) {
            $points_label = Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_label');
        }

        $points_format = get_option('wolve_loyalty_tier_points_format', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_format'));
        if (empty($points_format)) {
            $points_format = Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_format');
        }
        // Replace placeholders with actual values
        $formatted_points = str_replace(
            array('{current}', '{total}'),
            array($points_current, $points_total),
            $points_format
        );

        $next_tier_label = get_option('wolve_loyalty_tier_next_label', '');
        if (empty($next_tier_label)) {
            $next_tier_label = Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_next_label');
        }

        $points_remaining_format = get_option('wolve_loyalty_tier_points_remaining', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_remaining'));
        if (empty($points_remaining_format)) {
            $points_remaining_format = Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_remaining');
        }
        // Replace placeholder with actual points remaining
        $formatted_points_remaining = str_replace('{points_remaining}', number_format($points_to_next), $points_remaining_format);
        ?>
    <div class="wolve-loyalty-tier-card">
        <div class="wolve-loyalty-tier-title"><?php echo esc_html( $tier['title'] ); ?></div>
        <div class="wolve-loyalty-tier-points notranslate" translate="no"><?php echo esc_html( $points_label ) . ': ' . esc_html( $formatted_points ); ?></div>
        <?php if ($points_to_next > 0 && !empty($tier['nextTierName'])): // no next tier at the top ("Highest tier reached") ?>
        <div class="wolve-loyalty-tier-next-level"><?php echo esc_html( $next_tier_label ) . ': ' . esc_html( $tier['nextTierName'] ); ?></div>
        <?php endif; ?>
        <?php if ($points_to_next > 0): ?>
        <div class="wolve-loyalty-tier-remaining"><?php echo esc_html( $formatted_points_remaining ); ?></div>
        <?php endif; ?>

        <?php if ($progress_enabled === 'yes' && $points_to_next > 0): ?>
        <div class="wolve-tier-progress-container <?php echo esc_attr($progress_style); ?>">
            <div class="wolve-tier-progress-bar"
                 style="background-color: <?php echo esc_attr($progress_bg_color); ?>;">
                <div class="wolve-tier-progress-fill"
                     data-progress="<?php echo esc_attr($progress_percentage); ?>"
                     style="width: <?php echo esc_attr($progress_percentage); ?>%;
                            <?php if ($progress_style === 'gradient'): ?>
                                background: linear-gradient(90deg, <?php echo esc_attr($progress_color); ?> 0%, <?php echo esc_attr(wolve_adjust_hex_brightness($progress_color, 30)); ?> 100%);
                            <?php else: ?>
                                background-color: <?php echo esc_attr($progress_color); ?>;
                            <?php endif; ?>">
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php // ---------------- Stampcard display ----------------
    if (!empty($wolve_loyalty_benefits['stampCards'])) :
        foreach ($wolve_loyalty_benefits['stampCards'] as $stampcard) :
            $stamps_earned = isset($stampcard['purchasedAmount']) ? intval($stampcard['purchasedAmount']) : 0;
            $stamps_required = isset($stampcard['purchasesRequired']) ? intval($stampcard['purchasesRequired']) : 0;
            $available_rewards = isset($stampcard['availableRewards']) ? intval($stampcard['availableRewards']) : 0;
            ?>
    <div class="wolve-loyalty-stampcard">
        <div class="wolve-loyalty-stampcard-title"><?php echo esc_html($stampcard['title']); ?></div>
        <div class="wolve-loyalty-stamps-row">
            <?php for ($i = 0; $i < $stamps_required; $i++) : ?>
            <div class="wolve-loyalty-stamp <?php echo $i < $stamps_earned ? 'filled' : ''; ?>"></div>
            <?php endfor; ?>
            <span class="wolve-loyalty-stamp-progress"><?php echo esc_html($stamps_earned . '/' . $stamps_required); ?></span>
        </div>
        <?php if (!empty($stampcard['description'])) : ?>
        <div class="wolve-loyalty-stampcard-description"><?php echo esc_html($stampcard['description']); ?></div>
        <?php endif; ?>
    </div>
        <?php endforeach;
    endif; ?>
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
            'data-wolve-loyalty-points' => array(),
        ),
        'div' => array(
            'class' => array(),
            'id' => array(),
            'style' => array(),
            'data-progress' => array(),
            'role' => array(),
            'aria-valuenow' => array(),
            'aria-valuemin' => array(),
            'aria-valuemax' => array(),
            'aria-label' => array(),
            'translate' => array(),
        ),
        'label' => array(
            'for' => array(),
            'class' => array(),
        ),
        'span' => array(
            'class' => array(),
            'style' => array(),
            'translate' => array(),
        ),
        'small' => array(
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
    if ( isset( $_POST['wolve_loyalty_benefit_type'], $_POST['wolve_loyalty_benefit_value'], $_POST['wolve_loyalty_benefit_id'] ) ) {
        $wolve_loyalty_benefit_type  = sanitize_text_field( $_POST['wolve_loyalty_benefit_type'] );
        $wolve_loyalty_benefit_value = floatval( $_POST['wolve_loyalty_benefit_value'] ); // monetary value (pointsAsCurrency)
        $wolve_loyalty_benefit_id   = sanitize_text_field( $_POST['wolve_loyalty_benefit_id'] );

        // Optional: actual points count submitted by the front-end.
        $wolve_loyalty_points_amount = isset( $_POST['wolve_loyalty_points_amount'] )
            ? intval( $_POST['wolve_loyalty_points_amount'] )
            : 0;

        error_log( '(wolve_loyalty_apply_benefit_discount) benefit ' . $wolve_loyalty_benefit_type . ' ' . $wolve_loyalty_benefit_value . ' (id ' . $wolve_loyalty_benefit_id . ')' );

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

        // SECURITY FIX: Validate benefit value against user's actual available rewards from API
        // Never trust client-submitted discount amounts
        $wolve_loyalty_api = new Wolve_Loyalty_PlatformAPI();
        $wolve_loyalty_benefits = $wolve_loyalty_api->get_loyalty_rewards();

        if (empty($wolve_loyalty_benefits)) {
            error_log('Unable to fetch user loyalty rewards for validation');
            wp_die(esc_html__('Unable to verify rewards. Please try again.', 'wolve-loyalty'), '', ['response' => 400]);
        }

        $is_valid_benefit = false;
        $server_benefit_value = 0;

        // Validate cashpoints
        if ($wolve_loyalty_benefit_type === 'cashpoints') {
            if (isset($wolve_loyalty_benefits['cashpoints']) && is_array($wolve_loyalty_benefits['cashpoints'])) {
                foreach ($wolve_loyalty_benefits['cashpoints'] as $cashpoint) {
                    if ($cashpoint['id'] == $wolve_loyalty_benefit_id) {
                        // Use the server-side value, not the client-submitted value
                        $server_benefit_value = floatval($cashpoint['pointsAsCurrency']);
                        $is_valid_benefit = true;
                        break;
                    }
                }
            }

            if (!$is_valid_benefit) {
                error_log('Invalid cashpoint benefit ID: ' . $wolve_loyalty_benefit_id);
                wp_die(esc_html__('Invalid cashpoint reward selected.', 'wolve-loyalty'), '', ['response' => 400]);
            }

            // Security: Use server-validated value, not client value
            $wolve_loyalty_benefit_value = $server_benefit_value;
        }

        // Validate coupons
        if ($wolve_loyalty_benefit_type === 'coupon') {
            if (isset($wolve_loyalty_benefits['coupons']) && is_array($wolve_loyalty_benefits['coupons'])) {
                foreach ($wolve_loyalty_benefits['coupons'] as $coupon) {
                    $coupon_external_id = isset($coupon['externalId']) ? $coupon['externalId'] : ($coupon['couponId'] ?? '');
                    if ($coupon_external_id == $wolve_loyalty_benefit_id) {
                        // Verify coupon is not expired
                        if (isset($coupon['status']) && $coupon['status'] === 'EXPIRED') {
                            error_log('Attempted to use expired coupon: ' . $wolve_loyalty_benefit_id);
                            wp_die(esc_html__('This coupon has expired.', 'wolve-loyalty'), '', ['response' => 400]);
                        }
                        $is_valid_benefit = true;
                        break;
                    }
                }
            }

            if (!$is_valid_benefit) {
                error_log('Invalid coupon benefit ID: ' . $wolve_loyalty_benefit_id);
                wp_die(esc_html__('Invalid coupon reward selected.', 'wolve-loyalty'), '', ['response' => 400]);
            }
        }

        $cart_total = WC()->cart->get_cart_contents_total();

        // Cap discount only for cashpoints so we never over-discount.
        if ( $wolve_loyalty_benefit_type === 'cashpoints' && $wolve_loyalty_benefit_value > $cart_total ) {
            $wolve_loyalty_benefit_value = $cart_total;
        }

        /* ---------------------------------------------------------------
         * Apply Cash-points discount (negative fee line)
         * -------------------------------------------------------------*/
        if ( $wolve_loyalty_benefit_type === 'cashpoints' ) {
            // Store negative value as cart fee.
            WC()->session->set( 'wolve_loyalty_benefit_discount', -$wolve_loyalty_benefit_value );

            // Send in points as pointsAsCurrency
            $points_used =  $wolve_loyalty_benefit_value;
            WC()->session->set( 'wolve_loyalty_benefit_used', $points_used );

            error_log('Applied cashpoint discount - Server validated value: ' . $wolve_loyalty_benefit_value);
        }

        /* ---------------------------------------------------------------
         * Apply Coupon discount (unchanged)
         * -------------------------------------------------------------*/
        if ($wolve_loyalty_benefit_type === 'coupon') {
            $wolve_loyalty_wccoupon = new WC_Coupon($wolve_loyalty_benefit_id);
            if ($wolve_loyalty_wccoupon->get_id()) {
                $wolve_loyalty_coupon_code = $wolve_loyalty_wccoupon->get_code();
                WC()->cart->apply_coupon($wolve_loyalty_coupon_code);
            }
        }

        // Remember what benefit is currently applied.
        WC()->session->set( 'wolve_loyalty_applied_benefit', [
            'benefit_type' => $wolve_loyalty_benefit_type,
            'benefit_id'   => $wolve_loyalty_benefit_id,
        ] );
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
        error_log('No applied rewards found in session.');
    }
}

/**
 * Filter to remove tax from loyalty discount fees
 * This is needed because WooCommerce always applies tax to negative fees (discounts)
 */
add_filter('woocommerce_cart_totals_get_fees_from_cart_taxes', 'wolve_loyalty_remove_tax_from_discount_fees', 10, 2);
function wolve_loyalty_remove_tax_from_discount_fees($fee_taxes, $fee) {
    // Check if this is our loyalty discount (negative fee with our specific name)
    if ($fee->name === __('Bonusprogram', 'wolve-loyalty') && $fee->amount < 0) {
        // Return empty array to indicate no tax should be applied
        return array();
    }
    return $fee_taxes;
}

/**
 * Alternative filter to set fee as non-taxable
 */
add_filter('woocommerce_cart_fee_taxes', 'wolve_loyalty_remove_fee_taxes', 10, 2);
function wolve_loyalty_remove_fee_taxes($taxes, $fee) {
    // Check if this is our loyalty discount
    if ($fee->object->name === __('Bonusprogram', 'wolve-loyalty') && $fee->object->amount < 0) {
        // Return empty taxes array
        return array();
    }
    return $taxes;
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
        // Check if we need to compensate for tax
        // If store has tax enabled and prices include tax, we may need to adjust
        $compensate_for_tax = get_option('wolve_loyalty_compensate_tax', 'yes');

        if ($compensate_for_tax === 'yes' && $discount < 0) {
            // Get the tax rate (assuming standard rate)
            $tax_rates = WC_Tax::get_rates();
            if (!empty($tax_rates)) {
                $tax_rate = array_shift($tax_rates);
                $rate = isset($tax_rate['rate']) ? $tax_rate['rate'] : 0;

                if ($rate > 0) {
                    // Adjust discount to compensate for tax that will be added
                    // If tax is 25%, we need to reduce discount by factor of 1.25
                    $tax_factor = 1 + ($rate / 100);
                    $discount = $discount / $tax_factor;
                }
            }
        }

        // Add false as 3rd parameter to mark as non-taxable, empty string as 4th for tax class
        $cart->add_fee( __( 'Bonusprogram', 'wolve-loyalty' ), $discount, false, '' );
    }
}

/**
 * Clear the stored benefit data only after the order is safely completed.
 *
 * We use the `woocommerce_thankyou` hook which fires on the order-received
 * page, ensuring the WooCommerce order object has already been written to the
 * database (so reading the session here is still safe if you need to deduct
 * loyalty points, etc.).
 */
function wolve_loyalty_clear_discount_after_order( $order_id ) {
    // Discount lines.
    WC()->session->__unset( 'wolve_loyalty_benefit_discount' );
    WC()->session->__unset( 'wolve_loyalty_benefit_used' );

    // Metadata used to remember what kind of benefit was applied.
    WC()->session->__unset( 'wolve_loyalty_applied_benefit' );

    error_log( 'Wolve Loyalty: cleared benefit session data after order #' . $order_id );
}
add_action( 'woocommerce_thankyou', 'wolve_loyalty_clear_discount_after_order', 10 );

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

/*
 * Deprecated: copying benefit fee to the order object at checkout creation.
 *
 * The following hook and callback have been disabled in favour of letting the
 * native WooCommerce cart-fee mechanism store the fee line automatically.
 */

// add_action( 'woocommerce_checkout_create_order',
//             'wolve_loyalty_copy_benefit_fee_to_order', 30, 2 );
//
// function wolve_loyalty_copy_benefit_fee_to_order( $order, $data ) {
//     $discount = WC()->session->get( 'wolve_loyalty_benefit_discount', 0 );
//     if ( $discount != 0 ) {
//         // Remove any pre-existing fee line with the same name to avoid dupes.
//         foreach ( $order->get_items( 'fee' ) as $item_id => $fee_item ) {
//             if ( $fee_item->get_name() === __( 'Bonusprogram', 'wolve-loyalty' ) ) {
//                 $order->remove_item( $item_id );
//             }
//         }
//
//         $item = new WC_Order_Item_Fee();
//         $item->set_name( __( 'Bonusprogram', 'wolve-loyalty' ) );
//         $item->set_amount( $discount ); // negative value.
//         $item->set_total( $discount );
//         $order->add_item( $item );
//     }
// }

# Disabled – we now clear the discount exclusively after the order is finished.
// add_action('woocommerce_before_calculate_totals', 'wolve_loyalty_clear_benefit_discount_on_refresh');

function enqueue_wolve_loyalty_scripts()
{
    if (class_exists('WooCommerce')) {
        wp_enqueue_script('wc-cart');
        wp_enqueue_script('wc-checkout');
    }
    wp_enqueue_script('wolve-loyalty-benefits-script', plugin_dir_url(__FILE__) . 'benefits.js', array('jquery', 'wc-cart-fragments', 'wc-cart', 'wc-checkout'), '1.0', true);
    wp_enqueue_style('wolve-loyalty-benefits-display-styles', plugin_dir_url(__FILE__) . 'benefits.css', array(), '1.2');
    // Generate a nonce and pass it to JavaScript
    wp_localize_script('wolve-loyalty-benefits-script', 'wolveLoyaltyParams', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'apply_discount_nonce' => wp_create_nonce('wolve_loyalty_apply_discount_action'),
    ));
}
add_action('wp_enqueue_scripts', 'enqueue_wolve_loyalty_scripts');

/**
 * Clear the stored loyalty discount unless the shopper is actively in the
 * middle of the AJAX checkout flow.
 *
 * Runs on every normal page load via the `wp` hook (priority 9 – early, but
 * after query vars are set).  Skips WooCommerce internal AJAX requests so the
 * data stays available while an order is being created or paid.
 */
function wolve_loyalty_maybe_clear_discount() {
    /* 1 ▸ Never run in the back-end unless this is an Ajax request     *     that WooCommerce itself is handling. */
    if ( is_admin() && ! wp_doing_ajax() && ! defined( 'WC_DOING_AJAX' ) ) {
        return;
    }

    /* 2 ▸ Make sure the session object exists before touching it. */
    if ( ! function_exists( 'WC' ) || is_null( WC()->session ) ) {
        return;
    }

    /** ----- existing logic below this line ----- */

    // Skip clearing while WC's internal Ajax checkout is running.
    if ( wp_doing_ajax() || defined( 'WC_DOING_AJAX' ) ) {
        return;
    }

    // If we are not on cart/checkout, always clear.
    if ( ! is_cart() && ! is_checkout() ) {
        WC()->session->__unset( 'wolve_loyalty_discount' );
        return;
    }

    // On cart/checkout only keep the key when the request says so.
    if ( empty( $_REQUEST['wolve_loyalty_use_benefit'] ) ) {
        WC()->session->__unset( 'wolve_loyalty_discount' );
    }
}

add_action( 'wp', 'wolve_loyalty_maybe_clear_discount', 9 );

?>