<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue Front-End Scripts and Styles
 */
function wolve_loyalty_enqueue_scripts()
{
    wp_enqueue_script(
        'wolve-loyalty-script',
        plugin_dir_url(__FILE__) . 'js/wolve-loyalty.js',
        array(),
        '1.0',
        true
    );

    wp_localize_script(
        'wolve-loyalty-script',
        'wolveLoyaltyAjax',
        array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wolve_loyalty_nonce'),
        )
    );
}
add_action('admin_enqueue_scripts', 'wolve_loyalty_enqueue_scripts');

/**
 * Add the Wolve Loyalty menu to the WordPress admin
 */
add_action('admin_menu', 'wolve_loyalty_menu');

function wolve_loyalty_menu()
{
    add_menu_page(
        'Wolve Loyalty', // Page title
        'Wolve Loyalty', // Menu title
        'manage_options', // Capability
        'wolve-loyalty', // Menu slug
        'wolve_loyalty_settings_page' // Callback function
    );
}

/**
 * Display the Wolve Loyalty settings page
 */
function wolve_loyalty_settings_page()
{
    // Unslash and sanitize the 'tab' parameter
    $tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'general';
    $is_connected = get_option('wolve_loyalty_is_connected', false);
    ?>
<div class="wrap">
    <h1><?php esc_html_e('Wolve Loyalty Settings', 'wolve-loyalty'); ?></h1>

    <?php settings_errors('wolve_loyalty_options'); // This will display the success/error messages ?>

    <h2 class="nav-tab-wrapper">
        <a href="<?php echo esc_url(add_query_arg(['page' => 'wolve-loyalty', 'tab' => 'general'])); ?>"
            class="nav-tab <?php echo esc_attr($tab === 'general' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('General Settings', 'woocommerce'); ?>
        </a>
        <a href="<?php echo esc_url(add_query_arg(['page' => 'wolve-loyalty', 'tab' => 'connect-and-activate'])); ?>"
            class="nav-tab <?php echo esc_attr($tab === 'connect-and-activate' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Connect and Activate', 'woocommerce'); ?>
        </a>
    </h2>
    <?php
        if ($tab === 'general') {
            ?>
    <form method="post" action="options.php">
        <?php
                settings_fields('wolve_loyalty_options');
                do_settings_sections('wolve-loyalty');
                ?>
        <div style="margin-top: 20px;">
            <?php submit_button(); ?>
            <div style="margin: 10px 0;">
                <h3 style="margin: 0;">Are you missing credentials?</h3>
            </div>
            <a href="https://www.wolve.ai/contact" target="_blank" class="button button-secondary">Get API Key</a>
        </div>
    </form>
    <?php // ---------------- Colours section inside General tab ---------------- ?>
    <?php wolve_loyalty_render_colors_section(); ?>
    <?php
        } elseif ($tab === 'connect-and-activate') {
            ?>

    <div id="wolve-loyalty-activation" style="margin-top: 20px;">
        <?php if ($is_connected): ?>
        <button id="wolve-loyalty-connect" class="button button-secondary" disabled>
            <?php esc_html_e('Connected', 'wolve-loyalty'); ?> <span style="color:green;">&#10004;</span>
        </button>

        <?php else: ?>
        <button id="wolve-loyalty-connect" class="button button-primary">
            <?php esc_html_e('Connect and Activate', 'wolve-loyalty'); ?>
        </button>

        <?php endif; ?>
        <button id="wolve-loyalty-reset" class="button button-secondary"
            style="display:<?php echo esc_attr($is_connected ? 'inline-block' : 'none'); ?>;">
            <?php esc_html_e('Reset Connection', 'wolve-loyalty'); ?>
        </button>
    </div>

    <div id="wolve-loyalty-message"
        style="display:<?php echo esc_attr($is_connected ? 'block' : 'none'); ?>; margin-top: 20px;">
    </div>

    <?php
        }
        ?>
</div>
<?php
}


/**
 * Register settings and add settings fields
 */
add_action('admin_init', 'wolve_loyalty_settings');

function wolve_loyalty_settings()
{
    register_setting('wolve_loyalty_options', 'wolve_loyalty_api_key', 'sanitize_text_field');
    register_setting('wolve_loyalty_options', 'wolve_loyalty_company_id', 'sanitize_text_field');
    register_setting('wolve_loyalty_options', 'wolve_loyalty_require_phone_field', 'absint');

    add_settings_section(
        'wolve_loyalty_main_section',
        'Main Settings',
        null,
        'wolve-loyalty'
    );

    add_settings_field(
        'wolve_loyalty_company_id',
        'Company ID',
        'wolve_loyalty_company_id_callback',
        'wolve-loyalty',
        'wolve_loyalty_main_section'
    );
    add_settings_field(
        'wolve_loyalty_api_key',
        'API Key',
        'wolve_loyalty_api_key_callback',
        'wolve-loyalty',
        'wolve_loyalty_main_section'
    );
    add_settings_field(
        'wolve_loyalty_require_phone_field',
        'Require Phone Number on Registration',
        'wolve_loyalty_require_phone_field_callback',
        'wolve-loyalty',
        'wolve_loyalty_main_section'
    );
}

// Callbacks for displaying fields
function wolve_loyalty_api_key_callback()
{
    $api_key = get_option('wolve_loyalty_api_key');
    echo "<input type='text' name='wolve_loyalty_api_key' value='" . esc_attr($api_key) . "' />";
}

function wolve_loyalty_company_id_callback()
{
    $company_id = get_option('wolve_loyalty_company_id');
    echo "<input type='text' name='wolve_loyalty_company_id' value='" . esc_attr($company_id) . "' />";
}

function wolve_loyalty_require_phone_field_callback()
{
    $option = get_option('wolve_loyalty_require_phone_field');
    echo "<input type='checkbox' name='wolve_loyalty_require_phone_field' value='1' " . checked(1, $option, false) . " /> Enable phone number field on registration";
}

/**
 * Process the saved settings
 */
function wolve_loyalty_process_saved_settings($option_name, $old_value, $value)
{
    // Check if the option name is relevant
    if ($option_name === 'wolve_loyalty_api_key' || $option_name === 'wolve_loyalty_company_id') {
        // Log the updated value
        error_log("Wolve Loyalty Plugin - $option_name updated to: $value");

        // Initialize the Wolveloyalty class and set the values
        if (class_exists('Wolveloyalty')) {
            $wolve_loyalty = new Wolveloyalty();

            if ($option_name === 'wolve_loyalty_api_key') {
                $wolve_loyalty->setApiKey($value);
            } elseif ($option_name === 'wolve_loyalty_company_id') {
                $wolve_loyalty->setCompanyId($value);
            }

            // Check if we should auto-connect after saving credentials
            $api_key = get_option('wolve_loyalty_api_key');
            $company_id = get_option('wolve_loyalty_company_id');
            $is_connected = get_option('wolve_loyalty_is_connected');
            
            // Check if both credentials exist and value has changed
            if (!empty($api_key) && !empty($company_id) && $old_value !== $value) {
                // If already connected, we need to reset and reconnect with new credentials
                if ($is_connected) {
                    error_log('Wolve Loyalty Plugin - Credentials changed while connected, resetting connection...');
                    $wolve_loyalty->setIsConnected(false);
                }
                
                error_log('Wolve Loyalty Plugin - Both credentials present, attempting auto-connect...');
                
                // Attempt to connect
                $response = $wolve_loyalty->connect_and_activate();
                
                if ($response && isset($response['success']) && $response['success']) {
                    $wolve_loyalty->setIsConnected(true);
                    add_settings_error('wolve_loyalty_options', 'settings_saved', 'Settings saved and connected successfully!', 'updated');
                    error_log('Wolve Loyalty Plugin - Auto-connect successful.');
                } else {
                    // Connection failed - ensure status is set to false
                    $wolve_loyalty->setIsConnected(false);
                    $error_message = isset($response['message']) ? $response['message'] : 'Connection failed';
                    add_settings_error('wolve_loyalty_options', 'settings_saved', 'Settings saved. ' . $error_message, 'error');
                    error_log('Wolve Loyalty Plugin - Auto-connect failed: ' . $error_message);
                }
            } else {
                // Just saved settings without connection attempt
                add_settings_error('wolve_loyalty_options', 'settings_saved', 'Settings saved successfully.', 'updated');
                error_log('Wolve Loyalty Plugin - Settings saved successfully.');
            }
        } else {
            add_settings_error('wolve_loyalty_options', 'class_not_found', 'Wolveloyalty class not found.');
            error_log('Wolve Loyalty Plugin - Save failed: Wolveloyalty class not found.');
        }
    }
}
add_action('updated_option', 'wolve_loyalty_process_saved_settings', 10, 3);



/**
 * Make AJAX Available to Non-Logged-In Users (Optional)
 */
add_action('wp_ajax_nopriv_wolve_loyalty_connect_and_activate', 'wolve_loyalty_handle_connect_and_activate');
add_action('wp_ajax_nopriv_wolve_loyalty_reset', 'wolve_loyalty_handle_reset');

/**
 * Handle Connect and Activate Action via AJAX
 */
function wolve_loyalty_handle_connect_and_activate()
{
    if (class_exists('Wolveloyalty')) {
        $wolve_loyalty = new Wolveloyalty();

        // Capture the API call response
        $response = $wolve_loyalty->connect_and_activate();

        // Log the API response
        error_log('Wolve Loyalty Plugin - API response: ' . print_r($response, true));

        // Check if the connection was successful
        if ($response && isset($response['success']) && $response['success']) {
            $wolve_loyalty->setIsConnected(true);
            wp_send_json_success(array('success' => true, 'message' => 'Connected successfully.'));
        } else {
            $error_message = isset($response['message']) ? $response['message'] : 'Connection unsuccessful.';
            wp_send_json_error(array('success' => false, 'message' => $error_message));
        }
    } else {
        error_log('Wolve Loyalty Plugin - Connect and Activate failed: Wolveloyalty class not found.');
        wp_send_json_error(array('success' => false, 'message' => 'Wolveloyalty class not found.'));
    }
}

/**
 * Handle Reset Action via AJAX
 */
function wolve_loyalty_handle_reset()
{
    if (class_exists('Wolveloyalty')) {
        $wolve_loyalty = new Wolveloyalty();

        // Capture the API call response
        $response = $wolve_loyalty->setIsConnected(false);
        wp_send_json_success(array('success' => true, 'message' => 'Connection reset successfully.'));
    } else {
        error_log('Wolve Loyalty Plugin - Reset failed: Wolveloyalty class not found.');
        wp_send_json_error(array('success' => false, 'message' => 'Wolveloyalty class not found.'));
    }
}
add_action('wp_ajax_wolve_loyalty_connect_and_activate', 'wolve_loyalty_handle_connect_and_activate');
add_action('wp_ajax_wolve_loyalty_reset', 'wolve_loyalty_handle_reset');

/**
 * ------------------------------------------------------------------------
 * Wolve Loyalty – Colour Settings Sub-Page
 * ------------------------------------------------------------------------
 * Lets site admins override the four main CSS custom properties used by
 * the loyalty components. Uses the built-in WP colour picker, stores the
 * values as options, and prints them into <head> so the front-end picks
 * them up automatically.
 */

// 1) Register submenu
function wolve_loyalty_add_colors_submenu() {
    add_submenu_page(
        'wolve-loyalty',                               // parent slug
        __('Wolve Loyalty Colours', 'wolve-loyalty'),  // page title
        __('Colors', 'wolve-loyalty'),                 // menu title
        'manage_options',                              // capability
        'wolve-loyalty-colors',                        // slug
        'wolve_loyalty_colors_page'                    // callback
    );
}
add_action('admin_menu', 'wolve_loyalty_add_colors_submenu');

// 2) Render page & handle save
function wolve_loyalty_colors_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Handle save
    if (isset($_POST['wolve_colors_nonce']) && wp_verify_nonce($_POST['wolve_colors_nonce'], 'save_wolve_colors')) {
        foreach ([
            'wolve_bg_dark'     => '#333333',
            'wolve_text_main'   => '#ffffff',
            'wolve_accent_mint' => '#3de2c0',
            'wolve_accent_gold' => '#d4af37',
        ] as $option => $default) {
            if (isset($_POST[$option])) {
                update_option($option, sanitize_text_field(wp_unslash($_POST[$option])));
            }
        }
        add_settings_error('wolve_loyalty_colors', 'settings_updated', __('Colors saved successfully.', 'wolve-loyalty'), 'updated');
    }

    // Current values (fallback to defaults)
    $bg   = get_option('wolve_bg_dark',    '#333333');
    $text = get_option('wolve_text_main',  '#ffffff');
    $mint = get_option('wolve_accent_mint','#3de2c0');
    $gold = get_option('wolve_accent_gold','#d4af37');

    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Wolve Loyalty – Color Settings', 'wolve-loyalty'); ?></h1>
        <p><?php esc_html_e('Adjust the palette used by the Loyalty widgets.', 'wolve-loyalty'); ?></p>
        <?php settings_errors('wolve_loyalty_colors'); ?>
        <form method="post">
            <?php wp_nonce_field('save_wolve_colors', 'wolve_colors_nonce'); ?>
            <table class="form-table"><tbody>
                <tr>
                    <th scope="row"><label for="wolve_bg_dark"><?php esc_html_e('Card Background', 'wolve-loyalty'); ?></label></th>
                    <td><input type="text" id="wolve_bg_dark" name="wolve_bg_dark" class="wolve-color-field" data-css-var="--wolve-bg-dark" value="<?php echo esc_attr($bg); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="wolve_text_main"><?php esc_html_e('Main Text', 'wolve-loyalty'); ?></label></th>
                    <td><input type="text" id="wolve_text_main" name="wolve_text_main" class="wolve-color-field" data-css-var="--wolve-text-main" value="<?php echo esc_attr($text); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="wolve_accent_mint"><?php esc_html_e('Tier / Points Accent (Mint)', 'wolve-loyalty'); ?></label></th>
                    <td><input type="text" id="wolve_accent_mint" name="wolve_accent_mint" class="wolve-color-field" data-css-var="--wolve-accent-mint" value="<?php echo esc_attr($mint); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="wolve_accent_gold"><?php esc_html_e('Coupon Accent (Gold)', 'wolve-loyalty'); ?></label></th>
                    <td><input type="text" id="wolve_accent_gold" name="wolve_accent_gold" class="wolve-color-field" data-css-var="--wolve-accent-gold" value="<?php echo esc_attr($gold); ?>" /></td>
                </tr>
            </tbody></table>
            <?php submit_button(); ?>
        </form>
        <?php
        $my_account_id = get_option('woocommerce_myaccount_page_id');
        if ($my_account_id) {
            /* --- Live Preview (temporarily disabled) ---
            $url = get_permalink($my_account_id);
            echo '<hr/>';
            echo '<h2>Live Preview</h2>';
            echo '<div id="wolve-color-preview" style="padding:20px; background:#f5f5f5;">';
            echo do_shortcode('[wolve_loyalty_profile]');
            echo '</div>';
            echo '<p><em>Adjust the colours above to see this preview update in real time.</em></p>';
            */
        }
        ?>
    </div>
    <?php
}

// 3) Enqueue colour-picker assets only on this page
function wolve_loyalty_colors_admin_scripts($hook_suffix) {
    // Load on the main Wolve Loyalty page (any tab)
    if (strpos($hook_suffix, 'wolve-loyalty') !== false) {
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wolve-loyalty-colors-js', plugin_dir_url(__FILE__) . 'admin-colors.js', array('wp-color-picker', 'jquery'), '1.0', true);
    }
}
add_action('admin_enqueue_scripts', 'wolve_loyalty_colors_admin_scripts');

// 4) Output CSS vars on the front-end
function wolve_loyalty_output_custom_colors() {
    $bg   = get_option('wolve_bg_dark',    '#333333');
    $text = get_option('wolve_text_main',  '#ffffff');
    $mint = get_option('wolve_accent_mint','#3de2c0');
    $gold = get_option('wolve_accent_gold','#d4af37');

    echo '<style>:root{' .
        '--wolve-bg-dark:'   . esc_attr($bg)   . ';' .
        '--wolve-text-main:' . esc_attr($text) . ';' .
        '--wolve-accent-mint:' . esc_attr($mint) . ';' .
        '--wolve-accent-gold:' . esc_attr($gold) . ';' .
    '}</style>';
}
add_action('wp_head', 'wolve_loyalty_output_custom_colors');

/**
 * Render the Colours form section (used inside the General tab)
 */
function wolve_loyalty_render_colors_section() {
    // Handle save when colours form posts back
    if (isset($_POST['wolve_colors_nonce']) && wp_verify_nonce($_POST['wolve_colors_nonce'], 'save_wolve_colors')) {
        foreach ([
            'wolve_bg_dark'     => '#333333',
            'wolve_text_main'   => '#ffffff',
            'wolve_accent_mint' => '#3de2c0',
            'wolve_accent_gold' => '#d4af37',
        ] as $option => $default) {
            if (isset($_POST[$option])) {
                update_option($option, sanitize_text_field(wp_unslash($_POST[$option])));
            }
        }
        add_settings_error('wolve_loyalty_colors', 'settings_updated', __('Colors saved successfully.', 'wolve-loyalty'), 'updated');
    }

    // Fetch current colours
    $bg   = get_option('wolve_bg_dark',    '#333333');
    $text = get_option('wolve_text_main',  '#ffffff');
    $mint = get_option('wolve_accent_mint','#3de2c0');
    $gold = get_option('wolve_accent_gold','#d4af37');

    // Output section
    echo '<hr/><h2>'. esc_html__('Color Settings', 'wolve-loyalty') .'</h2>';
    settings_errors('wolve_loyalty_colors');
    echo '<form method="post">';
    wp_nonce_field('save_wolve_colors', 'wolve_colors_nonce');
    echo '<table class="form-table"><tbody>';

    echo '<tr><th scope="row"><label for="wolve_bg_dark">'. esc_html__('Card Background', 'wolve-loyalty') .'</label></th><td>';
    echo '<input type="text" id="wolve_bg_dark" name="wolve_bg_dark" class="wolve-color-field" data-css-var="--wolve-bg-dark" value="'. esc_attr($bg) .'" />';
    echo '</td></tr>';

    echo '<tr><th scope="row"><label for="wolve_text_main">'. esc_html__('Main Text', 'wolve-loyalty') .'</label></th><td>';
    echo '<input type="text" id="wolve_text_main" name="wolve_text_main" class="wolve-color-field" data-css-var="--wolve-text-main" value="'. esc_attr($text) .'" />';
    echo '</td></tr>';

    echo '<tr><th scope="row"><label for="wolve_accent_mint">'. esc_html__('Tier / Points Accent (Mint)', 'wolve-loyalty') .'</label></th><td>';
    echo '<input type="text" id="wolve_accent_mint" name="wolve_accent_mint" class="wolve-color-field" data-css-var="--wolve-accent-mint" value="'. esc_attr($mint) .'" />';
    echo '</td></tr>';

    echo '<tr><th scope="row"><label for="wolve_accent_gold">'. esc_html__('Coupon Accent (Gold)', 'wolve-loyalty') .'</label></th><td>';
    echo '<input type="text" id="wolve_accent_gold" name="wolve_accent_gold" class="wolve-color-field" data-css-var="--wolve-accent-gold" value="'. esc_attr($gold) .'" />';
    echo '</td></tr>';

    echo '</tbody></table>';
    submit_button(__('Save Color Changes', 'wolve-loyalty'), 'secondary');
    echo '</form>';

    // Live preview iframe (same as before)
    $my_account_id = get_option('woocommerce_myaccount_page_id');
    if ($my_account_id) {
        /* --- Live Preview (temporarily disabled) ---
        $url = get_permalink($my_account_id);
        echo '<hr/>';
        echo '<h2>Live Preview</h2>';
        echo '<div id="wolve-color-preview" style="padding:20px; background:#f5f5f5;">';
        echo do_shortcode('[wolve_loyalty_profile]');
        echo '</div>';
        echo '<p><em>Adjust the colours above to see this preview update in real time.</em></p>';
        */
    }
}

// ------------------------------------------------------------------------
// end colour settings additions
// ------------------------------------------------------------------------

?>