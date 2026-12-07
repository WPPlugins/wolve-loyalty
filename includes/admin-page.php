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
        'wolve_loyalty_settings_page', // Callback function
        'dashicons-heart', // Icon - heart for loyalty/love theme
        30 // Position in menu
    );
}

/**
 * Tell admins when Wolve has rejected the saved API key and loyalty lookups
 * are paused (see the auth guard in Wolve_Loyalty_PlatformAPI).
 */
add_action('admin_notices', 'wolve_loyalty_invalid_api_key_notice');

function wolve_loyalty_invalid_api_key_notice()
{
    if (!current_user_can('manage_options')) {
        return;
    }
    if (!class_exists('Wolve_Loyalty_PlatformAPI') || !Wolve_Loyalty_PlatformAPI::is_auth_blocked()) {
        return;
    }
    ?>
    <div class="notice notice-error">
        <p>
            <strong><?php esc_html_e('Wolve Loyalty:', 'wolve-loyalty'); ?></strong>
            <?php esc_html_e('your API key was rejected by Wolve. Loyalty features are paused.', 'wolve-loyalty'); ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page=wolve-loyalty')); ?>"><?php esc_html_e('Enter a valid key in the plugin settings.', 'wolve-loyalty'); ?></a>
        </p>
    </div>
    <?php
}

/**
 * Display the Wolve Loyalty settings page
 */
function wolve_loyalty_settings_page()
{
    // Handle "Reset Text Defaults" form submission
    if ( isset( $_POST['wolve_reset_text_defaults'] ) && check_admin_referer( 'wolve_reset_text_defaults', 'wolve_reset_text_nonce' ) ) {
        $locale   = isset( $_POST['wolve_reset_locale'] ) ? sanitize_text_field( wp_unslash( $_POST['wolve_reset_locale'] ) ) : 'en_US';
        $defaults = Wolve_Loyalty_Text_Defaults::get_defaults( $locale );

        // Update individual text options
        foreach ( $defaults as $key => $value ) {
            if ( strpos( $key, 'signup_' ) === 0 ) {
                continue;
            }
            update_option( $key, $value );
        }

        // Update signup defaults array (merge text into existing array to preserve non-text fields)
        $existing_signup = get_option( 'wolve_loyalty_signup_defaults', array() );
        $locale_signup   = Wolve_Loyalty_Text_Defaults::get_signup_defaults( $locale );
        $merged_signup   = array_merge( $existing_signup, $locale_signup );
        update_option( 'wolve_loyalty_signup_defaults', $merged_signup );

        update_option( 'wolve_loyalty_default_locale', $locale );

        add_settings_error( 'wolve_loyalty_options', 'text_defaults_reset',
            sprintf( __( 'Text defaults have been reset to %s.', 'wolve-loyalty' ), Wolve_Loyalty_Text_Defaults::get_supported_locales()[ $locale ] ?? $locale ),
            'updated'
        );
    }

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
        <a href="<?php echo esc_url(add_query_arg(['page' => 'wolve-loyalty', 'tab' => 'signup-form'])); ?>"
            class="nav-tab <?php echo esc_attr($tab === 'signup-form' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Signup Form', 'wolve-loyalty'); ?>
        </a>
        <a href="<?php echo esc_url(add_query_arg(['page' => 'wolve-loyalty', 'tab' => 'my-page'])); ?>"
            class="nav-tab <?php echo esc_attr($tab === 'my-page' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('My Page', 'wolve-loyalty'); ?>
        </a>
        <a href="<?php echo esc_url(add_query_arg(['page' => 'wolve-loyalty', 'tab' => 'benefits'])); ?>"
            class="nav-tab <?php echo esc_attr($tab === 'benefits' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Benefits', 'wolve-loyalty'); ?>
        </a>
        <a href="<?php echo esc_url(add_query_arg(['page' => 'wolve-loyalty', 'tab' => 'vipps'])); ?>"
            class="nav-tab <?php echo esc_attr($tab === 'vipps' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Vipps', 'wolve-loyalty'); ?>
        </a>
        <a href="<?php echo esc_url(add_query_arg(['page' => 'wolve-loyalty', 'tab' => 'info-page'])); ?>"
            class="nav-tab <?php echo esc_attr($tab === 'info-page' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Info Page', 'wolve-loyalty'); ?>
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
                <p>You can find them inside Wolve, on integrations.</p>
            </div>
            <a href="https://app.wolve.ai" target="_blank" class="button button-primary">Open Wolve Dashboard</a>
        </div>
    </form>

    <!-- Reset Text Defaults to Language -->
    <div style="margin-top: 30px; padding: 20px; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; max-width: 600px;">
        <h3 style="margin-top: 0;"><?php esc_html_e( 'Reset Text Defaults', 'wolve-loyalty' ); ?></h3>
        <p class="description" style="margin-bottom: 12px;">
            <?php esc_html_e( 'Reset all customer-facing text fields (signup form, my page, benefits, info page) to the selected language defaults. This will overwrite your current text settings but will not affect colors or API settings.', 'wolve-loyalty' ); ?>
        </p>
        <form method="post">
            <?php wp_nonce_field( 'wolve_reset_text_defaults', 'wolve_reset_text_nonce' ); ?>
            <?php $current_locale = get_option( 'wolve_loyalty_default_locale', get_locale() ); ?>
            <select name="wolve_reset_locale" style="vertical-align: middle;">
                <?php foreach ( Wolve_Loyalty_Text_Defaults::get_supported_locales() as $code => $name ) : ?>
                    <option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $current_locale ); ?>><?php echo esc_html( $name ); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="wolve_reset_text_defaults" class="button button-secondary" style="vertical-align: middle;"
                    onclick="return confirm('<?php echo esc_js( __( 'This will overwrite all your current text settings with the selected language defaults. Are you sure?', 'wolve-loyalty' ) ); ?>');">
                <?php esc_html_e( 'Reset to Language Defaults', 'wolve-loyalty' ); ?>
            </button>
        </form>
    </div>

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
        } elseif ($tab === 'signup-form') {
            // Handle form submission for signup defaults and colors
            if (isset($_POST['wolve_signup_nonce']) && wp_verify_nonce($_POST['wolve_signup_nonce'], 'save_wolve_signup')) {
                // Save signup defaults
                if (isset($_POST['wolve_loyalty_signup_defaults'])) {
                    error_log('POST data received: ' . print_r($_POST['wolve_loyalty_signup_defaults'], true));
                    $sanitized = wolve_loyalty_sanitize_signup_defaults($_POST['wolve_loyalty_signup_defaults']);
                    error_log('Sanitized data to save: ' . print_r($sanitized, true));
                    update_option('wolve_loyalty_signup_defaults', $sanitized);
                    
                    // Verify what was actually saved
                    $saved = get_option('wolve_loyalty_signup_defaults');
                    error_log('Data retrieved after save: ' . print_r($saved, true));
                }
                
                // Save colors
                $color_fields = [
                    'wolve_bg_dark'     => '#ffffff',  // Form background default
                    'wolve_text_main'   => '#000000',  // Labels/title default
                    'wolve_input_bg'    => '#ffffff',  // Input background default
                    'wolve_accent_mint' => '#3de2c0',  // Button default
                    'wolve_accent_gold' => '#d4af37',  // Button hover default
                    'wolve_consent_text' => '#666666', // Marketing consent text default
                ];
                
                foreach ($color_fields as $option => $default) {
                    if (isset($_POST[$option])) {
                        update_option($option, sanitize_text_field(wp_unslash($_POST[$option])));
                    }
                }
                
                add_settings_error('wolve_loyalty_signup', 'settings_updated', 
                    __('Settings saved successfully.', 'wolve-loyalty'), 'updated');
            }
            ?>
    <?php settings_errors('wolve_loyalty_signup'); ?>
    <form method="post">
        <?php wp_nonce_field('save_wolve_signup', 'wolve_signup_nonce'); ?>
        <?php
            // Render the form configuration directly
            wolve_loyalty_signup_defaults_callback();
        ?>
    </form>
    
    <div style="margin-top: 40px; padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">
        <h2><?php esc_html_e('How to Use the Signup Form', 'wolve-loyalty'); ?></h2>
        
        <h3><?php esc_html_e('Basic Usage', 'wolve-loyalty'); ?></h3>
        <p><?php esc_html_e('Add this shortcode to any page or post:', 'wolve-loyalty'); ?></p>
        <code style="display: block; padding: 10px; background: #fff; margin: 10px 0;">[wolve_loyalty_signup]</code>
        
        <h3><?php esc_html_e('Shortcode Examples', 'wolve-loyalty'); ?></h3>
        
        <div style="margin: 15px 0;">
            <strong><?php esc_html_e('Minimal Form (Phone Only):', 'wolve-loyalty'); ?></strong>
            <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_loyalty_signup show_fields="country_code,phone_number" button_text="Quick Signup"]</code>
        </div>

        <div style="margin: 15px 0;">
            <strong><?php esc_html_e('Full Contact Form:', 'wolve-loyalty'); ?></strong>
            <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_loyalty_signup show_fields="country_code,phone_number,email,first_name,last_name,address,city,postal_code,country" required_fields="country_code,phone_number,email"]</code>
        </div>
        
        <div style="margin: 15px 0;">
            <strong><?php esc_html_e('With Custom Messages:', 'wolve-loyalty'); ?></strong>
            <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_loyalty_signup form_title="Join Our Club" form_description="Get exclusive offers!" success_message="Welcome aboard!" redirect_url="/thank-you"]</code>
        </div>
        
        <h3><?php esc_html_e('Available Attributes', 'wolve-loyalty'); ?></h3>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Attribute', 'wolve-loyalty'); ?></th>
                    <th><?php esc_html_e('Description', 'wolve-loyalty'); ?></th>
                    <th><?php esc_html_e('Example', 'wolve-loyalty'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>show_fields</code></td>
                    <td><?php esc_html_e('Comma-separated list of fields to display', 'wolve-loyalty'); ?></td>
                    <td><code>"phone_number,email,first_name"</code></td>
                </tr>
                <tr>
                    <td><code>required_fields</code></td>
                    <td><?php esc_html_e('Comma-separated list of required fields', 'wolve-loyalty'); ?></td>
                    <td><code>"phone_number,email"</code></td>
                </tr>
                <tr>
                    <td><code>form_title</code></td>
                    <td><?php esc_html_e('Title displayed above the form', 'wolve-loyalty'); ?></td>
                    <td><code>"Join Our Loyalty Program"</code></td>
                </tr>
                <tr>
                    <td><code>form_description</code></td>
                    <td><?php esc_html_e('Description text below the title', 'wolve-loyalty'); ?></td>
                    <td><code>"Sign up to earn rewards!"</code></td>
                </tr>
                <tr>
                    <td><code>button_text</code></td>
                    <td><?php esc_html_e('Submit button text', 'wolve-loyalty'); ?></td>
                    <td><code>"Sign Me Up"</code></td>
                </tr>
                <tr>
                    <td><code>success_message</code></td>
                    <td><?php esc_html_e('Message shown after successful signup', 'wolve-loyalty'); ?></td>
                    <td><code>"Thank you for joining!"</code></td>
                </tr>
                <tr>
                    <td><code>already_member_message</code></td>
                    <td><?php esc_html_e('Message shown when already a member', 'wolve-loyalty'); ?></td>
                    <td><code>"You are already a member!"</code></td>
                </tr>
                <tr>
                    <td><code>redirect_url</code></td>
                    <td><?php esc_html_e('URL to redirect after success (optional)', 'wolve-loyalty'); ?></td>
                    <td><code>"/welcome"</code></td>
                </tr>
            </tbody>
        </table>
        
        <h3><?php esc_html_e('Available Fields', 'wolve-loyalty'); ?></h3>
        <p><code>phone_number</code> (always required), <code>email</code>, <code>first_name</code>, <code>last_name</code>, <code>address</code>, <code>city</code>, <code>postal_code</code>, <code>country</code>, <code>accepts_sms</code>, <code>accepts_email</code></p>
    </div>
    
    <?php
        } elseif ($tab === 'my-page') {
            ?>
    <?php 
    // Handle combined save for welcome message and colors
    if (isset($_POST['wolve_mypage_nonce']) && wp_verify_nonce($_POST['wolve_mypage_nonce'], 'save_wolve_mypage')) {
        $success_messages = [];

        // Save welcome message
        if (isset($_POST['wolve_loyalty_welcome_message'])) {
            update_option('wolve_loyalty_welcome_message', sanitize_textarea_field(wp_unslash($_POST['wolve_loyalty_welcome_message'])));
            $success_messages[] = __('Welcome message updated', 'wolve-loyalty');
        }

        // Save login prompt message
        if (isset($_POST['wolve_loyalty_login_prompt'])) {
            update_option('wolve_loyalty_login_prompt', sanitize_textarea_field(wp_unslash($_POST['wolve_loyalty_login_prompt'])));
            $success_messages[] = __('Login prompt message updated', 'wolve-loyalty');
        }

        // Save custom login URL
        if (isset($_POST['wolve_loyalty_login_url'])) {
            update_option('wolve_loyalty_login_url', esc_url_raw(wp_unslash($_POST['wolve_loyalty_login_url'])));
            $success_messages[] = __('Login URL updated', 'wolve-loyalty');
        }

        // Save coupons title
        if (isset($_POST['wolve_loyalty_coupons_title'])) {
            update_option('wolve_loyalty_coupons_title', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_coupons_title'])));
            $success_messages[] = __('Coupons title updated', 'wolve-loyalty');
        }

        // Save coupon accent color
        if (isset($_POST['wolve_loyalty_coupon_accent_color'])) {
            update_option('wolve_loyalty_coupon_accent_color', sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_coupon_accent_color'])));
            $success_messages[] = __('Coupon accent color updated', 'wolve-loyalty');
        }

        // Save opt-out label
        if (isset($_POST['wolve_loyalty_optout_label'])) {
            update_option('wolve_loyalty_optout_label', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_optout_label'])));
            $success_messages[] = __('Opt-out label updated', 'wolve-loyalty');
        }

        // Save checkout prompt
        if (isset($_POST['wolve_loyalty_checkout_prompt'])) {
            update_option('wolve_loyalty_checkout_prompt', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_checkout_prompt'])));
            $success_messages[] = __('Checkout prompt updated', 'wolve-loyalty');
        }

        // Save greeting format
        if (isset($_POST['wolve_loyalty_greeting_format'])) {
            update_option('wolve_loyalty_greeting_format', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_greeting_format'])));
            $success_messages[] = __('Greeting format updated', 'wolve-loyalty');
        }

        // Save My Account endpoint enable/disable
        $endpoint_enabled = isset($_POST['wolve_loyalty_enable_myaccount_endpoint']) ? 1 : 0;
        $previous_value = get_option('wolve_loyalty_enable_myaccount_endpoint', 0);
        update_option('wolve_loyalty_enable_myaccount_endpoint', $endpoint_enabled);

        // If the endpoint setting changed, flush rewrite rules
        if ($endpoint_enabled !== (int)$previous_value) {
            if ($endpoint_enabled) {
                // Endpoint was enabled - register and flush
                if (function_exists('wolve_loyalty_endpoint_flush_rules')) {
                    wolve_loyalty_endpoint_flush_rules();
                }
                $success_messages[] = __('My Account endpoint enabled', 'wolve-loyalty');
            } else {
                // Endpoint was disabled - flush to remove rules
                flush_rewrite_rules();
                $success_messages[] = __('My Account endpoint disabled', 'wolve-loyalty');
            }
        }

        // Save My Account tab label
        if (isset($_POST['wolve_loyalty_myaccount_tab_label'])) {
            update_option('wolve_loyalty_myaccount_tab_label', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_myaccount_tab_label'])));
        }

        // Save colors
        $color_fields = [
            'wolve_bg_dark'     => '#333333',
            'wolve_text_main'   => '#ffffff',
            'wolve_accent_mint' => '#3de2c0',
            'wolve_accent_gold' => '#d4af37',
        ];
        
        $colors_updated = false;
        foreach ($color_fields as $option => $default) {
            if (isset($_POST[$option])) {
                update_option($option, sanitize_text_field(wp_unslash($_POST[$option])));
                $colors_updated = true;
            }
        }
        
        if ($colors_updated) {
            $success_messages[] = __('Colors updated', 'wolve-loyalty');
        }
        
        if (!empty($success_messages)) {
            add_settings_error('wolve_loyalty_mypage', 'settings_updated', 
                __('Settings saved successfully.', 'wolve-loyalty'), 'updated');
        }
    }
    
    // Get current values
    $welcome_message = get_option('wolve_loyalty_welcome_message', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_welcome_message'));
    $greeting_format = get_option('wolve_loyalty_greeting_format', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_greeting_format'));
    $login_prompt = get_option('wolve_loyalty_login_prompt', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_login_prompt'));
    
    $login_url = get_option('wolve_loyalty_login_url', '');
    
    $bg   = get_option('wolve_bg_dark',    '#333333');
    $text = get_option('wolve_text_main',  '#ffffff');
    $mint = get_option('wolve_accent_mint','#3de2c0');
    $gold = get_option('wolve_accent_gold','#d4af37');
    ?>
    
    <form method="post">
        <?php wp_nonce_field('save_wolve_mypage', 'wolve_mypage_nonce'); ?>
        
        <div style="margin-top: 20px; position: relative; max-width: 825px;">
            <div style="position: absolute; top: 0; right: 0;">
                <?php submit_button(__('Save Changes', 'wolve-loyalty'), 'primary', 'submit', false); ?>
            </div>
            
            <h2 style="margin-top: 0; margin-right: 150px;"><?php esc_html_e('Account Page Settings', 'wolve-loyalty'); ?></h2>
            <?php settings_errors('wolve_loyalty_mypage'); ?>

            <!-- Shortcode Usage Information -->
            <div style="background: #f0f8ff; border-left: 4px solid #0073aa; padding: 12px; margin: 20px 0;">
                <h3 style="margin-top: 0;"><?php esc_html_e('How to Display the Loyalty Profile', 'wolve-loyalty'); ?></h3>
                <p><?php esc_html_e('To display the customer loyalty profile on any page or post, use the following shortcode:', 'wolve-loyalty'); ?></p>
                <p style="font-family: monospace; background: #fff; padding: 10px; border: 1px solid #ddd; display: inline-block;">
                    [wolve_loyalty_profile]
                </p>
                <p class="description">
                    <?php esc_html_e('This shortcode will display the customer\'s loyalty information including their tier, points, and available rewards. The welcome message and colors configured below will be applied to the profile display.', 'wolve-loyalty'); ?>
                </p>
            </div>
            
            <table class="form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_greeting_format"><?php esc_html_e('Greeting Format', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="wolve_loyalty_greeting_format" 
                                   name="wolve_loyalty_greeting_format" 
                                   value="<?php echo esc_attr($greeting_format); ?>"
                                   style="width: 100%; max-width: 300px;">
                            <p class="description">
                                <?php esc_html_e('Format for the greeting. Use %navn (Norwegian) or %name (English) where the name should appear. Examples: "Kjære %navn", "Hei %navn", "Dear %name", "Hello %name"', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_welcome_message"><?php esc_html_e('Welcome Message', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <textarea id="wolve_loyalty_welcome_message" 
                                      name="wolve_loyalty_welcome_message" 
                                      rows="4" 
                                      cols="60" 
                                      style="width: 100%; max-width: 600px;"><?php echo esc_textarea($welcome_message); ?></textarea>
                            <p class="description">
                                <?php esc_html_e('This message appears at the top of the loyalty rewards section in the customer account page.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_login_prompt"><?php esc_html_e('Login Prompt Message', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <textarea id="wolve_loyalty_login_prompt" 
                                      name="wolve_loyalty_login_prompt" 
                                      rows="2" 
                                      cols="60" 
                                      style="width: 100%; max-width: 600px;"><?php echo esc_textarea($login_prompt); ?></textarea>
                            <p class="description">
                                <?php esc_html_e('This message appears when a user is not logged in. Use [login_link]your text here[/login_link] to create a login link. Example: "Please [login_link]click here to sign in[/login_link] and view your rewards."', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_login_url"><?php esc_html_e('Login Page URL', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_login_url"
                                   name="wolve_loyalty_login_url"
                                   value="<?php echo esc_attr($login_url); ?>"
                                   placeholder="<?php echo esc_attr(wp_login_url()); ?>"
                                   style="width: 100%; max-width: 600px;">
                            <p class="description">
                                <?php esc_html_e('Optional: Custom login page URL. Leave empty to use the default WordPress login page. Example: /my-custom-login or https://example.com/login', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_coupons_title"><?php esc_html_e('Coupons Section Title', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_coupons_title"
                                   name="wolve_loyalty_coupons_title"
                                   value="<?php echo esc_attr(get_option('wolve_loyalty_coupons_title', '')); ?>"
                                   placeholder="<?php esc_attr_e('Your Coupons', 'wolve-loyalty'); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('The title shown above the coupons dropdown on the My Account page. The coupon count will be added automatically, e.g. "Your Coupons (3)".', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_coupon_accent_color"><?php esc_html_e('Coupon Accent Color', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="color"
                                       id="wolve_loyalty_coupon_accent_color"
                                       name="wolve_loyalty_coupon_accent_color"
                                       value="<?php echo esc_attr(get_option('wolve_loyalty_coupon_accent_color', '#3de2c0')); ?>"
                                       style="width: 50px; height: 35px; padding: 0; border: 1px solid #ccc; cursor: pointer;">
                                <input type="text"
                                       id="wolve_loyalty_coupon_accent_color_text"
                                       value="<?php echo esc_attr(get_option('wolve_loyalty_coupon_accent_color', '#3de2c0')); ?>"
                                       style="width: 100px;"
                                       readonly>
                            </div>
                            <p class="description">
                                <?php esc_html_e('Color used for coupon discount badges (e.g. "10%", "50kr"). Choose a color that fits your site design.', 'wolve-loyalty'); ?>
                            </p>
                            <script>
                            (function() {
                                var colorInput = document.getElementById('wolve_loyalty_coupon_accent_color');
                                var textInput = document.getElementById('wolve_loyalty_coupon_accent_color_text');
                                if (colorInput && textInput) {
                                    colorInput.addEventListener('input', function() {
                                        textInput.value = this.value;
                                    });
                                }
                            })();
                            </script>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_optout_label"><?php esc_html_e('Opt-out Menu Label', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_optout_label"
                                   name="wolve_loyalty_optout_label"
                                   value="<?php echo esc_attr(get_option('wolve_loyalty_optout_label', '')); ?>"
                                   placeholder="<?php esc_attr_e('Avmelding', 'wolve-loyalty'); ?>"
                                   style="width: 100%; max-width: 300px;">
                            <p class="description">
                                <?php esc_html_e('The label for the opt-out link in the member card menu. This links to the Wolve consents page where members can manage their preferences.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_checkout_prompt"><?php esc_html_e('Checkout Prompt', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_checkout_prompt"
                                   name="wolve_loyalty_checkout_prompt"
                                   value="<?php echo esc_attr(get_option('wolve_loyalty_checkout_prompt', '')); ?>"
                                   placeholder="<?php esc_attr_e('Gå til kassen for å bruke dine fordeler', 'wolve-loyalty'); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Message shown at the bottom of the member card prompting users to go to checkout to use their benefits.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_enable_myaccount_endpoint"><?php esc_html_e('WooCommerce My Account Tab', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="checkbox"
                                   id="wolve_loyalty_enable_myaccount_endpoint"
                                   name="wolve_loyalty_enable_myaccount_endpoint"
                                   value="1"
                                   <?php checked(1, get_option('wolve_loyalty_enable_myaccount_endpoint', 0)); ?> />
                            <label for="wolve_loyalty_enable_myaccount_endpoint">
                                <?php esc_html_e('Add a loyalty tab to the WooCommerce My Account menu', 'wolve-loyalty'); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e('When enabled, customers will see a loyalty tab in their My Account sidebar (next to Dashboard, Orders, etc.) that displays their loyalty profile. If disabled, you can use the [wolve_loyalty_profile] shortcode to display the profile on any page.', 'wolve-loyalty'); ?>
                                <br>
                                <strong><?php esc_html_e('Note:', 'wolve-loyalty'); ?></strong>
                                <?php esc_html_e('After enabling or disabling this option, go to Settings → Permalinks and click "Save Changes" to refresh rewrite rules.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_myaccount_tab_label"><?php esc_html_e('Tab Label', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_myaccount_tab_label"
                                   name="wolve_loyalty_myaccount_tab_label"
                                   value="<?php echo esc_attr( get_option( 'wolve_loyalty_myaccount_tab_label', Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_myaccount_tab_label' ) ) ); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('The label shown in the WooCommerce My Account sidebar menu.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <hr style="margin: 30px 0;">
            
            <h2><?php esc_html_e('Color Settings', 'wolve-loyalty'); ?></h2>
            
            <table class="form-table">
                <tbody>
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
                </tbody>
            </table>
        </div>
    </form>
    
    <?php
        } elseif ($tab === 'benefits') {
            ?>
    <?php
    // Handle save for benefits settings
    if (isset($_POST['wolve_benefits_nonce']) && wp_verify_nonce($_POST['wolve_benefits_nonce'], 'save_wolve_benefits')) {
        $updated = false;

        // Save benefits heading
        if (isset($_POST['wolve_loyalty_benefits_heading'])) {
            update_option('wolve_loyalty_benefits_heading', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_benefits_heading'])));
            $updated = true;
        }

        // Save no rewards text
        if (isset($_POST['wolve_loyalty_no_rewards_text'])) {
            update_option('wolve_loyalty_no_rewards_text', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_no_rewards_text'])));
            $updated = true;
        }

        // Save no available rewards text
        if (isset($_POST['wolve_loyalty_no_available_rewards_text'])) {
            update_option('wolve_loyalty_no_available_rewards_text', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_no_available_rewards_text'])));
            $updated = true;
        }

        // Save coupon denied text
        if (isset($_POST['wolve_loyalty_coupon_denied_text'])) {
            update_option('wolve_loyalty_coupon_denied_text', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_coupon_denied_text'])));
            $updated = true;
        }

        // Save tax compensation setting
        $compensate_tax = isset($_POST['wolve_loyalty_compensate_tax']) ? 'yes' : 'no';
        update_option('wolve_loyalty_compensate_tax', $compensate_tax);
        $updated = true;

        // Save product points settings
        // Enable/disable checkbox
        $points_enabled = isset($_POST['wolve_loyalty_points_enabled']) ? 'yes' : 'no';
        update_option('wolve_loyalty_points_enabled', $points_enabled);

        // Points text
        if (isset($_POST['wolve_loyalty_points_text'])) {
            update_option('wolve_loyalty_points_text', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_points_text'])));
            $updated = true;
        }

        // Display style
        if (isset($_POST['wolve_loyalty_points_style'])) {
            update_option('wolve_loyalty_points_style', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_points_style'])));
            $updated = true;
        }

        // Colors
        if (isset($_POST['wolve_loyalty_points_bg_color'])) {
            update_option('wolve_loyalty_points_bg_color', sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_points_bg_color'])));
            $updated = true;
        }

        if (isset($_POST['wolve_loyalty_points_text_color'])) {
            update_option('wolve_loyalty_points_text_color', sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_points_text_color'])));
            $updated = true;
        }

        if (isset($_POST['wolve_loyalty_points_border_color'])) {
            update_option('wolve_loyalty_points_border_color', sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_points_border_color'])));
            $updated = true;
        }

        // Save tier progress bar settings
        $progress_enabled = isset($_POST['wolve_loyalty_tier_progress_enabled']) ? 'yes' : 'no';
        update_option('wolve_loyalty_tier_progress_enabled', $progress_enabled);

        // Always save color values - use existing value if not provided in POST
        $progress_color = isset($_POST['wolve_loyalty_tier_progress_color']) && !empty($_POST['wolve_loyalty_tier_progress_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_tier_progress_color']))
            : get_option('wolve_loyalty_tier_progress_color', '#3de2c0');
        update_option('wolve_loyalty_tier_progress_color', $progress_color);
        $updated = true;

        $progress_bg_color = isset($_POST['wolve_loyalty_tier_progress_bg_color']) && !empty($_POST['wolve_loyalty_tier_progress_bg_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_tier_progress_bg_color']))
            : get_option('wolve_loyalty_tier_progress_bg_color', '#e0e0e0');
        update_option('wolve_loyalty_tier_progress_bg_color', $progress_bg_color);

        // Always save style - use existing value if not provided in POST
        $progress_style = isset($_POST['wolve_loyalty_tier_progress_style']) && !empty($_POST['wolve_loyalty_tier_progress_style'])
            ? sanitize_text_field(wp_unslash($_POST['wolve_loyalty_tier_progress_style']))
            : get_option('wolve_loyalty_tier_progress_style', 'default');
        update_option('wolve_loyalty_tier_progress_style', $progress_style);
        $updated = true;

        // Save tile color settings
        $tile_bg_color = isset($_POST['wolve_loyalty_tile_bg_color']) && !empty($_POST['wolve_loyalty_tile_bg_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_tile_bg_color']))
            : get_option('wolve_loyalty_tile_bg_color', '#ffffff');
        update_option('wolve_loyalty_tile_bg_color', $tile_bg_color);

        $tile_selected_bg_color = isset($_POST['wolve_loyalty_tile_selected_bg_color']) && !empty($_POST['wolve_loyalty_tile_selected_bg_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_tile_selected_bg_color']))
            : get_option('wolve_loyalty_tile_selected_bg_color', '#f0fbfa');
        update_option('wolve_loyalty_tile_selected_bg_color', $tile_selected_bg_color);

        $tile_accent_color = isset($_POST['wolve_loyalty_tile_accent_color']) && !empty($_POST['wolve_loyalty_tile_accent_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_tile_accent_color']))
            : get_option('wolve_loyalty_tile_accent_color', '#5bcfde');
        update_option('wolve_loyalty_tile_accent_color', $tile_accent_color);

        $tile_text_color = isset($_POST['wolve_loyalty_tile_text_color']) && !empty($_POST['wolve_loyalty_tile_text_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_tile_text_color']))
            : get_option('wolve_loyalty_tile_text_color', '#2d3748');
        update_option('wolve_loyalty_tile_text_color', $tile_text_color);

        $tile_text_secondary_color = isset($_POST['wolve_loyalty_tile_text_secondary_color']) && !empty($_POST['wolve_loyalty_tile_text_secondary_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_tile_text_secondary_color']))
            : get_option('wolve_loyalty_tile_text_secondary_color', '#718096');
        update_option('wolve_loyalty_tile_text_secondary_color', $tile_text_secondary_color);

        $tile_border_color = isset($_POST['wolve_loyalty_tile_border_color']) && !empty($_POST['wolve_loyalty_tile_border_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_tile_border_color']))
            : get_option('wolve_loyalty_tile_border_color', '#e2e8f0');
        update_option('wolve_loyalty_tile_border_color', $tile_border_color);

        // Save stampcard color settings
        $stamp_filled_color = isset($_POST['wolve_loyalty_stamp_filled_color']) && !empty($_POST['wolve_loyalty_stamp_filled_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_stamp_filled_color']))
            : get_option('wolve_loyalty_stamp_filled_color', '#5bcfde');
        update_option('wolve_loyalty_stamp_filled_color', $stamp_filled_color);

        $stamp_empty_color = isset($_POST['wolve_loyalty_stamp_empty_color']) && !empty($_POST['wolve_loyalty_stamp_empty_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_stamp_empty_color']))
            : get_option('wolve_loyalty_stamp_empty_color', '#e0e0e0');
        update_option('wolve_loyalty_stamp_empty_color', $stamp_empty_color);

        $stamp_empty_border_color = isset($_POST['wolve_loyalty_stamp_empty_border_color']) && !empty($_POST['wolve_loyalty_stamp_empty_border_color'])
            ? sanitize_hex_color(wp_unslash($_POST['wolve_loyalty_stamp_empty_border_color']))
            : get_option('wolve_loyalty_stamp_empty_border_color', '#cccccc');
        update_option('wolve_loyalty_stamp_empty_border_color', $stamp_empty_border_color);

        // Save tier text customization settings
        if (isset($_POST['wolve_loyalty_tier_points_label'])) {
            update_option('wolve_loyalty_tier_points_label', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_tier_points_label'])));
            $updated = true;
        }

        if (isset($_POST['wolve_loyalty_tier_points_format'])) {
            update_option('wolve_loyalty_tier_points_format', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_tier_points_format'])));
            $updated = true;
        }

        if (isset($_POST['wolve_loyalty_tier_next_label'])) {
            update_option('wolve_loyalty_tier_next_label', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_tier_next_label'])));
            $updated = true;
        }

        if (isset($_POST['wolve_loyalty_tier_points_remaining'])) {
            update_option('wolve_loyalty_tier_points_remaining', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_tier_points_remaining'])));
            $updated = true;
        }

        if ($updated) {
            add_settings_error('wolve_loyalty_benefits', 'settings_updated',
                __('Benefits settings saved successfully.', 'wolve-loyalty'), 'updated');
        }
    }
    
    // Get current values
    $benefits_heading = get_option('wolve_loyalty_benefits_heading', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_benefits_heading'));
    $no_rewards_text = get_option('wolve_loyalty_no_rewards_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_no_rewards_text'));
    $no_available_rewards_text = get_option('wolve_loyalty_no_available_rewards_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_no_available_rewards_text'));
    $coupon_denied_text = get_option('wolve_loyalty_coupon_denied_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_coupon_denied_text'));
    ?>
    
    <form method="post">
        <?php wp_nonce_field('save_wolve_benefits', 'wolve_benefits_nonce'); ?>
        
        <div style="margin-top: 20px; position: relative; max-width: 825px;">
            <div style="position: absolute; top: 0; right: 0;">
                <?php submit_button(__('Save Changes', 'wolve-loyalty'), 'primary', 'submit', false); ?>
            </div>
            
            <h2 style="margin-top: 0; margin-right: 150px;"><?php esc_html_e('Benefits Settings', 'wolve-loyalty'); ?></h2>
            <?php settings_errors('wolve_loyalty_benefits'); ?>
            
            <table class="form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_benefits_heading"><?php esc_html_e('Benefits Heading', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="wolve_loyalty_benefits_heading" 
                                   name="wolve_loyalty_benefits_heading" 
                                   value="<?php echo esc_attr($benefits_heading); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('This heading appears above the benefits selection on the checkout page.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_no_rewards_text"><?php esc_html_e('No Rewards Text', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_no_rewards_text"
                                   name="wolve_loyalty_no_rewards_text"
                                   value="<?php echo esc_attr($no_rewards_text); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Text for the option to not use any rewards at checkout.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_no_available_rewards_text"><?php esc_html_e('No Available Rewards Text', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_no_available_rewards_text"
                                   name="wolve_loyalty_no_available_rewards_text"
                                   value="<?php echo esc_attr($no_available_rewards_text); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Text shown when a user has no rewards available.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_coupon_denied_text"><?php esc_html_e('Coupon Not Available Text', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_coupon_denied_text"
                                   name="wolve_loyalty_coupon_denied_text"
                                   value="<?php echo esc_attr($coupon_denied_text); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Message shown when a member enters a Wolve coupon code they are not entitled to use (e.g. already redeemed).', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_compensate_tax"><?php esc_html_e('Tax Compensation', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       id="wolve_loyalty_compensate_tax"
                                       name="wolve_loyalty_compensate_tax"
                                       value="yes"
                                       <?php checked(get_option('wolve_loyalty_compensate_tax', 'yes'), 'yes'); ?>>
                                <?php esc_html_e('Compensate for tax on cashpoint discounts', 'wolve-loyalty'); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e('Enable this if cashpoint discounts are being taxed incorrectly (e.g., 100 points becomes 125 points deduction). This will adjust the discount amount to compensate for WooCommerce applying tax to negative fees.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Product Points Display Settings -->
            <h3 style="margin-top: 30px;"><?php esc_html_e('Product Points Display', 'wolve-loyalty'); ?></h3>

            <table class="form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_points_enabled"><?php esc_html_e('Enable Points Display', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       id="wolve_loyalty_points_enabled"
                                       name="wolve_loyalty_points_enabled"
                                       value="yes"
                                       <?php checked(get_option('wolve_loyalty_points_enabled', 'yes'), 'yes'); ?>>
                                <?php esc_html_e('Automatically display points on product pages', 'wolve-loyalty'); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e('When enabled, points will be shown automatically on all product pages.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_points_text"><?php esc_html_e('Points Text', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_points_text"
                                   name="wolve_loyalty_points_text"
                                   value="<?php echo esc_attr(get_option('wolve_loyalty_points_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_points_text'))); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Use {points} as a placeholder for the number of points. Example: "Get {points} points!"', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Display Style', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <fieldset>
                                <label style="margin-right: 15px;">
                                    <input type="radio" name="wolve_loyalty_points_style" value="default"
                                           <?php checked(get_option('wolve_loyalty_points_style', 'default'), 'default'); ?>>
                                    <?php esc_html_e('Default', 'wolve-loyalty'); ?>
                                </label>
                                <label style="margin-right: 15px;">
                                    <input type="radio" name="wolve_loyalty_points_style" value="minimal"
                                           <?php checked(get_option('wolve_loyalty_points_style', 'default'), 'minimal'); ?>>
                                    <?php esc_html_e('Minimal', 'wolve-loyalty'); ?>
                                </label>
                                <label>
                                    <input type="radio" name="wolve_loyalty_points_style" value="accent"
                                           <?php checked(get_option('wolve_loyalty_points_style', 'default'), 'accent'); ?>>
                                    <?php esc_html_e('Accent', 'wolve-loyalty'); ?>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Colors', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                                <div>
                                    <label for="wolve_loyalty_points_bg_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Background', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_points_bg_color"
                                           name="wolve_loyalty_points_bg_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_points_bg_color', '#f5f5f5')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_points_bg_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_points_bg_color', '#f5f5f5')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_points_text_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Text', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_points_text_color"
                                           name="wolve_loyalty_points_text_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_points_text_color', '#2c3e50')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_points_text_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_points_text_color', '#2c3e50')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_points_border_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Border', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_points_border_color"
                                           name="wolve_loyalty_points_border_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_points_border_color', '#e0e0e0')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_points_border_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_points_border_color', '#e0e0e0')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                            </div>
                            <p class="description" style="margin-top: 10px;">
                                <?php esc_html_e('Customize the colors of the points display component.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Preview', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <div id="wolve-points-preview" style="max-width: 400px;">
                                <div class="wolve-loyalty-product-points-preview" style="display: inline-block; padding: 12px 15px; border-radius: 8px; font-size: 14px;">
                                    <span class="preview-text"><?php esc_html_e('Earn 50 points with this purchase', 'wolve-loyalty'); ?></span>
                                </div>
                            </div>
                            <p class="description" style="margin-top: 10px;">
                                <?php esc_html_e('This is how the points display will look on product pages.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Tile Settings -->
            <h3 style="margin-top: 30px;"><?php esc_html_e('Tile Settings', 'wolve-loyalty'); ?></h3>
            <p style="color: #666; margin-bottom: 20px;">
                <?php esc_html_e('Customize the colors and appearance of benefit tiles, tier card, and progress bar.', 'wolve-loyalty'); ?>
            </p>

            <table class="form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Background Colors', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                                <div>
                                    <label for="wolve_loyalty_tile_bg_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Background', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_tile_bg_color"
                                           name="wolve_loyalty_tile_bg_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_bg_color', '#ffffff')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_tile_bg_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_bg_color', '#ffffff')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_tile_selected_bg_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Selected Background', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_tile_selected_bg_color"
                                           name="wolve_loyalty_tile_selected_bg_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_selected_bg_color', '#f0fbfa')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_tile_selected_bg_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_selected_bg_color', '#f0fbfa')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_tile_accent_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Accent Color', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_tile_accent_color"
                                           name="wolve_loyalty_tile_accent_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_accent_color', '#5bcfde')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_tile_accent_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_accent_color', '#5bcfde')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_tile_border_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Border Color', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_tile_border_color"
                                           name="wolve_loyalty_tile_border_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_border_color', '#e2e8f0')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_tile_border_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_border_color', '#e2e8f0')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                            </div>
                            <p class="description" style="margin-top: 10px;">
                                <?php esc_html_e('Accent color is used for the checkmark and selected border. Border color is for unselected tiles.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Text Colors', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                                <div>
                                    <label for="wolve_loyalty_tile_text_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Title Text', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_tile_text_color"
                                           name="wolve_loyalty_tile_text_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_text_color', '#2d3748')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_tile_text_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_text_color', '#2d3748')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_tile_text_secondary_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Subtitle Text', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_tile_text_secondary_color"
                                           name="wolve_loyalty_tile_text_secondary_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_text_secondary_color', '#718096')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_tile_text_secondary_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tile_text_secondary_color', '#718096')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Progress Bar Colors', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                                <div>
                                    <label for="wolve_loyalty_tier_progress_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Progress Color', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_tier_progress_color"
                                           name="wolve_loyalty_tier_progress_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tier_progress_color', '#3de2c0')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_tier_progress_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tier_progress_color', '#3de2c0')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_tier_progress_bg_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Track Color', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_tier_progress_bg_color"
                                           name="wolve_loyalty_tier_progress_bg_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tier_progress_bg_color', '#e0e0e0')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_tier_progress_bg_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_tier_progress_bg_color', '#e0e0e0')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Progress Bar Style', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <?php $progress_style_option = get_option('wolve_loyalty_tier_progress_style', 'default'); ?>
                            <select name="wolve_loyalty_tier_progress_style" id="wolve_loyalty_tier_progress_style">
                                <option value="default" <?php selected($progress_style_option, 'default'); ?>>
                                    <?php esc_html_e('Default', 'wolve-loyalty'); ?>
                                </option>
                                <option value="minimal" <?php selected($progress_style_option, 'minimal'); ?>>
                                    <?php esc_html_e('Minimal', 'wolve-loyalty'); ?>
                                </option>
                                <option value="gradient" <?php selected($progress_style_option, 'gradient'); ?>>
                                    <?php esc_html_e('Gradient', 'wolve-loyalty'); ?>
                                </option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Stampcard Colors', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                                <div>
                                    <label for="wolve_loyalty_stamp_filled_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Filled Stamp', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_stamp_filled_color"
                                           name="wolve_loyalty_stamp_filled_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_stamp_filled_color', '#5bcfde')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_stamp_filled_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_stamp_filled_color', '#5bcfde')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_stamp_empty_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Empty Stamp Fill', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_stamp_empty_color"
                                           name="wolve_loyalty_stamp_empty_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_stamp_empty_color', '#e0e0e0')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_stamp_empty_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_stamp_empty_color', '#e0e0e0')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                                <div>
                                    <label for="wolve_loyalty_stamp_empty_border_color" style="display: block; margin-bottom: 5px;">
                                        <?php esc_html_e('Empty Stamp Border', 'wolve-loyalty'); ?>
                                    </label>
                                    <input type="color"
                                           id="wolve_loyalty_stamp_empty_border_color"
                                           name="wolve_loyalty_stamp_empty_border_color"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_stamp_empty_border_color', '#cccccc')); ?>">
                                    <input type="text"
                                           id="wolve_loyalty_stamp_empty_border_color_text"
                                           value="<?php echo esc_attr(get_option('wolve_loyalty_stamp_empty_border_color', '#cccccc')); ?>"
                                           style="width: 80px; margin-left: 5px;">
                                </div>
                            </div>
                            <p class="description" style="margin-top: 10px;">
                                <?php esc_html_e('Colors for filled stamps (with checkmark), empty stamp fill, and empty stamp border.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('Preview', 'wolve-loyalty'); ?>
                        </th>
                        <td>
                            <div id="wolve-unified-preview" style="max-width: 400px;">
                                <!-- Benefits Heading -->
                                <h3 id="preview-benefits-heading" style="font-size: 1.2em; font-weight: bold; margin: 0 0 15px 0;"><?php echo esc_html($benefits_heading); ?></h3>
                                <!-- Benefit Tiles -->
                                <div id="tile-preview-item-selected" style="display: flex; align-items: center; padding: 15px 20px; background-color: #f0fbfa; border-radius: 8px; margin-bottom: 10px; border: 2px solid #5bcfde;">
                                    <div id="tile-preview-checkbox-selected" style="width: 22px; height: 22px; border: 2px solid #5bcfde; border-radius: 50%; margin-right: 15px; background-color: #5bcfde; display: flex; align-items: center; justify-content: center;">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="white"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                                    </div>
                                    <div>
                                        <div id="tile-preview-title-selected" style="font-size: 1.1em; font-weight: bold; color: #2d3748;"><?php echo esc_html($no_rewards_text); ?></div>
                                        <div id="tile-preview-subtitle-selected" style="font-size: 0.95em; color: #718096;">(selected)</div>
                                    </div>
                                </div>
                                <div id="tile-preview-item" style="display: flex; align-items: center; padding: 15px 20px; background-color: #ffffff; border-radius: 8px; margin-bottom: 10px; border: 2px solid <?php echo esc_attr(get_option('wolve_loyalty_tile_border_color', '#e2e8f0')); ?>;">
                                    <div id="tile-preview-checkbox" style="width: 22px; height: 22px; border: 2px solid #ccc; border-radius: 50%; margin-right: 15px; background-color: #fff;"></div>
                                    <div>
                                        <div id="tile-preview-title" style="font-size: 1.1em; font-weight: bold; color: #2d3748;">Bonus</div>
                                        <div id="tile-preview-subtitle" style="font-size: 0.95em; color: #718096;">500 points</div>
                                    </div>
                                </div>
                                <!-- Tier Card -->
                                <div id="tier-preview-card" style="padding: 20px 25px; background-color: #ffffff; border-radius: 8px; margin-top: 5px; border: 2px solid <?php echo esc_attr(get_option('wolve_loyalty_tile_border_color', '#e2e8f0')); ?>;">
                                    <div id="tier-preview-title" style="font-size: 1.25em; font-weight: bold; margin-bottom: 2px; color: #2d3748;">Silver Tier</div>
                                    <div id="tier-preview-points" style="font-size: 1.1em; margin-bottom: 2px; color: #2d3748;">Points: 750 / 1000</div>
                                    <div id="tier-preview-next-level" style="font-size: 0.9em; margin-bottom: 2px; color: #718096;">Next tier: Gold</div>
                                    <div id="tier-preview-remaining" style="font-size: 0.9em; margin-bottom: 8px; color: #718096;">250 points left</div>
                                    <div id="progress-preview-container" style="margin-top: 15px; width: 100%;">
                                        <div id="progress-preview-bar" style="width: 100%; height: 20px; border-radius: 10px; background-color: #e0e0e0; overflow: hidden;">
                                            <div id="progress-preview-fill" style="width: 75%; height: 100%; border-radius: 10px; background-color: #3de2c0; transition: all 0.3s ease;"></div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Stampcard Preview -->
                                <div id="stampcard-preview-card" style="padding: 20px 25px; background-color: #ffffff; border-radius: 8px; margin-top: 10px; border: 2px solid <?php echo esc_attr(get_option('wolve_loyalty_tile_border_color', '#e2e8f0')); ?>;">
                                    <div id="stampcard-preview-title" style="font-size: 1.25em; font-weight: bold; margin-bottom: 12px; color: #2d3748;">Stempelkort</div>
                                    <div id="stampcard-preview-stamps" style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                        <div class="stamp-filled" style="width: 28px; height: 28px; border: 2px solid <?php echo esc_attr(get_option('wolve_loyalty_stamp_filled_color', '#5bcfde')); ?>; border-radius: 50%; background-color: <?php echo esc_attr(get_option('wolve_loyalty_stamp_filled_color', '#5bcfde')); ?>; display: flex; align-items: center; justify-content: center;">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="white"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                                        </div>
                                        <div class="stamp-filled" style="width: 28px; height: 28px; border: 2px solid <?php echo esc_attr(get_option('wolve_loyalty_stamp_filled_color', '#5bcfde')); ?>; border-radius: 50%; background-color: <?php echo esc_attr(get_option('wolve_loyalty_stamp_filled_color', '#5bcfde')); ?>; display: flex; align-items: center; justify-content: center;">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="white"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                                        </div>
                                        <div class="stamp-filled" style="width: 28px; height: 28px; border: 2px solid <?php echo esc_attr(get_option('wolve_loyalty_stamp_filled_color', '#5bcfde')); ?>; border-radius: 50%; background-color: <?php echo esc_attr(get_option('wolve_loyalty_stamp_filled_color', '#5bcfde')); ?>; display: flex; align-items: center; justify-content: center;">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="white"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                                        </div>
                                        <div class="stamp-empty" style="width: 28px; height: 28px; border: 2px solid <?php echo esc_attr(get_option('wolve_loyalty_stamp_empty_border_color', '#cccccc')); ?>; border-radius: 50%; background-color: <?php echo esc_attr(get_option('wolve_loyalty_stamp_empty_color', '#e0e0e0')); ?>; box-sizing: border-box;"></div>
                                        <div class="stamp-empty" style="width: 28px; height: 28px; border: 2px solid <?php echo esc_attr(get_option('wolve_loyalty_stamp_empty_border_color', '#cccccc')); ?>; border-radius: 50%; background-color: <?php echo esc_attr(get_option('wolve_loyalty_stamp_empty_color', '#e0e0e0')); ?>; box-sizing: border-box;"></div>
                                        <span id="stampcard-preview-progress" style="font-size: 0.9em; color: #718096; margin-left: 5px;">3/5</span>
                                    </div>
                                    <div id="stampcard-preview-description" style="font-size: 0.9em; color: #718096;">Hver 5 stempel gir en kupong på 200 kr</div>
                                </div>
                            </div>
                            <p class="description" style="margin-top: 10px;">
                                <?php esc_html_e('Preview of how tiles and tier card will appear together.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_tier_progress_enabled"><?php esc_html_e('Show Progress Bar', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       id="wolve_loyalty_tier_progress_enabled"
                                       name="wolve_loyalty_tier_progress_enabled"
                                       value="yes"
                                       <?php checked(get_option('wolve_loyalty_tier_progress_enabled', 'yes'), 'yes'); ?>>
                                <?php esc_html_e('Display progress bar in tier card', 'wolve-loyalty'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th colspan="2" style="padding-top: 30px;">
                            <h3 style="margin: 0;"><?php esc_html_e('Tier Display Labels', 'wolve-loyalty'); ?></h3>
                            <p style="color: #666; margin: 5px 0 0 0; font-weight: normal;">
                                <?php esc_html_e('Customize the text labels for tier display. Leave empty to use default values.', 'wolve-loyalty'); ?>
                            </p>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_tier_points_label"><?php esc_html_e('Points Label', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_tier_points_label"
                                   name="wolve_loyalty_tier_points_label"
                                   value="<?php echo esc_attr(get_option('wolve_loyalty_tier_points_label', '')); ?>"
                                   placeholder="<?php esc_attr_e('Points', 'wolve-loyalty'); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Custom label for "Points". Leave empty for default.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_tier_points_format"><?php esc_html_e('Points Format', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_tier_points_format"
                                   name="wolve_loyalty_tier_points_format"
                                   value="<?php echo esc_attr(get_option('wolve_loyalty_tier_points_format', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_format'))); ?>"
                                   placeholder="{current} / {total}"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Format for points display. Available placeholders: {current}, {total}', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_tier_next_label"><?php esc_html_e('Next Tier Label', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_tier_next_label"
                                   name="wolve_loyalty_tier_next_label"
                                   value="<?php echo esc_attr(get_option('wolve_loyalty_tier_next_label', '')); ?>"
                                   placeholder="<?php esc_attr_e('Next tier', 'wolve-loyalty'); ?>"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Custom label for "Next tier". Leave empty for default.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_tier_points_remaining"><?php esc_html_e('Points Remaining Text', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_tier_points_remaining"
                                   name="wolve_loyalty_tier_points_remaining"
                                   value="<?php echo esc_attr(get_option('wolve_loyalty_tier_points_remaining', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_remaining'))); ?>"
                                   placeholder="{points_remaining} points left"
                                   style="width: 100%; max-width: 400px;">
                            <p class="description">
                                <?php esc_html_e('Format for points remaining display. Available placeholder: {points_remaining}', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Product Points Shortcode Documentation -->
            <div style="margin-top: 40px; padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">
                <h2><?php esc_html_e('How to Use Product Points Display', 'wolve-loyalty'); ?></h2>

                <h3><?php esc_html_e('Automatic Display', 'wolve-loyalty'); ?></h3>
                <p><?php esc_html_e('When enabled above, points automatically appear on all product pages after the price.', 'wolve-loyalty'); ?></p>

                <h3><?php esc_html_e('Manual Shortcode Usage', 'wolve-loyalty'); ?></h3>
                <p><?php esc_html_e('Add this shortcode to any page, post, or product description:', 'wolve-loyalty'); ?></p>
                <code style="display: block; padding: 10px; background: #fff; margin: 10px 0;">[wolve_loyalty_product_points]</code>

                <h3><?php esc_html_e('Shortcode Examples', 'wolve-loyalty'); ?></h3>

                <div style="margin: 15px 0;">
                    <strong><?php esc_html_e('Auto-detect current product:', 'wolve-loyalty'); ?></strong>
                    <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_loyalty_product_points]</code>
                </div>

                <div style="margin: 15px 0;">
                    <strong><?php esc_html_e('Specific product by ID:', 'wolve-loyalty'); ?></strong>
                    <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_loyalty_product_points product_id="123"]</code>
                </div>

                <div style="margin: 15px 0;">
                    <strong><?php esc_html_e('Show even when no points available:', 'wolve-loyalty'); ?></strong>
                    <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_loyalty_product_points show_if_zero="yes"]</code>
                </div>

                <h3><?php esc_html_e('Available Attributes', 'wolve-loyalty'); ?></h3>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Attribute', 'wolve-loyalty'); ?></th>
                            <th><?php esc_html_e('Description', 'wolve-loyalty'); ?></th>
                            <th><?php esc_html_e('Default', 'wolve-loyalty'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>product_id</code></td>
                            <td><?php esc_html_e('Specific product ID to show points for', 'wolve-loyalty'); ?></td>
                            <td><?php esc_html_e('Current product', 'wolve-loyalty'); ?></td>
                        </tr>
                        <tr>
                            <td><code>show_if_zero</code></td>
                            <td><?php esc_html_e('Display message even when no points available', 'wolve-loyalty'); ?></td>
                            <td><code>"no"</code></td>
                        </tr>
                    </tbody>
                </table>

                <h3><?php esc_html_e('Notes', 'wolve-loyalty'); ?></h3>
                <ul style="list-style-type: disc; margin-left: 20px;">
                    <li><?php esc_html_e('The shortcode uses the text and colors configured above', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('Points are calculated based on the active loyalty program cashback percentage', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('For variable products, the lowest price variation is used', 'wolve-loyalty'); ?></li>
                </ul>
            </div>
        </div>
    </form>

    <script>
    // Live preview for product points settings
    jQuery(document).ready(function($) {
        function updatePointsPreview() {
            var bgColor = $('#wolve_loyalty_points_bg_color').val();
            var textColor = $('#wolve_loyalty_points_text_color').val();
            var borderColor = $('#wolve_loyalty_points_border_color').val();
            var pointsText = $('#wolve_loyalty_points_text').val() || 'Earn {points} points with this purchase';
            var style = $('input[name="wolve_loyalty_points_style"]:checked').val();

            // Update preview text
            var previewText = pointsText.replace('{points}', '50');
            $('.wolve-loyalty-product-points-preview .preview-text').text(previewText);

            // Update preview styles
            var $preview = $('.wolve-loyalty-product-points-preview');

            // Base styles
            $preview.css({
                'background': bgColor,
                'color': textColor,
                'border': '1px solid ' + borderColor,
                'padding': '12px 15px',
                'border-radius': '8px',
                'display': 'inline-block'
            });

            // Style variations
            if (style === 'minimal') {
                $preview.css({
                    'background': 'transparent',
                    'border': 'none',
                    'border-bottom': '2px solid ' + borderColor,
                    'border-radius': '0',
                    'padding': '8px 0'
                });
            } else if (style === 'accent') {
                $preview.css({
                    'background': 'linear-gradient(135deg, ' + bgColor + ' 0%, ' + adjustBrightness(bgColor, 20) + ' 100%)',
                    'box-shadow': '0 2px 5px rgba(0,0,0,0.1)'
                });
            }
        }

        // Helper function to adjust brightness
        function adjustBrightness(color, percent) {
            var num = parseInt(color.replace("#",""), 16),
                amt = Math.round(2.55 * percent),
                R = (num >> 16) + amt,
                G = (num >> 8 & 0x00FF) + amt,
                B = (num & 0x0000FF) + amt;
            return "#" + (0x1000000 + (R < 255 ? R < 1 ? 0 : R : 255) * 0x10000 +
                (G < 255 ? G < 1 ? 0 : G : 255) * 0x100 +
                (B < 255 ? B < 1 ? 0 : B : 255)).toString(16).slice(1);
        }

        // Update preview on input change
        $('#wolve_loyalty_points_bg_color, #wolve_loyalty_points_text_color, #wolve_loyalty_points_border_color, #wolve_loyalty_points_text').on('input change', updatePointsPreview);
        $('input[name="wolve_loyalty_points_style"]').on('change', updatePointsPreview);

        // Two-way sync between color pickers and text inputs

        // Background color
        $('#wolve_loyalty_points_bg_color').on('input change', function() {
            $('#wolve_loyalty_points_bg_color_text').val($(this).val());
            updatePointsPreview();
        });
        $('#wolve_loyalty_points_bg_color_text').on('input', function() {
            $('#wolve_loyalty_points_bg_color').val($(this).val());
            updatePointsPreview();
        });

        // Text color
        $('#wolve_loyalty_points_text_color').on('input change', function() {
            $('#wolve_loyalty_points_text_color_text').val($(this).val());
            updatePointsPreview();
        });
        $('#wolve_loyalty_points_text_color_text').on('input', function() {
            $('#wolve_loyalty_points_text_color').val($(this).val());
            updatePointsPreview();
        });

        // Border color
        $('#wolve_loyalty_points_border_color').on('input change', function() {
            $('#wolve_loyalty_points_border_color_text').val($(this).val());
            updatePointsPreview();
        });
        $('#wolve_loyalty_points_border_color_text').on('input', function() {
            $('#wolve_loyalty_points_border_color').val($(this).val());
            updatePointsPreview();
        });

        // Initial preview update
        updatePointsPreview();

        // Tier Progress Bar Preview
        function updateTierProgressPreview() {
            var progressColor = $('#wolve_loyalty_tier_progress_color').val();
            var bgColor = $('#wolve_loyalty_tier_progress_bg_color').val();
            var style = $('#wolve_loyalty_tier_progress_style').val();

            // Update colors
            $('#progress-preview-bar').css('background-color', bgColor);
            $('#progress-preview-fill').css('background-color', progressColor);

            // Update style
            if (style === 'minimal') {
                $('#progress-preview-bar').css({
                    'height': '8px',
                    'box-shadow': 'none',
                    'border': '1px solid rgba(0,0,0,0.1)'
                });
            } else if (style === 'gradient') {
                var lighterColor = progressColor + '88'; // Add transparency
                $('#progress-preview-fill').css('background', 'linear-gradient(90deg, ' + progressColor + ' 0%, ' + lighterColor + ' 100%)');
            } else {
                $('#progress-preview-bar').css({
                    'height': '20px',
                    'box-shadow': 'inset 0 2px 4px rgba(0,0,0,0.1)',
                    'border': 'none'
                });
                $('#progress-preview-fill').css('background-color', progressColor);
            }

            // Update text labels in preview
            updateTierTextPreview();
        }

        // Sync tier progress color inputs
        $('#wolve_loyalty_tier_progress_color').on('input change', function() {
            $('#wolve_loyalty_tier_progress_color_text').val($(this).val());
            updateTierProgressPreview();
        });
        $('#wolve_loyalty_tier_progress_color_text').on('input', function() {
            $('#wolve_loyalty_tier_progress_color').val($(this).val());
            updateTierProgressPreview();
        });

        $('#wolve_loyalty_tier_progress_bg_color').on('input change', function() {
            $('#wolve_loyalty_tier_progress_bg_color_text').val($(this).val());
            updateTierProgressPreview();
        });
        $('#wolve_loyalty_tier_progress_bg_color_text').on('input', function() {
            $('#wolve_loyalty_tier_progress_bg_color').val($(this).val());
            updateTierProgressPreview();
        });

        // Update preview on any change
        $('#wolve_loyalty_tier_progress_style').on('change', updateTierProgressPreview);

        // Initial tier progress preview
        updateTierProgressPreview();

        // Tier Text Preview Update - uses English defaults for example display
        function updateTierTextPreview() {
            // Always use English for preview example
            var pointsLabel = $('#wolve_loyalty_tier_points_label').val() || 'Points';
            var pointsFormat = $('#wolve_loyalty_tier_points_format').val() || '{current} / {total}';
            var nextTierLabel = $('#wolve_loyalty_tier_next_label').val() || 'Next tier';
            var pointsRemainingFormat = $('#wolve_loyalty_tier_points_remaining').val() || '{points_remaining} points left';

            // Format points display
            var formattedPoints = pointsFormat.replace('{current}', '750').replace('{total}', '1000');
            $('#tier-preview-points').text(pointsLabel + ': ' + formattedPoints);

            // Update next tier text
            $('#tier-preview-next-level').text(nextTierLabel + ': Gold');

            // Update points remaining text
            var formattedPointsRemaining = pointsRemainingFormat.replace('{points_remaining}', '250');
            $('#tier-preview-remaining').text(formattedPointsRemaining);
        }

        // Listen for changes on tier text inputs
        $('#wolve_loyalty_tier_points_label, #wolve_loyalty_tier_points_format, #wolve_loyalty_tier_next_label, #wolve_loyalty_tier_points_remaining').on('input keyup', function() {
            updateTierTextPreview();
        });

        // Don't update tier text preview on load - keep hardcoded English example

        // Tile Colors Preview
        function updateTilePreview() {
            var bgColor = $('#wolve_loyalty_tile_bg_color').val();
            var selectedBgColor = $('#wolve_loyalty_tile_selected_bg_color').val();
            var accentColor = $('#wolve_loyalty_tile_accent_color').val();
            var borderColor = $('#wolve_loyalty_tile_border_color').val();
            var textColor = $('#wolve_loyalty_tile_text_color').val();
            var textSecondaryColor = $('#wolve_loyalty_tile_text_secondary_color').val();

            // Update normal tile
            $('#tile-preview-item').css({
                'background-color': bgColor,
                'border-color': borderColor
            });
            $('#tile-preview-title').css('color', textColor);
            $('#tile-preview-subtitle').css('color', textSecondaryColor);

            // Update selected tile
            $('#tile-preview-item-selected').css({
                'background-color': selectedBgColor,
                'border-color': accentColor
            });
            $('#tile-preview-checkbox-selected').css({
                'background-color': accentColor,
                'border-color': accentColor
            });
            $('#tile-preview-title-selected').css('color', textColor);
            $('#tile-preview-subtitle-selected').css('color', textSecondaryColor);

            // Update tier card
            $('#tier-preview-card').css({
                'background-color': bgColor,
                'border-color': borderColor
            });
            $('#tier-preview-title').css('color', textColor);
            $('#tier-preview-points').css('color', textColor);
            $('#tier-preview-next-level').css('color', textSecondaryColor);
            $('#tier-preview-remaining').css('color', textSecondaryColor);

            // Update stampcard preview
            $('#stampcard-preview-card').css({
                'background-color': bgColor,
                'border-color': borderColor
            });
            $('#stampcard-preview-title').css('color', textColor);
            $('#stampcard-preview-progress').css('color', textSecondaryColor);
            $('#stampcard-preview-description').css('color', textSecondaryColor);

            // Update heading color
            $('#preview-benefits-heading').css('color', textColor);
        }

        // Sync tile color inputs
        $('#wolve_loyalty_tile_bg_color').on('input change', function() {
            $('#wolve_loyalty_tile_bg_color_text').val($(this).val());
            updateTilePreview();
        });
        $('#wolve_loyalty_tile_bg_color_text').on('input', function() {
            $('#wolve_loyalty_tile_bg_color').val($(this).val());
            updateTilePreview();
        });

        $('#wolve_loyalty_tile_selected_bg_color').on('input change', function() {
            $('#wolve_loyalty_tile_selected_bg_color_text').val($(this).val());
            updateTilePreview();
        });
        $('#wolve_loyalty_tile_selected_bg_color_text').on('input', function() {
            $('#wolve_loyalty_tile_selected_bg_color').val($(this).val());
            updateTilePreview();
        });

        $('#wolve_loyalty_tile_accent_color').on('input change', function() {
            $('#wolve_loyalty_tile_accent_color_text').val($(this).val());
            updateTilePreview();
        });
        $('#wolve_loyalty_tile_accent_color_text').on('input', function() {
            $('#wolve_loyalty_tile_accent_color').val($(this).val());
            updateTilePreview();
        });

        $('#wolve_loyalty_tile_text_color').on('input change', function() {
            $('#wolve_loyalty_tile_text_color_text').val($(this).val());
            updateTilePreview();
        });
        $('#wolve_loyalty_tile_text_color_text').on('input', function() {
            $('#wolve_loyalty_tile_text_color').val($(this).val());
            updateTilePreview();
        });

        $('#wolve_loyalty_tile_text_secondary_color').on('input change', function() {
            $('#wolve_loyalty_tile_text_secondary_color_text').val($(this).val());
            updateTilePreview();
        });
        $('#wolve_loyalty_tile_text_secondary_color_text').on('input', function() {
            $('#wolve_loyalty_tile_text_secondary_color').val($(this).val());
            updateTilePreview();
        });

        $('#wolve_loyalty_tile_border_color').on('input change', function() {
            $('#wolve_loyalty_tile_border_color_text').val($(this).val());
            updateTilePreview();
        });
        $('#wolve_loyalty_tile_border_color_text').on('input', function() {
            $('#wolve_loyalty_tile_border_color').val($(this).val());
            updateTilePreview();
        });

        // Initial tile preview update
        updateTilePreview();

        // Benefits text preview update
        $('#wolve_loyalty_benefits_heading').on('input keyup', function() {
            var heading = $(this).val() || '<?php echo esc_js(__('Your benefits', 'wolve-loyalty')); ?>';
            $('#preview-benefits-heading').text(heading);
        });

        $('#wolve_loyalty_no_rewards_text').on('input keyup', function() {
            var noRewardsText = $(this).val() || '<?php echo esc_js(__('Do not use my rewards', 'wolve-loyalty')); ?>';
            $('#tile-preview-title-selected').text(noRewardsText);
        });

        // Stampcard color preview update
        function updateStampcardPreview() {
            var filledColor = $('#wolve_loyalty_stamp_filled_color').val();
            var emptyColor = $('#wolve_loyalty_stamp_empty_color').val();
            var emptyBorderColor = $('#wolve_loyalty_stamp_empty_border_color').val();

            $('#stampcard-preview-stamps .stamp-filled').css({
                'background-color': filledColor,
                'border-color': filledColor
            });
            $('#stampcard-preview-stamps .stamp-empty').css({
                'background-color': emptyColor,
                'border-color': emptyBorderColor
            });
        }

        // Sync stampcard color inputs
        $('#wolve_loyalty_stamp_filled_color').on('input change', function() {
            $('#wolve_loyalty_stamp_filled_color_text').val($(this).val());
            updateStampcardPreview();
        });
        $('#wolve_loyalty_stamp_filled_color_text').on('input', function() {
            $('#wolve_loyalty_stamp_filled_color').val($(this).val());
            updateStampcardPreview();
        });

        $('#wolve_loyalty_stamp_empty_color').on('input change', function() {
            $('#wolve_loyalty_stamp_empty_color_text').val($(this).val());
            updateStampcardPreview();
        });
        $('#wolve_loyalty_stamp_empty_color_text').on('input', function() {
            $('#wolve_loyalty_stamp_empty_color').val($(this).val());
            updateStampcardPreview();
        });

        $('#wolve_loyalty_stamp_empty_border_color').on('input change', function() {
            $('#wolve_loyalty_stamp_empty_border_color_text').val($(this).val());
            updateStampcardPreview();
        });
        $('#wolve_loyalty_stamp_empty_border_color_text').on('input', function() {
            $('#wolve_loyalty_stamp_empty_border_color').val($(this).val());
            updateStampcardPreview();
        });

        // Initial stampcard preview update
        updateStampcardPreview();
    });
    </script>

    <?php
        } elseif ($tab === 'vipps') {
            ?>
    <?php
    // Handle save for Vipps settings
    if (isset($_POST['wolve_vipps_nonce']) && wp_verify_nonce($_POST['wolve_vipps_nonce'], 'save_wolve_vipps')) {
        $updated = false;

        // Save Vipps login URL
        if (isset($_POST['wolve_loyalty_vipps_login_url'])) {
            update_option('wolve_loyalty_vipps_login_url', esc_url_raw(wp_unslash($_POST['wolve_loyalty_vipps_login_url'])));
            $updated = true;
        }

        if ($updated) {
            add_settings_error('wolve_loyalty_vipps', 'settings_updated',
                __('Vipps settings saved successfully.', 'wolve-loyalty'), 'updated');
        }
    }

    // Get current values
    $vipps_login_url = get_option('wolve_loyalty_vipps_login_url', '');
    ?>

    <form method="post">
        <?php wp_nonce_field('save_wolve_vipps', 'wolve_vipps_nonce'); ?>

        <div style="margin-top: 20px; position: relative; max-width: 825px;">
            <div style="position: absolute; top: 0; right: 0;">
                <?php submit_button(__('Save Changes', 'wolve-loyalty'), 'primary', 'submit', false); ?>
            </div>

            <h2 style="margin-top: 0; margin-right: 150px;"><?php esc_html_e('Vipps Settings', 'wolve-loyalty'); ?></h2>
            <?php settings_errors('wolve_loyalty_vipps'); ?>

            <table class="form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_vipps_login_url"><?php esc_html_e('Vipps Member Login URL', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_vipps_login_url"
                                   name="wolve_loyalty_vipps_login_url"
                                   value="<?php echo esc_attr($vipps_login_url); ?>"
                                   placeholder="<?php echo esc_attr(wp_login_url()); ?>"
                                   style="width: 100%; max-width: 600px;">
                            <p class="description">
                                <?php esc_html_e('The URL where existing members should be redirected when they try to sign up again. This link will appear in the message "Du er allerede medlem! Trykk HER for å logge inn." Leave empty to use the default WordPress login page.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <hr style="margin: 30px 0;">

            <h3><?php esc_html_e('Usage Information', 'wolve-loyalty'); ?></h3>
            <p><?php esc_html_e('When a user who is already a member tries to sign up through the Vipps form, they will see a message with a clickable link. The link will redirect them to the URL configured above.', 'wolve-loyalty'); ?></p>
            <p><?php esc_html_e('Example URLs:', 'wolve-loyalty'); ?></p>
            <ul style="list-style-type: disc; margin-left: 20px;">
                <li><code>/my-account</code> - <?php esc_html_e('WooCommerce My Account page', 'wolve-loyalty'); ?></li>
                <li><code>/login</code> - <?php esc_html_e('Custom login page', 'wolve-loyalty'); ?></li>
                <li><code>https://example.com/member-login</code> - <?php esc_html_e('Full URL to any page', 'wolve-loyalty'); ?></li>
            </ul>

            <!-- Vipps Signup Shortcode Documentation -->
            <div style="margin-top: 40px; padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">
                <h2><?php esc_html_e('How to Use Vipps Signup Form', 'wolve-loyalty'); ?></h2>

                <h3><?php esc_html_e('Basic Usage', 'wolve-loyalty'); ?></h3>
                <p><?php esc_html_e('Add this shortcode to any page or post to display the Vipps signup form:', 'wolve-loyalty'); ?></p>
                <code style="display: block; padding: 10px; background: #fff; margin: 10px 0;">[wolve_vipps_signup]</code>

                <h3><?php esc_html_e('Shortcode Examples', 'wolve-loyalty'); ?></h3>

                <div style="margin: 15px 0;">
                    <strong><?php esc_html_e('Default Vipps signup form:', 'wolve-loyalty'); ?></strong>
                    <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_vipps_signup]</code>
                </div>

                <div style="margin: 15px 0;">
                    <strong><?php esc_html_e('With custom button text:', 'wolve-loyalty'); ?></strong>
                    <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_vipps_signup button_text="Bli medlem med Vipps"]</code>
                </div>

                <div style="margin: 15px 0;">
                    <strong><?php esc_html_e('With custom success message:', 'wolve-loyalty'); ?></strong>
                    <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_vipps_signup success_message="Velkommen! Du er nå registrert."]</code>
                </div>

                <div style="margin: 15px 0;">
                    <strong><?php esc_html_e('Full customization example:', 'wolve-loyalty'); ?></strong>
                    <code style="display: block; padding: 10px; background: #fff; margin: 5px 0;">[wolve_vipps_signup button_text="Registrer deg med Vipps" success_message="Takk for registreringen!" form_title="Bli medlem i vårt lojalitetsprogram"]</code>
                </div>

                <h3><?php esc_html_e('Available Attributes', 'wolve-loyalty'); ?></h3>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Attribute', 'wolve-loyalty'); ?></th>
                            <th><?php esc_html_e('Description', 'wolve-loyalty'); ?></th>
                            <th><?php esc_html_e('Default', 'wolve-loyalty'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>form_title</code></td>
                            <td><?php esc_html_e('Title displayed above the form', 'wolve-loyalty'); ?></td>
                            <td><?php esc_html_e('"Bli medlem med Vipps"', 'wolve-loyalty'); ?></td>
                        </tr>
                        <tr>
                            <td><code>button_text</code></td>
                            <td><?php esc_html_e('Text displayed on the Vipps signup button', 'wolve-loyalty'); ?></td>
                            <td><?php esc_html_e('"Registrer med Vipps"', 'wolve-loyalty'); ?></td>
                        </tr>
                        <tr>
                            <td><code>success_message</code></td>
                            <td><?php esc_html_e('Message shown after successful signup', 'wolve-loyalty'); ?></td>
                            <td><?php esc_html_e('"Registrering fullført! Velkommen til vårt lojalitetsprogram."', 'wolve-loyalty'); ?></td>
                        </tr>
                        <tr>
                            <td><code>error_message</code></td>
                            <td><?php esc_html_e('Message shown if signup fails', 'wolve-loyalty'); ?></td>
                            <td><?php esc_html_e('"Noe gikk galt. Vennligst prøv igjen."', 'wolve-loyalty'); ?></td>
                        </tr>
                    </tbody>
                </table>

                <h3><?php esc_html_e('How It Works', 'wolve-loyalty'); ?></h3>
                <ol style="list-style-type: decimal; margin-left: 20px;">
                    <li><?php esc_html_e('User enters their Norwegian phone number', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('Opens Vipps app for secure authentication', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('User approves sharing their information', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('Member account is automatically created', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('Existing members see the login link configured above', 'wolve-loyalty'); ?></li>
                </ol>

                <h3><?php esc_html_e('Important Notes', 'wolve-loyalty'); ?></h3>
                <ul style="list-style-type: disc; margin-left: 20px;">
                    <li><?php esc_html_e('Vipps signup only works with Norwegian phone numbers', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('Users must have the Vipps app installed on their phone', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('The form includes automatic phone number validation', 'wolve-loyalty'); ?></li>
                    <li><?php esc_html_e('Existing members cannot sign up again and will see the login link', 'wolve-loyalty'); ?></li>
                </ul>
            </div>
        </div>
    </form>

    <?php
        } elseif ($tab === 'info-page') {
            // Handle save for Info Page settings
            if (isset($_POST['wolve_info_page_nonce']) && wp_verify_nonce($_POST['wolve_info_page_nonce'], 'save_wolve_info_page')) {
                $updated = false;

                // Save registration URL
                if (isset($_POST['wolve_loyalty_registration_url'])) {
                    update_option('wolve_loyalty_registration_url', esc_url_raw(wp_unslash($_POST['wolve_loyalty_registration_url'])));
                    $updated = true;
                }

                // Save button text
                if (isset($_POST['wolve_loyalty_info_button_text'])) {
                    update_option('wolve_loyalty_info_button_text', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_info_button_text'])));
                    $updated = true;
                }

                // Save CTA title text
                if (isset($_POST['wolve_loyalty_info_cta_title'])) {
                    update_option('wolve_loyalty_info_cta_title', sanitize_text_field(wp_unslash($_POST['wolve_loyalty_info_cta_title'])));
                    $updated = true;
                }

                // Save colors
                $color_fields = [
                    'wolve_info_title_color' => '#1a1a1a',      // Title text color
                    'wolve_info_tier_bg' => '#1a1a1a',          // Tier card background
                    'wolve_info_tier_text' => '#ffffff',        // Tier card text
                    'wolve_info_table_bg' => '#ffffff',         // Table background
                    'wolve_info_table_text' => '#1a1a1a',       // Table text
                    'wolve_info_checkmark' => '#1a1a1a',        // Checkmark color
                    'wolve_info_cta_bg' => '#1a1a1a',           // CTA button background
                    'wolve_info_cta_text' => '#ffffff',         // CTA button text
                    'wolve_info_accent_color' => '#3de2c0',     // Mint accent color for highlights
                ];

                foreach ($color_fields as $option => $default) {
                    if (isset($_POST[$option])) {
                        update_option($option, sanitize_hex_color(wp_unslash($_POST[$option])));
                        $updated = true;
                    }
                }

                if ($updated) {
                    add_settings_error('wolve_loyalty_info_page', 'settings_updated',
                        __('Info Page settings saved successfully.', 'wolve-loyalty'), 'updated');
                }
            }

            // Get current values
            $registration_url = get_option('wolve_loyalty_registration_url', '');
            $button_text = get_option('wolve_loyalty_info_button_text', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_info_button_text'));
            $cta_title = get_option('wolve_loyalty_info_cta_title', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_info_cta_title'));
            ?>

    <form method="post">
        <?php wp_nonce_field('save_wolve_info_page', 'wolve_info_page_nonce'); ?>

        <div style="margin-top: 20px; position: relative; max-width: 825px;">
            <div style="position: absolute; top: 0; right: 0;">
                <?php submit_button(__('Save Changes', 'wolve-loyalty'), 'primary', 'submit', false); ?>
            </div>

            <h2 style="margin-top: 0; margin-right: 150px;"><?php esc_html_e('Info Page Settings', 'wolve-loyalty'); ?></h2>
            <?php settings_errors('wolve_loyalty_info_page'); ?>

            <table class="form-table" style="margin-top: 20px;">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_registration_url"><?php esc_html_e('Registration URL', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="url"
                                   id="wolve_loyalty_registration_url"
                                   name="wolve_loyalty_registration_url"
                                   value="<?php echo esc_attr($registration_url); ?>"
                                   placeholder="https://example.com/register"
                                   style="width: 100%; max-width: 600px;">
                            <p class="description">
                                <?php esc_html_e('The URL where users will be redirected when clicking the button', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_info_button_text"><?php esc_html_e('Button Text', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_info_button_text"
                                   name="wolve_loyalty_info_button_text"
                                   value="<?php echo esc_attr($button_text); ?>"
                                   placeholder="<?php esc_attr_e('Registrer deg nå', 'wolve-loyalty'); ?>"
                                   style="width: 100%; max-width: 600px;">
                            <p class="description">
                                <?php esc_html_e('Text displayed on the registration button', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_loyalty_info_cta_title"><?php esc_html_e('CTA Title', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="wolve_loyalty_info_cta_title"
                                   name="wolve_loyalty_info_cta_title"
                                   value="<?php echo esc_attr($cta_title); ?>"
                                   placeholder="<?php esc_attr_e('Eksklusive tilbud kun for %s-medlemmer', 'wolve-loyalty'); ?>"
                                   style="width: 100%; max-width: 600px;">
                            <p class="description">
                                <?php esc_html_e('Title text above the button. Use %s where the program name should appear.', 'wolve-loyalty'); ?>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <h3><?php esc_html_e('Color Customization', 'wolve-loyalty'); ?></h3>
            <p class="description"><?php esc_html_e('Customize the colors used in the loyalty info page.', 'wolve-loyalty'); ?></p>

            <table class="form-table">
                <tbody>
                    <tr>
                        <th colspan="2">
                            <h4 style="margin: 10px 0;"><?php esc_html_e('Title & Header', 'wolve-loyalty'); ?></h4>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_title_color"><?php esc_html_e('Title Color', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_title_color" name="wolve_info_title_color"
                                   value="<?php echo esc_attr(get_option('wolve_info_title_color', '#1a1a1a')); ?>" />
                            <p class="description"><?php esc_html_e('Color of the main title text', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th colspan="2">
                            <h4 style="margin: 10px 0;"><?php esc_html_e('Tier Cards', 'wolve-loyalty'); ?></h4>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_tier_bg"><?php esc_html_e('Tier Card Background', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_tier_bg" name="wolve_info_tier_bg"
                                   value="<?php echo esc_attr(get_option('wolve_info_tier_bg', '#1a1a1a')); ?>" />
                            <p class="description"><?php esc_html_e('Background color of tier cards (Basis, Pluss, Pro)', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_tier_text"><?php esc_html_e('Tier Card Text', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_tier_text" name="wolve_info_tier_text"
                                   value="<?php echo esc_attr(get_option('wolve_info_tier_text', '#ffffff')); ?>" />
                            <p class="description"><?php esc_html_e('Text color in tier cards', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th colspan="2">
                            <h4 style="margin: 10px 0;"><?php esc_html_e('Benefits Table', 'wolve-loyalty'); ?></h4>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_table_bg"><?php esc_html_e('Table Background', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_table_bg" name="wolve_info_table_bg"
                                   value="<?php echo esc_attr(get_option('wolve_info_table_bg', '#ffffff')); ?>" />
                            <p class="description"><?php esc_html_e('Background color of the benefits table', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_table_text"><?php esc_html_e('Table Text', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_table_text" name="wolve_info_table_text"
                                   value="<?php echo esc_attr(get_option('wolve_info_table_text', '#1a1a1a')); ?>" />
                            <p class="description"><?php esc_html_e('Text color in the benefits table', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_checkmark"><?php esc_html_e('Checkmark Color', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_checkmark" name="wolve_info_checkmark"
                                   value="<?php echo esc_attr(get_option('wolve_info_checkmark', '#1a1a1a')); ?>" />
                            <p class="description"><?php esc_html_e('Color of checkmarks in the benefits table', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th colspan="2">
                            <h4 style="margin: 10px 0;"><?php esc_html_e('Call to Action Button', 'wolve-loyalty'); ?></h4>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_cta_bg"><?php esc_html_e('Button Background', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_cta_bg" name="wolve_info_cta_bg"
                                   value="<?php echo esc_attr(get_option('wolve_info_cta_bg', '#1a1a1a')); ?>" />
                            <p class="description"><?php esc_html_e('Background color of the "Registrer deg nå" button', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_cta_text"><?php esc_html_e('Button Text Color', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_cta_text" name="wolve_info_cta_text"
                                   value="<?php echo esc_attr(get_option('wolve_info_cta_text', '#ffffff')); ?>" />
                            <p class="description"><?php esc_html_e('Text color of the CTA button', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th colspan="2">
                            <h4 style="margin: 10px 0;"><?php esc_html_e('Accent Colors', 'wolve-loyalty'); ?></h4>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="wolve_info_accent_color"><?php esc_html_e('Highlight Color', 'wolve-loyalty'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="wolve-color-field" id="wolve_info_accent_color" name="wolve_info_accent_color"
                                   value="<?php echo esc_attr(get_option('wolve_info_accent_color', '#3de2c0')); ?>" />
                            <p class="description"><?php esc_html_e('Accent color for cashpoints rate, first purchase bonus, and other highlights', 'wolve-loyalty'); ?></p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div style="margin-top: 20px;">
                <?php submit_button(__('Save Changes', 'wolve-loyalty'), 'primary', '', false); ?>
            </div>

            <div style="margin-top: 40px; padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">
                <h3><?php esc_html_e('How to Use the Info Page', 'wolve-loyalty'); ?></h3>
                <p><?php esc_html_e('Add this shortcode to any page or post to display the loyalty program info page:', 'wolve-loyalty'); ?></p>
                <code style="display: block; padding: 10px; background: #fff; margin: 10px 0;">[wolve_loyalty_info]</code>

                <h4><?php esc_html_e('Shortcode Options', 'wolve-loyalty'); ?></h4>
                <ul>
                    <li><code>show_description="false"</code> - <?php esc_html_e('Hide the program description', 'wolve-loyalty'); ?></li>
                    <li><code>cache_hours="0"</code> - <?php esc_html_e('Disable caching (for development)', 'wolve-loyalty'); ?></li>
                </ul>
            </div>
        </div>
    </form>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Initialize color pickers
        $('.wolve-color-field').wpColorPicker();
    });
    </script>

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
    // General tab settings
    register_setting('wolve_loyalty_options', 'wolve_loyalty_api_key', 'sanitize_text_field');
    register_setting('wolve_loyalty_options', 'wolve_loyalty_company_id', 'sanitize_text_field');
    register_setting('wolve_loyalty_options', 'wolve_loyalty_require_phone_field', 'absint');
    register_setting('wolve_loyalty_options', 'wolve_loyalty_register_all_as_members', 'absint');
    
    // Signup form tab settings - handled manually, not through Settings API
    // register_setting('wolve_loyalty_signup_options', 'wolve_loyalty_signup_defaults', 'wolve_loyalty_sanitize_signup_defaults');

    // General tab section
    add_settings_section(
        'wolve_loyalty_main_section',
        'Main Settings',
        null,
        'wolve-loyalty'
    );
    
    // Signup form tab - rendered directly without settings sections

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
    add_settings_field(
        'wolve_loyalty_register_all_as_members',
        'Automatic Member Registration',
        'wolve_loyalty_register_all_as_members_callback',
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
function wolve_loyalty_register_all_as_members_callback()
{
    $option = get_option('wolve_loyalty_register_all_as_members', 1); // Default to 1 (enabled)
    echo "<input type='checkbox' name='wolve_loyalty_register_all_as_members' value='1' " . checked(1, $option, false) . " /> Register all customers who sign up as members";
}

function wolve_loyalty_sanitize_signup_defaults($input)
{
    $sanitized = [];

    // Check if form was actually submitted using the placeholder field
    $form_submitted = isset($input['_placeholder']);

    // Process show_fields array
    if ($form_submitted && isset($input['show_fields']) && is_array($input['show_fields'])) {
        // Form was submitted with fields selected
        $show_fields = array_unique($input['show_fields']);

        // If phone_number is visible, automatically include country_code
        if (in_array('phone_number', $show_fields) && !in_array('country_code', $show_fields)) {
            array_unshift($show_fields, 'country_code');
        }

        // Ensure at least email is visible if phone is not (need one identifier)
        if (!in_array('phone_number', $show_fields) && !in_array('email', $show_fields)) {
            $show_fields[] = 'email';
        }

        $sanitized['show_fields'] = implode(',', array_map('sanitize_text_field', $show_fields));
    } else if ($form_submitted) {
        // Form was submitted but no fields selected - default to email
        $sanitized['show_fields'] = 'email';
    } else {
        // Fallback - shouldn't happen in normal flow
        $sanitized['show_fields'] = 'email';
    }

    // Process required_fields array
    $show_fields_array = explode(',', $sanitized['show_fields']);

    if ($form_submitted && isset($input['required_fields']) && is_array($input['required_fields'])) {
        $required_fields = array_unique($input['required_fields']);

        // If phone_number is visible, it must be required (add country_code too)
        if (in_array('phone_number', $show_fields_array)) {
            if (!in_array('phone_number', $required_fields)) {
                $required_fields[] = 'phone_number';
            }
            if (!in_array('country_code', $required_fields)) {
                array_unshift($required_fields, 'country_code');
            }
        }

        // If email is visible, it must be required
        if (in_array('email', $show_fields_array)) {
            if (!in_array('email', $required_fields)) {
                $required_fields[] = 'email';
            }
        }

        $sanitized['required_fields'] = implode(',', array_map('sanitize_text_field', $required_fields));
    } else if ($form_submitted) {
        // Form was submitted - auto-require visible identifier fields
        $auto_required = [];
        if (in_array('phone_number', $show_fields_array)) {
            $auto_required[] = 'country_code';
            $auto_required[] = 'phone_number';
        }
        if (in_array('email', $show_fields_array)) {
            $auto_required[] = 'email';
        }
        $sanitized['required_fields'] = implode(',', $auto_required);
    } else {
        // Fallback
        $sanitized['required_fields'] = '';
    }

    // Sanitize text fields - use existing values as fallback if not provided
    $existing = get_option('wolve_loyalty_signup_defaults', []);

    $sanitized['form_title'] = isset($input['form_title'])
        ? sanitize_text_field($input['form_title'])
        : (isset($existing['form_title']) ? $existing['form_title'] : 'Join Our Loyalty Program');

    $sanitized['form_description'] = isset($input['form_description'])
        ? sanitize_textarea_field($input['form_description'])
        : (isset($existing['form_description']) ? $existing['form_description'] : '');

    $sanitized['button_text'] = isset($input['button_text'])
        ? sanitize_text_field($input['button_text'])
        : (isset($existing['button_text']) ? $existing['button_text'] : 'Join Loyalty Program');

    $sanitized['success_message'] = isset($input['success_message'])
        ? sanitize_text_field($input['success_message'])
        : (isset($existing['success_message']) ? $existing['success_message'] : 'Thank you for joining our loyalty program!');

    $sanitized['already_member_message'] = isset($input['already_member_message'])
        ? sanitize_text_field($input['already_member_message'])
        : (isset($existing['already_member_message']) ? $existing['already_member_message'] : 'You are already a member of our loyalty program!');

    $sanitized['marketing_consent_notice'] = isset($input['marketing_consent_notice'])
        ? sanitize_textarea_field($input['marketing_consent_notice'])
        : (isset($existing['marketing_consent_notice']) ? $existing['marketing_consent_notice'] : 'By joining this program you accept our marketing conditions, and will receive offers on email and SMS');

    $sanitized['hide_form_shadow'] = !empty($input['hide_form_shadow']) ? '1' : '';

    return $sanitized;
}

function wolve_loyalty_signup_defaults_callback()
{
    $defaults = get_option('wolve_loyalty_signup_defaults', Wolve_Loyalty_Text_Defaults::get_signup_defaults());
    
    error_log('Form display - retrieved defaults: ' . print_r($defaults, true));
    
    $available_fields = [
        'country_code' => 'Country Code',
        'phone_number' => 'Phone Number',
        'email' => 'Email Address',
        'first_name' => 'First Name',
        'last_name' => 'Last Name',
        'address' => 'Street Address',
        'city' => 'City',
        'postal_code' => 'Postal Code',
        'country' => 'Country'
    ];
    
    $show_fields = explode(',', $defaults['show_fields']);
    $required_fields = explode(',', $defaults['required_fields']);
    ?>
    <div style="border: 1px solid #ccc; padding: 15px; background: #f9f9f9; margin: 10px 0; position: relative;">
        <div style="position: absolute; top: 15px; right: 15px;">
            <?php submit_button(__('Save Changes', 'wolve-loyalty'), 'primary', 'submit', false); ?>
        </div>
        <h2 style="margin-top: 0; margin-right: 150px;"><?php esc_html_e('Default Form Configuration', 'wolve-loyalty'); ?></h2>
        <p style="color: #666; margin-bottom: 20px;"><?php esc_html_e('Configure the default settings for your signup forms. These can be overridden using shortcode attributes.', 'wolve-loyalty'); ?></p>
        
        <div style="display: flex; flex-wrap: wrap; gap: 30px; margin-bottom: 20px;">
            <div style="flex: 1; min-width: 280px;">
                <h3 style="margin-top: 0;"><?php esc_html_e('Default Visible Fields', 'wolve-loyalty'); ?></h3>
                <p style="color: #666; font-size: 12px;">Select which fields should be visible by default in the signup form:</p>
                <p style="color: #666; font-size: 11px; font-style: italic;">Note: Phone and email are required when visible. At least one must be shown.</p>
                <!-- Hidden placeholder to ensure array exists in POST -->
                <input type="hidden" name="wolve_loyalty_signup_defaults[_placeholder]" value="1">
                <?php foreach ($available_fields as $field => $label): ?>
                    <?php
                    // Country code is only shown when phone is visible (handled by JS)
                    if ($field === 'country_code') continue;
                    $field_label = $label;
                    if ($field === 'phone_number' || $field === 'email') {
                        $field_label .= ' (required when visible)';
                    }
                    ?>
                    <label style="display: block; margin: 5px 0;">
                        <input type="checkbox"
                               name="wolve_loyalty_signup_defaults[show_fields][]"
                               value="<?php echo esc_attr($field); ?>"
                               id="show_field_<?php echo esc_attr($field); ?>"
                               <?php checked(in_array($field, $show_fields)); ?>>
                        <?php echo esc_html($field_label); ?>
                    </label>
                <?php endforeach; ?>
            </div>
            
            <div style="flex: 1; min-width: 280px;">
                <h3 style="margin-top: 0;"><?php esc_html_e('Default Required Fields', 'wolve-loyalty'); ?></h3>
                <p style="color: #666; font-size: 12px;">Select which fields should be required by default:</p>
                <p style="color: #666; font-size: 11px; font-style: italic;">Phone and email are automatically required when visible.</p>
                <?php foreach ($available_fields as $field => $label): ?>
                    <?php
                    // Country code requirement follows phone visibility
                    if ($field === 'country_code') continue;
                    // Phone number is automatically required when visible (shown as disabled checkbox)
                    if ($field === 'phone_number'):
                        $phone_visible = in_array('phone_number', $show_fields);
                    ?>
                    <label style="display: block; margin: 5px 0; opacity: 0.7;" id="required_phone_label">
                        <input type="checkbox" checked disabled style="margin-right: 5px;">
                        <?php echo esc_html($label); ?> (auto-required when visible)
                        <input type="hidden" name="wolve_loyalty_signup_defaults[required_fields][]" value="phone_number" id="required_phone_hidden" <?php if (!$phone_visible) echo 'disabled'; ?>>
                    </label>
                    <?php elseif ($field === 'email'):
                        $email_visible = in_array('email', $show_fields);
                    ?>
                    <label style="display: block; margin: 5px 0; opacity: 0.7;" id="required_email_label">
                        <input type="checkbox" checked disabled style="margin-right: 5px;">
                        <?php echo esc_html($label); ?> (auto-required when visible)
                        <input type="hidden" name="wolve_loyalty_signup_defaults[required_fields][]" value="email" id="required_email_hidden" <?php if (!$email_visible) echo 'disabled'; ?>>
                    </label>
                    <?php else: ?>
                    <label style="display: block; margin: 5px 0;">
                        <input type="checkbox"
                               name="wolve_loyalty_signup_defaults[required_fields][]"
                               value="<?php echo esc_attr($field); ?>"
                               <?php checked(in_array($field, $required_fields)); ?>>
                        <?php echo esc_html($label); ?>
                    </label>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div style="display: flex; flex-wrap: wrap; gap: 30px; margin-top: 20px;">
            <div style="flex: 1; min-width: 300px;">
                <h3 style="margin-top: 0;"><?php esc_html_e('Default Text Settings', 'wolve-loyalty'); ?></h3>
                <div style="margin-bottom: 15px;">
                    <label for="form_title" style="display: block; margin-bottom: 5px; font-weight: 600;"><?php esc_html_e('Form Title', 'wolve-loyalty'); ?></label>
                    <input type="text" id="form_title" name="wolve_loyalty_signup_defaults[form_title]" 
                           value="<?php echo esc_attr($defaults['form_title']); ?>" style="width: 100%; padding: 5px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label for="form_description" style="display: block; margin-bottom: 5px; font-weight: 600;"><?php esc_html_e('Form Description', 'wolve-loyalty'); ?></label>
                    <textarea id="form_description" name="wolve_loyalty_signup_defaults[form_description]" 
                              style="width: 100%; padding: 5px;" rows="3"><?php echo esc_textarea($defaults['form_description']); ?></textarea>
                </div>
                <div style="margin-bottom: 15px;">
                    <label for="button_text" style="display: block; margin-bottom: 5px; font-weight: 600;"><?php esc_html_e('Button Text', 'wolve-loyalty'); ?></label>
                    <input type="text" id="button_text" name="wolve_loyalty_signup_defaults[button_text]" 
                           value="<?php echo esc_attr($defaults['button_text']); ?>" style="width: 100%; padding: 5px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label for="success_message" style="display: block; margin-bottom: 5px; font-weight: 600;"><?php esc_html_e('Success Message', 'wolve-loyalty'); ?></label>
                    <input type="text" id="success_message" name="wolve_loyalty_signup_defaults[success_message]"
                           value="<?php echo esc_attr($defaults['success_message']); ?>" style="width: 100%; padding: 5px;">
                    <small style="color: #666;"><?php esc_html_e('Message shown after successful signup', 'wolve-loyalty'); ?></small>
                </div>
                <div style="margin-bottom: 15px;">
                    <label for="already_member_message" style="display: block; margin-bottom: 5px; font-weight: 600;"><?php esc_html_e('Already Member Message', 'wolve-loyalty'); ?></label>
                    <input type="text" id="already_member_message" name="wolve_loyalty_signup_defaults[already_member_message]"
                           value="<?php echo esc_attr(isset($defaults['already_member_message']) ? $defaults['already_member_message'] : 'Du er allerede medlem av vår kundeklubb!'); ?>" style="width: 100%; padding: 5px;">
                    <small style="color: #666;"><?php esc_html_e('Message shown when someone tries to sign up but is already a member', 'wolve-loyalty'); ?></small>
                </div>
                <div style="margin-bottom: 15px;">
                    <label for="marketing_consent_notice" style="display: block; margin-bottom: 5px; font-weight: 600;"><?php esc_html_e('Marketing Consent Notice', 'wolve-loyalty'); ?></label>
                    <textarea id="marketing_consent_notice" name="wolve_loyalty_signup_defaults[marketing_consent_notice]" 
                              style="width: 100%; padding: 5px;" rows="2"><?php echo esc_textarea($defaults['marketing_consent_notice']); ?></textarea>
                    <p style="color: #666; font-size: 11px; margin-top: 5px;"><?php esc_html_e('This text appears above the submit button to inform users about marketing consent.', 'wolve-loyalty'); ?></p>
                </div>
                <div style="margin-bottom: 15px; margin-top: 20px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="wolve_loyalty_signup_defaults[hide_form_shadow]" value="1"
                               <?php checked(!empty($defaults['hide_form_shadow'])); ?>>
                        <span style="font-weight: 600;"><?php esc_html_e('Hide form shadow', 'wolve-loyalty'); ?></span>
                    </label>
                    <small style="color: #666;"><?php esc_html_e('Remove the box shadow around the signup form container', 'wolve-loyalty'); ?></small>
                </div>
            </div>

            <div style="flex: 1; min-width: 300px;">
                <h3 style="margin-top: 0;"><?php esc_html_e('Generated Shortcode', 'wolve-loyalty'); ?></h3>
                <p style="color: #666; font-size: 12px; margin-bottom: 10px;"><?php esc_html_e('Copy this shortcode based on your current selections:', 'wolve-loyalty'); ?></p>
                <div id="shortcode-preview" style="background: #fff; border: 1px solid #ddd; padding: 15px; font-family: monospace; font-size: 13px; line-height: 1.5; word-break: break-all;">
                    [wolve_loyalty_signup]
                </div>
                <button type="button" id="copy-shortcode" class="button button-secondary" style="margin-top: 10px;">
                    <?php esc_html_e('Copy Shortcode', 'wolve-loyalty'); ?>
                </button>
            </div>
        </div>
        
        <hr style="margin: 30px 0;">
        
        <h3><?php esc_html_e('Signup Form Colors', 'wolve-loyalty'); ?></h3>
        <p style="color: #666; font-size: 12px; margin-bottom: 20px;"><?php esc_html_e('Customize the colors of your signup form elements.', 'wolve-loyalty'); ?></p>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div>
                <label for="wolve_bg_dark" style="display: block; margin-bottom: 5px; font-weight: 600;">
                    <?php esc_html_e('Form Background', 'wolve-loyalty'); ?>
                </label>
                <input type="text" id="wolve_bg_dark" name="wolve_bg_dark" 
                       class="wolve-color-field" data-css-var="--wolve-bg-dark" 
                       value="<?php echo esc_attr(get_option('wolve_bg_dark', '#ffffff')); ?>" />
                <p class="description" style="margin-top: 5px; font-size: 11px;">
                    <?php esc_html_e('Background color of the signup form container', 'wolve-loyalty'); ?>
                </p>
            </div>
            
            <div>
                <label for="wolve_text_main" style="display: block; margin-bottom: 5px; font-weight: 600;">
                    <?php esc_html_e('Form Labels & Title', 'wolve-loyalty'); ?>
                </label>
                <input type="text" id="wolve_text_main" name="wolve_text_main" 
                       class="wolve-color-field" data-css-var="--wolve-text-main" 
                       value="<?php echo esc_attr(get_option('wolve_text_main', '#000000')); ?>" />
                <p class="description" style="margin-top: 5px; font-size: 11px;">
                    <?php esc_html_e('Color for form title and field labels', 'wolve-loyalty'); ?>
                </p>
            </div>
            
            <div>
                <label for="wolve_input_bg" style="display: block; margin-bottom: 5px; font-weight: 600;">
                    <?php esc_html_e('Input Field Background', 'wolve-loyalty'); ?>
                </label>
                <input type="text" id="wolve_input_bg" name="wolve_input_bg" 
                       class="wolve-color-field" data-css-var="--wolve-input-bg" 
                       value="<?php echo esc_attr(get_option('wolve_input_bg', '#ffffff')); ?>" />
                <p class="description" style="margin-top: 5px; font-size: 11px;">
                    <?php esc_html_e('Background color of input fields', 'wolve-loyalty'); ?>
                </p>
            </div>
            
            <div>
                <label for="wolve_accent_mint" style="display: block; margin-bottom: 5px; font-weight: 600;">
                    <?php esc_html_e('Submit Button', 'wolve-loyalty'); ?>
                </label>
                <input type="text" id="wolve_accent_mint" name="wolve_accent_mint" 
                       class="wolve-color-field" data-css-var="--wolve-accent-mint" 
                       value="<?php echo esc_attr(get_option('wolve_accent_mint', '#3de2c0')); ?>" />
                <p class="description" style="margin-top: 5px; font-size: 11px;">
                    <?php esc_html_e('Background color of the submit button', 'wolve-loyalty'); ?>
                </p>
            </div>
            
            <div>
                <label for="wolve_accent_gold" style="display: block; margin-bottom: 5px; font-weight: 600;">
                    <?php esc_html_e('Button Hover', 'wolve-loyalty'); ?>
                </label>
                <input type="text" id="wolve_accent_gold" name="wolve_accent_gold" 
                       class="wolve-color-field" data-css-var="--wolve-accent-gold" 
                       value="<?php echo esc_attr(get_option('wolve_accent_gold', '#d4af37')); ?>" />
                <p class="description" style="margin-top: 5px; font-size: 11px;">
                    <?php esc_html_e('Hover state color for the submit button', 'wolve-loyalty'); ?>
                </p>
            </div>
            
            <div>
                <label for="wolve_consent_text" style="display: block; margin-bottom: 5px; font-weight: 600;">
                    <?php esc_html_e('Marketing Consent Text', 'wolve-loyalty'); ?>
                </label>
                <input type="text" id="wolve_consent_text" name="wolve_consent_text" 
                       class="wolve-color-field" data-css-var="--wolve-consent-text" 
                       value="<?php echo esc_attr(get_option('wolve_consent_text', '#666666')); ?>" />
                <p class="description" style="margin-top: 5px; font-size: 11px;">
                    <?php esc_html_e('Color for the marketing consent notice text', 'wolve-loyalty'); ?>
                </p>
            </div>
        </div>
        
        <p style="color: #666; font-size: 12px; margin-top: 15px;">
            <strong>Note:</strong> These are default settings. Individual forms can override these using shortcode attributes.
        </p>
    </div>
    
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Handle phone number visibility toggle
        $('#show_field_phone_number').on('change', function() {
            var phoneVisible = $(this).is(':checked');
            var $requiredPhoneHidden = $('#required_phone_hidden');
            var $requiredPhoneLabel = $('#required_phone_label');

            if (phoneVisible) {
                $requiredPhoneHidden.prop('disabled', false);
                $requiredPhoneLabel.css('opacity', '0.7');
            } else {
                $requiredPhoneHidden.prop('disabled', true);
                $requiredPhoneLabel.css('opacity', '0.4');
            }

            // Ensure at least email is checked if phone is unchecked
            if (!phoneVisible && !$('#show_field_email').is(':checked')) {
                $('#show_field_email').prop('checked', true);
                $('#show_field_email').trigger('change');
            }

            updateShortcodePreview();
        });

        // Handle email visibility toggle
        $('#show_field_email').on('change', function() {
            var emailVisible = $(this).is(':checked');
            var $requiredEmailHidden = $('#required_email_hidden');
            var $requiredEmailLabel = $('#required_email_label');

            if (emailVisible) {
                $requiredEmailHidden.prop('disabled', false);
                $requiredEmailLabel.css('opacity', '0.7');
            } else {
                $requiredEmailHidden.prop('disabled', true);
                $requiredEmailLabel.css('opacity', '0.4');
            }

            // Ensure at least phone is checked if email is unchecked
            if (!emailVisible && !$('#show_field_phone_number').is(':checked')) {
                $(this).prop('checked', true);
                alert('At least one identifier (Phone or Email) must be visible for member signup.');
                $requiredEmailHidden.prop('disabled', false);
                $requiredEmailLabel.css('opacity', '0.7');
            }

            updateShortcodePreview();
        });

        // Initialize visibility states on page load
        $('#show_field_phone_number').trigger('change');
        $('#show_field_email').trigger('change');

        function updateShortcodePreview() {
            var shortcode = '[wolve_loyalty_signup';
            var hasParams = false;

            // Get visible fields (add country_code if phone is visible)
            var visibleFields = [];
            var phoneVisible = $('#show_field_phone_number').is(':checked');
            if (phoneVisible) {
                visibleFields.push('country_code');
            }
            $('input[name="wolve_loyalty_signup_defaults[show_fields][]"]:checked').each(function() {
                visibleFields.push($(this).val());
            });
            if (visibleFields.length > 0) {
                shortcode += ' show_fields="' + visibleFields.join(',') + '"';
                hasParams = true;
            }

            // Get required fields (phone and email are auto-required when visible)
            var requiredFields = [];
            if (phoneVisible) {
                requiredFields.push('country_code');
                requiredFields.push('phone_number');
            }
            var emailVisible = $('#show_field_email').is(':checked');
            if (emailVisible) {
                requiredFields.push('email');
            }
            $('input[name="wolve_loyalty_signup_defaults[required_fields][]"]:checked:not(:disabled)').each(function() {
                var val = $(this).val();
                if (requiredFields.indexOf(val) === -1) {
                    requiredFields.push(val);
                }
            });
            if (requiredFields.length > 0) {
                shortcode += ' required_fields="' + requiredFields.join(',') + '"';
                hasParams = true;
            }
            
            // Get text settings
            var formTitle = $('#form_title').val();
            if (formTitle && formTitle !== 'Join Our Loyalty Program') {
                shortcode += ' form_title="' + formTitle.replace(/"/g, '&quot;') + '"';
                hasParams = true;
            }
            
            var formDescription = $('#form_description').val();
            if (formDescription) {
                shortcode += ' form_description="' + formDescription.replace(/"/g, '&quot;') + '"';
                hasParams = true;
            }
            
            var buttonText = $('#button_text').val();
            if (buttonText && buttonText !== 'Join Loyalty Program') {
                shortcode += ' button_text="' + buttonText.replace(/"/g, '&quot;') + '"';
                hasParams = true;
            }
            
            var successMessage = $('#success_message').val();
            if (successMessage && successMessage !== 'Thank you for joining our loyalty program!') {
                shortcode += ' success_message="' + successMessage.replace(/"/g, '&quot;') + '"';
                hasParams = true;
            }

            var alreadyMemberMessage = $('#already_member_message').val();
            if (alreadyMemberMessage && alreadyMemberMessage !== 'You are already a member of our loyalty program!') {
                shortcode += ' already_member_message="' + alreadyMemberMessage.replace(/"/g, '&quot;') + '"';
                hasParams = true;
            }

            shortcode += ']';
            
            $('#shortcode-preview').text(shortcode);
        }
        
        // Update on any change
        $('input[name="wolve_loyalty_signup_defaults[show_fields][]"], input[name="wolve_loyalty_signup_defaults[required_fields][]"]').on('change', updateShortcodePreview);
        $('#form_title, #form_description, #button_text, #success_message, #already_member_message').on('input', updateShortcodePreview);
        
        // Copy to clipboard functionality
        $('#copy-shortcode').on('click', function() {
            var shortcode = $('#shortcode-preview').text();
            var tempInput = $('<textarea>');
            $('body').append(tempInput);
            tempInput.val(shortcode).select();
            document.execCommand('copy');
            tempInput.remove();
            
            // Visual feedback
            var originalText = $(this).text();
            $(this).text('Copied!');
            setTimeout(function() {
                $('#copy-shortcode').text(originalText);
            }, 2000);
        });
        
        // Initial update
        updateShortcodePreview();
        
        // Initialize color pickers
        $('.wolve-color-field').wpColorPicker();
    });
    </script>
    <?php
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

        // A new key gets a fresh start: forget that the old one was rejected.
        if ($option_name === 'wolve_loyalty_api_key' && class_exists('Wolve_Loyalty_PlatformAPI')) {
            Wolve_Loyalty_PlatformAPI::clear_auth_state();
        }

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
    $input_bg = get_option('wolve_input_bg', '#ffffff');
    $mint = get_option('wolve_accent_mint','#3de2c0');
    $gold = get_option('wolve_accent_gold','#d4af37');
    $consent_text = get_option('wolve_consent_text', '#666666');

    $signup_defaults = get_option('wolve_loyalty_signup_defaults', []);
    $hide_shadow = !empty($signup_defaults['hide_form_shadow']);

    echo '<style>:root{' .
        '--wolve-bg-dark:'   . esc_attr($bg)   . ';' .
        '--wolve-text-main:' . esc_attr($text) . ';' .
        '--wolve-input-bg:'  . esc_attr($input_bg) . ';' .
        '--wolve-accent-mint:' . esc_attr($mint) . ';' .
        '--wolve-accent-gold:' . esc_attr($gold) . ';' .
        '--wolve-consent-text:' . esc_attr($consent_text) . ';' .
    '}';

    if ($hide_shadow) {
        echo '.wolve-loyalty-signup-form-container,.wolve-vipps-signup-container{box-shadow:none!important;}';
    }

    echo '</style>';
}
add_action('wp_head', 'wolve_loyalty_output_custom_colors');

/**
 * DEPRECATED: Color settings are now integrated directly in the My Page tab
 * This function is kept for backwards compatibility but is no longer used
 */
function wolve_loyalty_render_colors_section() {
    // This function is deprecated and no longer used
    // Color settings are now handled directly in the My Page tab
}

// ------------------------------------------------------------------------
// end colour settings additions
// ------------------------------------------------------------------------

?>