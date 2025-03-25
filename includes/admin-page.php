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
        'wolve_loyalty_api_key',
        'API Key',
        'wolve_loyalty_api_key_callback',
        'wolve-loyalty',
        'wolve_loyalty_main_section'
    );
    add_settings_field(
        'wolve_loyalty_company_id',
        'Company ID',
        'wolve_loyalty_company_id_callback',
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

        // Initialize the WolveLoyalty class and set the values
        if (class_exists('WolveLoyalty')) {
            $wolve_loyalty = new WolveLoyalty();

            if ($option_name === 'wolve_loyalty_api_key') {
                $wolve_loyalty->setApiKey($value);
            } elseif ($option_name === 'wolve_loyalty_company_id') {
                $wolve_loyalty->setCompanyId($value);
            }

            // Add success messages
            add_settings_error('wolve_loyalty_options', 'settings_saved', 'Settings saved successfully.', 'updated');
            error_log('Wolve Loyalty Plugin - Settings saved successfully.');
        } else {
            add_settings_error('wolve_loyalty_options', 'class_not_found', 'WolveLoyalty class not found.');
            error_log('Wolve Loyalty Plugin - Save failed: WolveLoyalty class not found.');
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
    if (class_exists('WolveLoyalty')) {
        $wolve_loyalty = new WolveLoyalty();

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
        error_log('Wolve Loyalty Plugin - Connect and Activate failed: WolveLoyalty class not found.');
        wp_send_json_error(array('success' => false, 'message' => 'WolveLoyalty class not found.'));
    }
}

/**
 * Handle Reset Action via AJAX
 */
function wolve_loyalty_handle_reset()
{
    if (class_exists('WolveLoyalty')) {
        $wolve_loyalty = new WolveLoyalty();

        // Capture the API call response
        $response = $wolve_loyalty->setIsConnected(false);
        wp_send_json_success(array('success' => true, 'message' => 'Connection reset successfully.'));
    } else {
        error_log('Wolve Loyalty Plugin - Reset failed: WolveLoyalty class not found.');
        wp_send_json_error(array('success' => false, 'message' => 'WolveLoyalty class not found.'));
    }
}
add_action('wp_ajax_wolve_loyalty_connect_and_activate', 'wolve_loyalty_handle_connect_and_activate');
add_action('wp_ajax_wolve_loyalty_reset', 'wolve_loyalty_handle_reset');
?>