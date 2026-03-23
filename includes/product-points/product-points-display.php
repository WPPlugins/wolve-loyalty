<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    require_once plugin_dir_path(__FILE__) . '../platform-api.php';
});

function wolve_loyalty_product_points_shortcode($atts = [])
{
    // Parse shortcode attributes
    $atts = shortcode_atts([
        'product_id' => null,
        'show_if_zero' => 'no',
    ], $atts, 'wolve_loyalty_product_points');

    // Get product
    $product = null;
    if ($atts['product_id']) {
        // Use specified product ID
        $product = wc_get_product($atts['product_id']);
    } else {
        // Try to get current product
        global $product;
        if (!$product || !is_a($product, 'WC_Product')) {
            // If not on a product page, try to get from global post
            global $post;
            if ($post && $post->post_type === 'product') {
                $product = wc_get_product($post->ID);
            }
        }
    }

    // If no product found, return empty
    if (!$product || !is_a($product, 'WC_Product')) {
        return '';
    }

    // Get the product price
    $price = 0;
    if ($product->is_on_sale()) {
        $price = $product->get_sale_price();
    } else {
        $price = $product->get_regular_price();
    }

    // Handle variable products - get the lowest price
    if ($product->is_type('variable')) {
        $prices = $product->get_variation_prices();
        if (!empty($prices['price'])) {
            $price = min($prices['price']);
        }
    }

    // If no price, return empty or message
    if (!$price || $price <= 0) {
        return '';
    }

    // Get loyalty programs from API
    $wolve_loyalty_api = new Wolve_Loyalty_PlatformAPI();
    $loyalty_programs_response = $wolve_loyalty_api->get_loyalty_programs();

    // Handle the data wrapper from API response
    $loyalty_programs = [];
    if (isset($loyalty_programs_response['data']) && is_array($loyalty_programs_response['data'])) {
        $loyalty_programs = $loyalty_programs_response['data'];
    } elseif (is_array($loyalty_programs_response)) {
        // Fallback for backward compatibility if API changes
        $loyalty_programs = $loyalty_programs_response;
    }

    if (!$loyalty_programs || !is_array($loyalty_programs)) {
        return '';
    }

    // Find the active loyalty program with cashPoints
    $cashback_percentage = 0;
    $active_program_name = '';

    foreach ($loyalty_programs as $program) {
        // For tiered programs, get the cashpoints from the first tier (base tier)
        if (isset($program['type']) && $program['type'] === 'tiered' && isset($program['tiers']) && is_array($program['tiers'])) {
            if (isset($program['tiers'][0]['cashpoints'])) {
                $cashback_percentage = floatval($program['tiers'][0]['cashpoints']);
                $active_program_name = $program['title'] ?? '';
                // Continue checking for non-tiered programs with potentially higher rates
            }
        }

        // Check for direct cashPoints programs (these typically have priority)
        if (isset($program['cashPoints'])) {
            $cashback_percentage = floatval($program['cashPoints']);
            $active_program_name = $program['title'] ?? '';
            break; // Direct cashPoints programs take priority
        }
        // Also check for cashpoints with lowercase p for backward compatibility
        elseif (isset($program['cashpoints'])) {
            $cashback_percentage = floatval($program['cashpoints']);
            $active_program_name = $program['title'] ?? '';
            break;
        }
    }

    // If no cashback percentage found, return empty
    if ($cashback_percentage <= 0 && $atts['show_if_zero'] !== 'yes') {
        return '';
    }

    // Calculate points earned
    $points_earned = round(($price * $cashback_percentage) / 100);

    // Get customized text template
    $points_text_template = get_option('wolve_loyalty_points_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_points_text'));
    $display_style = get_option('wolve_loyalty_points_style', 'default');

    // Format the output
    ob_start();
    ?>
    <div class="wolve-loyalty-product-points <?php echo esc_attr('style-' . $display_style); ?>">
        <span class="wolve-loyalty-points-text">
            <?php
            if ($points_earned > 0) {
                // Replace {points} placeholder with actual points
                $display_text = str_replace('{points}', $points_earned, $points_text_template);
                echo esc_html($display_text);
            } else {
                echo __('No points available for this product', 'wolve-loyalty');
            }
            ?>
        </span>
    </div>
    <?php
    return ob_get_clean();
}

// Register the shortcode
add_shortcode('wolve_loyalty_product_points', 'wolve_loyalty_product_points_shortcode');

// Add points display automatically to single product pages (optional - can be disabled)
function wolve_loyalty_auto_display_product_points()
{
    // Check if auto-display is enabled
    $auto_display = get_option('wolve_loyalty_points_enabled', 'yes');

    if ($auto_display === 'yes') {
        echo wolve_loyalty_product_points_shortcode();
    }
}

// Hook to display after the product price
add_action('woocommerce_single_product_summary', 'wolve_loyalty_auto_display_product_points', 15);

// Enqueue styles for the product points display
function wolve_loyalty_enqueue_product_points_styles()
{
    if (is_product() || is_shop() || is_product_category()) {
        wp_enqueue_style(
            'wolve-loyalty-product-points',
            plugin_dir_url(__FILE__) . 'product-points.css',
            [],
            '1.0.0'
        );

        // Add inline CSS for custom colors
        wolve_loyalty_add_custom_points_css();
    }
}
add_action('wp_enqueue_scripts', 'wolve_loyalty_enqueue_product_points_styles');

// Generate custom CSS based on admin settings
function wolve_loyalty_add_custom_points_css()
{
    // Get custom colors from settings
    $bg_color = get_option('wolve_loyalty_points_bg_color', '#f5f5f5');
    $text_color = get_option('wolve_loyalty_points_text_color', '#2c3e50');
    $border_color = get_option('wolve_loyalty_points_border_color', '#e0e0e0');
    $display_style = get_option('wolve_loyalty_points_style', 'default');

    // Generate CSS
    $custom_css = "
        :root {
            --wolve-points-bg-color: {$bg_color};
            --wolve-points-text-color: {$text_color};
            --wolve-points-border-color: {$border_color};
        }

        .wolve-loyalty-product-points {
            background: {$bg_color} !important;
            color: {$text_color} !important;
            border-color: {$border_color} !important;
        }

        .wolve-loyalty-product-points .wolve-loyalty-points-text {
            color: {$text_color} !important;
        }
    ";

    // Add style-specific CSS
    if ($display_style === 'minimal') {
        $custom_css .= "
            .wolve-loyalty-product-points.style-minimal {
                background: transparent !important;
                border: none !important;
                border-bottom: 2px solid {$border_color} !important;
                border-radius: 0 !important;
                padding: 8px 0 !important;
            }
        ";
    } elseif ($display_style === 'accent') {
        // Calculate a lighter version of the background color
        $bg_color_lighter = wolve_loyalty_adjust_brightness($bg_color, 20);
        $custom_css .= "
            .wolve-loyalty-product-points.style-accent {
                background: linear-gradient(135deg, {$bg_color} 0%, {$bg_color_lighter} 100%) !important;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
            }
        ";
    }

    wp_add_inline_style('wolve-loyalty-product-points', $custom_css);
}

// Helper function to adjust color brightness
function wolve_loyalty_adjust_brightness($hex, $percent)
{
    // Remove # if present
    $hex = ltrim($hex, '#');

    // Convert to RGB
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));

    // Adjust brightness
    $r = min(255, max(0, $r + ($r * $percent / 100)));
    $g = min(255, max(0, $g + ($g * $percent / 100)));
    $b = min(255, max(0, $b + ($b * $percent / 100)));

    // Convert back to hex
    return '#' . sprintf('%02x%02x%02x', $r, $g, $b);
}

// AJAX handler for getting points for a specific product (useful for dynamic price changes)
add_action('wp_ajax_wolve_loyalty_get_product_points', 'wolve_loyalty_ajax_get_product_points');
add_action('wp_ajax_nopriv_wolve_loyalty_get_product_points', 'wolve_loyalty_ajax_get_product_points');

function wolve_loyalty_ajax_get_product_points()
{
    // Verify nonce if you implement one
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $variation_id = isset($_POST['variation_id']) ? intval($_POST['variation_id']) : 0;

    if (!$product_id) {
        wp_send_json_error(['message' => 'Invalid product ID']);
    }

    // Get the product
    $product = $variation_id ? wc_get_product($variation_id) : wc_get_product($product_id);

    if (!$product) {
        wp_send_json_error(['message' => 'Product not found']);
    }

    // Get price
    $price = $product->get_price();

    // Get loyalty programs
    $wolve_loyalty_api = new Wolve_Loyalty_PlatformAPI();
    $loyalty_programs_response = $wolve_loyalty_api->get_loyalty_programs();

    // Handle the data wrapper from API response
    $loyalty_programs = [];
    if (isset($loyalty_programs_response['data']) && is_array($loyalty_programs_response['data'])) {
        $loyalty_programs = $loyalty_programs_response['data'];
    } elseif (is_array($loyalty_programs_response)) {
        // Fallback for backward compatibility if API changes
        $loyalty_programs = $loyalty_programs_response;
    }

    if (!$loyalty_programs) {
        wp_send_json_error(['message' => 'Could not fetch loyalty programs']);
    }

    // Find cashback percentage
    $cashback_percentage = 0;
    foreach ($loyalty_programs as $program) {
        // For tiered programs, get the cashpoints from the first tier (base tier)
        if (isset($program['type']) && $program['type'] === 'tiered' && isset($program['tiers']) && is_array($program['tiers'])) {
            if (isset($program['tiers'][0]['cashpoints'])) {
                $cashback_percentage = floatval($program['tiers'][0]['cashpoints']);
                // Continue checking for non-tiered programs
            }
        }

        // Check for direct cashPoints programs (these typically have priority)
        if (isset($program['cashPoints'])) {
            $cashback_percentage = floatval($program['cashPoints']);
            break;
        } elseif (isset($program['cashpoints'])) {
            $cashback_percentage = floatval($program['cashpoints']);
            break;
        }
    }

    // Calculate points
    $points_earned = round(($price * $cashback_percentage) / 100);

    wp_send_json_success([
        'points' => $points_earned,
        'percentage' => $cashback_percentage,
        'price' => $price,
        'message' => sprintf(__('Earn %d points', 'wolve-loyalty'), $points_earned)
    ]);
}

?>