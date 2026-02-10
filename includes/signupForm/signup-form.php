<?php
if (!defined('ABSPATH')) exit;

class Wolve_Loyalty_Signup_Form {
    
    private $default_fields = [
        'country_code' => ['label' => 'Country Code', 'required' => false, 'type' => 'country_code_select', 'placeholder' => 'Select'],
        'phone_number' => ['label' => 'Phone Number', 'required' => false, 'type' => 'tel', 'placeholder' => '123 45 678'],
        'email' => ['label' => 'Email Address', 'required' => false, 'type' => 'email', 'placeholder' => 'your@email.com'],
        'first_name' => ['label' => 'First Name', 'required' => false, 'type' => 'text', 'placeholder' => ''],
        'last_name' => ['label' => 'Last Name', 'required' => false, 'type' => 'text', 'placeholder' => ''],
        'address' => ['label' => 'Street Address', 'required' => false, 'type' => 'text', 'placeholder' => ''],
        'city' => ['label' => 'City', 'required' => false, 'type' => 'text', 'placeholder' => 'Oslo, Bergen, Trondheim...'],
        'postal_code' => ['label' => 'Postal Code', 'required' => false, 'type' => 'text', 'placeholder' => '0123'],
        'country' => ['label' => 'Country', 'required' => false, 'type' => 'select', 'placeholder' => 'Select Country']
    ];

    public function __construct() {
        add_shortcode('wolve_loyalty_signup', [$this, 'render_signup_shortcode']);
        add_action('wp_ajax_wolve_signup_member', [$this, 'handle_ajax_signup']);
        add_action('wp_ajax_nopriv_wolve_signup_member', [$this, 'handle_ajax_signup']);
        add_action('wp_ajax_wolve_set_member_password', [$this, 'handle_set_password']);
        add_action('wp_ajax_nopriv_wolve_set_member_password', [$this, 'handle_set_password']);
        add_action('init', [$this, 'handle_login_token']);
    }

    /**
     * Enqueue CSS and JS assets for the signup form
     */
    private function enqueue_assets() {
        $base = plugin_dir_url(__FILE__);

        // Enqueue CSS
        wp_enqueue_style(
            'wolve-signup-form-styles',
            $base . 'signup-form.css',
            [],
            '1.0.0'
        );

        // Enqueue JavaScript
        wp_enqueue_script(
            'wolve-signup-form-script',
            $base . 'signup-form.js',
            ['jquery'],
            '1.0.0',
            true
        );

        // Localize script for AJAX
        wp_localize_script('wolve-signup-form-script', 'wolve_signup_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wolve_signup_nonce')
        ]);
    }

    public function render_signup_shortcode($atts) {
        // Check if user is already a Wolve loyalty member
        if (is_user_logged_in()) {
            $current_user = wp_get_current_user();
            $is_loyalty_member = get_user_meta($current_user->ID, 'wolve_loyalty_member', true);

            // Only hide form if they're actually a loyalty member
            if ($is_loyalty_member) {
                ob_start();
                ?>
                <div class="wolve-loyalty-signup-form-container">
                    <div class="wolve-already-member-notice" style="padding: 20px; background: #f0f9f0; border: 1px solid #4CAF50; border-radius: 8px; text-align: center;">
                        <p style="margin: 0; color: #2e7d32; font-size: 16px;">
                            ✓ <?php echo sprintf(__('%s!', 'wolve-loyalty'), esc_html($current_user->display_name ?: $current_user->user_login)); ?>
                        </p>
                    </div>
                </div>
                <?php
                return ob_get_clean();
            }
        }

        // Enqueue scripts and styles when shortcode is actually rendered
        $this->enqueue_assets();

        // Get default settings from admin
        $admin_defaults = get_option('wolve_loyalty_signup_defaults', [
            'show_fields' => 'country_code,phone_number,email,first_name,last_name',
            'required_fields' => 'country_code,phone_number',
            'button_text' => __('Bli medlem', 'wolve-loyalty'),
            'success_message' => __('Takk for at du ble medlem i vår kundeklubb!', 'wolve-loyalty'),
            'form_title' => __('Bli med i vår kundeklubb', 'wolve-loyalty'),
            'form_description' => '',
            'marketing_consent_notice' => __('Ved å bli medlem aksepterer du våre markedsføringsbetingelser, og vil motta tilbud på e-post og SMS', 'wolve-loyalty')
        ]);

        // Parse shortcode attributes with admin defaults as fallback
        $atts = shortcode_atts([
            'show_fields' => $admin_defaults['show_fields'],
            'required_fields' => $admin_defaults['required_fields'],
            'button_text' => $admin_defaults['button_text'],
            'success_message' => $admin_defaults['success_message'],
            'already_member_message' => isset($admin_defaults['already_member_message']) ? $admin_defaults['already_member_message'] : __('You are already a member of our loyalty program!', 'wolve-loyalty'),
            'redirect_url' => '',
            'form_title' => $admin_defaults['form_title'],
            'form_description' => $admin_defaults['form_description'],
            'marketing_consent_notice' => $admin_defaults['marketing_consent_notice']
        ], $atts);

        // Parse field lists
        $visible_fields = array_map('trim', explode(',', $atts['show_fields']));
        $required_fields = array_map('trim', explode(',', $atts['required_fields']));

        // Pre-fill data if user is logged in
        $current_user = wp_get_current_user();
        $prefill_data = [];
        if ($current_user->ID) {
            $stored_phone = get_user_meta($current_user->ID, 'wolve_loyalty_phone', true);
            $country_code = '+1'; // Default
            $local_number = $stored_phone;

            // Extract country code from stored phone if it starts with +
            if (!empty($stored_phone) && strpos($stored_phone, '+') === 0) {
                require_once plugin_dir_path(__FILE__) . 'countries-list.php';
                $calling_codes = array_keys(wolve_get_country_calling_codes());
                // Sort by length descending to match longer codes first
                usort($calling_codes, function($a, $b) {
                    return strlen($b) - strlen($a);
                });
                foreach ($calling_codes as $code) {
                    if (strpos($stored_phone, $code) === 0) {
                        $country_code = $code;
                        $local_number = trim(substr($stored_phone, strlen($code)));
                        break;
                    }
                }
            }

            $prefill_data = [
                'email' => $current_user->user_email,
                'first_name' => get_user_meta($current_user->ID, 'first_name', true) ?: $current_user->first_name,
                'last_name' => get_user_meta($current_user->ID, 'last_name', true) ?: $current_user->last_name,
                'country_code' => $country_code,
                'phone_number' => $local_number,
                'address' => get_user_meta($current_user->ID, 'billing_address_1', true),
                'city' => get_user_meta($current_user->ID, 'billing_city', true),
                'postal_code' => get_user_meta($current_user->ID, 'billing_postcode', true),
                'country' => get_user_meta($current_user->ID, 'billing_country', true)
            ];
        }

        ob_start();
        ?>
        <div class="wolve-loyalty-signup-form-container">
            <?php if (!empty($atts['form_title'])): ?>
                <h2 class="wolve-signup-title"><?php echo esc_html($atts['form_title']); ?></h2>
            <?php endif; ?>
            
            <?php if (!empty($atts['form_description'])): ?>
                <p class="wolve-signup-description"><?php echo esc_html($atts['form_description']); ?></p>
            <?php endif; ?>

            <div id="wolve-signup-messages" class="wolve-messages"></div>

            <form id="wolve-loyalty-signup-form" class="wolve-signup-form">
                <?php wp_nonce_field('wolve_signup_nonce', 'wolve_signup_nonce_field'); ?>

                <input type="hidden" name="form_source" value="standard_form">
                <input type="hidden" name="visible_fields" value="<?php echo esc_attr(implode(',', $visible_fields)); ?>">
                <input type="hidden" name="redirect_url" value="<?php echo esc_attr($atts['redirect_url']); ?>">
                <input type="hidden" name="success_message" value="<?php echo esc_attr($atts['success_message']); ?>">
                <input type="hidden" name="already_member_message" value="<?php echo esc_attr($atts['already_member_message']); ?>">

                <?php foreach ($visible_fields as $field_name): ?>
                    <?php 
                    $field_config = $this->get_field_config($field_name, $visible_fields, $required_fields);
                    if (!$field_config) continue;
                    
                    $field_value = isset($prefill_data[$field_name]) ? $prefill_data[$field_name] : '';
                    $is_required = in_array($field_name, $required_fields) || $field_config['required'];
                    ?>

                    <div class="wolve-form-field wolve-field-<?php echo esc_attr($field_name); ?>">
                        <?php if ($field_config['type'] === 'checkbox'): ?>
                            <label class="wolve-checkbox-label">
                                <input type="checkbox"
                                       name="<?php echo esc_attr($field_name); ?>"
                                       id="<?php echo esc_attr($field_name); ?>"
                                       value="1"
                                       <?php checked($field_value, '1'); ?>>
                                <span><?php echo esc_html($field_config['label']); ?></span>
                            </label>
                        <?php elseif ($field_config['type'] === 'country_code_select'): ?>
                            <label for="<?php echo esc_attr($field_name); ?>">
                                <?php echo esc_html($field_config['label']); ?>
                                <?php if ($is_required): ?><span class="required">*</span><?php endif; ?>
                            </label>
                            <select name="<?php echo esc_attr($field_name); ?>"
                                    id="<?php echo esc_attr($field_name); ?>"
                                    <?php if ($is_required): ?>required<?php endif; ?>>
                                <?php echo $this->get_country_code_options($field_value ?: '+1'); ?>
                            </select>
                        <?php elseif ($field_config['type'] === 'select'): ?>
                            <label for="<?php echo esc_attr($field_name); ?>">
                                <?php echo esc_html($field_config['label']); ?>
                                <?php if ($is_required): ?><span class="required">*</span><?php endif; ?>
                            </label>
                            <select name="<?php echo esc_attr($field_name); ?>" 
                                    id="<?php echo esc_attr($field_name); ?>"
                                    <?php if ($is_required): ?>required<?php endif; ?>>
                                <option value=""><?php echo esc_html($field_config['placeholder']); ?></option>
                                <?php echo $this->get_country_options($field_value); ?>
                            </select>
                        <?php else: ?>
                            <label for="<?php echo esc_attr($field_name); ?>">
                                <?php echo esc_html($field_config['label']); ?>
                                <?php if ($is_required): ?><span class="required">*</span><?php endif; ?>
                            </label>
                            <input type="<?php echo esc_attr($field_config['type']); ?>" 
                                   name="<?php echo esc_attr($field_name); ?>" 
                                   id="<?php echo esc_attr($field_name); ?>"
                                   placeholder="<?php echo esc_attr($field_config['placeholder']); ?>"
                                   value="<?php echo esc_attr($field_value); ?>"
                                   <?php if ($is_required): ?>required<?php endif; ?>>
                        <?php endif; ?>
                        <span class="wolve-field-error" id="error-<?php echo esc_attr($field_name); ?>"></span>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($atts['marketing_consent_notice'])): ?>
                    <div class="wolve-marketing-consent">
                        <?php echo esc_html($atts['marketing_consent_notice']); ?>
                    </div>
                <?php endif; ?>

                <div class="wolve-form-submit">
                    <button type="submit" class="wolve-signup-button">
                        <span class="button-text"><?php echo esc_html($atts['button_text']); ?></span>
                        <span class="button-loader" style="display: none;">
                            <svg class="wolve-spinner" viewBox="0 0 50 50">
                                <circle class="path" cx="25" cy="25" r="20" fill="none" stroke-width="5"></circle>
                            </svg>
                        </span>
                    </button>
                </div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    private function get_field_config($field_name, $visible_fields, $required_fields) {
        if (!isset($this->default_fields[$field_name]) || !in_array($field_name, $visible_fields)) {
            return null;
        }
        
        $config = $this->default_fields[$field_name];
        
        // Override required status if specified
        if (in_array($field_name, $required_fields)) {
            $config['required'] = true;
        }
        
        return $config;
    }

    private function get_country_options($selected = '') {
        // Load countries from separate file
        require_once plugin_dir_path(__FILE__) . 'countries-list.php';
        $countries = wolve_get_countries_list();

        $options = '';
        foreach ($countries as $code => $name) {
            $options .= sprintf(
                '<option value="%s" %s>%s</option>',
                esc_attr($code),
                selected($selected, $code, false),
                esc_html($name)
            );
        }
        return $options;
    }

    private function get_country_code_options($selected = '+1') {
        // Load country calling codes from separate file
        require_once plugin_dir_path(__FILE__) . 'countries-list.php';
        $calling_codes = wolve_get_country_calling_codes();

        $options = '';
        foreach ($calling_codes as $code => $data) {
            $display = $data[0] . ' ' . $data[1];
            $options .= sprintf(
                '<option value="%s" %s>%s</option>',
                esc_attr($code),
                selected($selected, $code, false),
                esc_html($display)
            );
        }
        return $options;
    }

    public function handle_ajax_signup() {
        // Prevent duplicate processing - check if response already sent
        if (defined('WOLVE_SIGNUP_PROCESSED')) {
            return;
        }

        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wolve_signup_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'wolve-loyalty')]);
            return;
        }

        // Mark as processed to prevent duplicate handlers
        define('WOLVE_SIGNUP_PROCESSED', true);

        // Get visible fields from form submission
        $visible_fields = isset($_POST['visible_fields']) ? explode(',', sanitize_text_field($_POST['visible_fields'])) : [];

        // Prepare member data
        $member_data = [];

        // Get country code first (needed for phone number combination)
        $country_code = isset($_POST['country_code']) ? sanitize_text_field(wp_unslash($_POST['country_code'])) : '+1';
        if (strpos($country_code, '+') !== 0) {
            $country_code = '+' . $country_code;
        }

        // Process each visible field
        foreach ($visible_fields as $field) {
            $field = trim($field);
            if (!empty($_POST[$field])) {
                $value = sanitize_text_field(wp_unslash($_POST[$field]));

                // Map form fields to API fields
                switch ($field) {
                    case 'country_code':
                        // Already handled above
                        break;
                    case 'phone_number':
                        // Combine country code with local number
                        if (!empty($value)) {
                            // Remove all non-numeric characters
                            $value = preg_replace('/[^0-9]/', '', $value);
                            // Remove leading zeros
                            $value = ltrim($value, '0');
                            $member_data['phone_number'] = $country_code . $value;
                        }
                        break;
                    case 'email':
                        $member_data['email'] = sanitize_email($value);
                        break;
                    case 'first_name':
                        $member_data['first_name'] = $value;
                        break;
                    case 'last_name':
                        $member_data['last_name'] = $value;
                        break;
                    case 'address':
                        $member_data['address'] = $value;
                        break;
                    case 'city':
                        $member_data['city'] = $value;
                        break;
                    case 'postal_code':
                        $member_data['postal_code'] = $value;
                        break;
                    case 'country':
                        $member_data['country'] = $value;
                        break;
                }
            }
        }

        // Validate that at least phone or email is provided
        if (empty($member_data['phone_number']) && empty($member_data['email'])) {
            wp_send_json_error(['message' => __('Either phone number or email is required.', 'wolve-loyalty')]);
            return;
        }

        // Set marketing consent to true (user agreed by submitting the form)
        $member_data['accepts_sms'] = true;
        $member_data['accepts_email'] = true;

        // Check if user is already logged in
        $current_user_id = get_current_user_id();
        $user_id = null;
        $user_created = false;
        $login_token = null;

        if ($current_user_id) {
            // User is already logged in, just update their data
            $user_id = $current_user_id;
            $member_data['external_id'] = strval($user_id); // Just the ID as string, no prefix

            // Update user meta with form data
            if (!empty($member_data['phone_number'])) {
                update_user_meta($user_id, 'wolve_loyalty_phone', $member_data['phone_number']);
            }
            if (!empty($member_data['email'])) {
                update_user_meta($user_id, 'billing_email', $member_data['email']);
            }
            if (!empty($member_data['first_name'])) {
                update_user_meta($user_id, 'billing_first_name', $member_data['first_name']);
                update_user_meta($user_id, 'first_name', $member_data['first_name']);
            }
            if (!empty($member_data['last_name'])) {
                update_user_meta($user_id, 'billing_last_name', $member_data['last_name']);
                update_user_meta($user_id, 'last_name', $member_data['last_name']);
            }
        } else {
            // User is not logged in, create WordPress user

            // Check if user already exists with this phone (if phone provided)
            if (!empty($member_data['phone_number'])) {
                $existing_users = get_users([
                    'meta_key' => 'wolve_loyalty_phone',
                    'meta_value' => $member_data['phone_number'],
                    'number' => 1
                ]);

                if (!empty($existing_users)) {
                    // User exists with this phone
                    $user_id = $existing_users[0]->ID;
                    $user_created = false;
                    error_log('Wolve Loyalty: Existing user found with phone ' . $member_data['phone_number'] . ', ID: ' . $user_id);
                }
            }

            // If no user found by phone, check by email
            if (!$user_id && !empty($member_data['email'])) {
                $existing_user = get_user_by('email', $member_data['email']);
                if ($existing_user) {
                    $user_id = $existing_user->ID;
                    $user_created = false;
                    // Update their phone number if provided
                    if (!empty($member_data['phone_number'])) {
                        update_user_meta($user_id, 'wolve_loyalty_phone', $member_data['phone_number']);
                    }
                    error_log('Wolve Loyalty: Existing user found with email ' . $member_data['email'] . ', ID: ' . $user_id);
                }
            }

            // If no existing user found, create new one
            if (!$user_id) {
                // Generate username - prefer email, fallback to phone
                if (!empty($member_data['email'])) {
                    $username = sanitize_user($member_data['email']);
                    $user_email = $member_data['email'];
                } else if (!empty($member_data['phone_number'])) {
                    // Use phone number for username if no email
                    $username = 'user_' . preg_replace('/[^0-9]/', '', $member_data['phone_number']);
                    $user_email = $username . '@pending.loyalty';
                } else {
                    // Should not reach here due to earlier validation
                    wp_send_json_error(['message' => __('Either phone number or email is required.', 'wolve-loyalty')]);
                    return;
                }

                // Ensure username is unique
                if (username_exists($username)) {
                    $username = $username . '_' . time();
                }

                // Create WordPress user
                $random_password = wp_generate_password(12, false);

                // Set flag to prevent automatic member creation via hooks
                add_filter('wolve_skip_auto_member_creation', '__return_true');

                $user_id = wp_create_user($username, $random_password, $user_email);

                if (!is_wp_error($user_id)) {
                    $user_created = true;

                    // Update user information
                    $user_update = [
                        'ID' => $user_id
                    ];

                    if (!empty($member_data['first_name'])) {
                        $user_update['first_name'] = $member_data['first_name'];
                        $user_update['nickname'] = $member_data['first_name'];
                    }
                    if (!empty($member_data['last_name'])) {
                        $user_update['last_name'] = $member_data['last_name'];
                    }
                    if (!empty($member_data['first_name']) || !empty($member_data['last_name'])) {
                        $user_update['display_name'] = trim($member_data['first_name'] . ' ' . $member_data['last_name']);
                    }

                    wp_update_user($user_update);

                    // Store all user meta
                    if (!empty($member_data['phone_number'])) {
                        update_user_meta($user_id, 'wolve_loyalty_phone', $member_data['phone_number']);
                    }
                    if (!empty($member_data['email'])) {
                        update_user_meta($user_id, 'billing_email', $member_data['email']);
                    }
                    if (!empty($member_data['first_name'])) {
                        update_user_meta($user_id, 'billing_first_name', $member_data['first_name']);
                    }
                    if (!empty($member_data['last_name'])) {
                        update_user_meta($user_id, 'billing_last_name', $member_data['last_name']);
                    }
                    if (!empty($member_data['address'])) {
                        update_user_meta($user_id, 'billing_address_1', $member_data['address']);
                    }
                    if (!empty($member_data['city'])) {
                        update_user_meta($user_id, 'billing_city', $member_data['city']);
                    }
                    if (!empty($member_data['postal_code'])) {
                        update_user_meta($user_id, 'billing_postcode', $member_data['postal_code']);
                    }
                    if (!empty($member_data['country'])) {
                        update_user_meta($user_id, 'billing_country', $member_data['country']);
                    }

                    $identifier = !empty($member_data['phone_number']) ? $member_data['phone_number'] : $member_data['email'];
                    error_log('Wolve Loyalty: Created WordPress user with ID ' . $user_id . ' for ' . $identifier);
                } else {
                    error_log('Wolve Loyalty: Failed to create WordPress user - ' . $user_id->get_error_message());
                    wp_send_json_error(['message' => __('Failed to create user account. Please try again.', 'wolve-loyalty')]);
                    return;
                }
            }

            // Set external_id for API
            $member_data['external_id'] = strval($user_id); // Just the ID as string, no prefix

            // Generate password token for password step
            if ($user_id && !is_wp_error($user_id)) {
                // Create a secure password token (5 minute expiry for password step)
                $password_token = wp_generate_password(32, false);
                set_transient('wolve_password_' . $password_token, $user_id, 300);
                error_log('Wolve Loyalty: Created password token for user ' . $user_id);
            }
        }

        // Call API to create member
        $api = new Wolve_Loyalty_PlatformAPI();
        $result = $api->create_member($member_data);

        // Remove the flag after we're done
        remove_filter('wolve_skip_auto_member_creation', '__return_true');

        if ($result !== false) {
            // Mark user as a loyalty member
            if ($user_id) {
                update_user_meta($user_id, 'wolve_loyalty_member', true);
            }

            // Check if member already exists
            $is_existing = isset($result['alreadyExists']) && $result['alreadyExists'] === true;

            if ($is_existing) {
                // Member already exists - don't auto-login
                $already_member_message = isset($_POST['already_member_message'])
                    ? sanitize_text_field($_POST['already_member_message'])
                    : __('You are already a member of our loyalty program!', 'wolve-loyalty');

                $response = [
                    'success' => true,
                    'message' => $already_member_message,
                    'redirect_url' => isset($_POST['redirect_url']) ? esc_url_raw($_POST['redirect_url']) : '',
                    'status' => 'existing_member'
                    // No login_token for existing members - they shouldn't be auto-logged in
                ];

                // Log existing member
                error_log('Wolve Loyalty: Member already exists - ' . $member_data['phone_number']);
            } else {
                // New member created successfully - needs password step
                $response = [
                    'success' => true,
                    'message' => isset($_POST['success_message']) ? sanitize_text_field($_POST['success_message']) : __('Successfully joined the loyalty program!', 'wolve-loyalty'),
                    'redirect_url' => isset($_POST['redirect_url']) ? esc_url_raw($_POST['redirect_url']) : '',
                    'needs_password' => $user_created, // Only new users need to set password
                    'password_token' => $user_created ? $password_token : null,
                    'status' => 'new_member',
                    'first_name' => isset($member_data['first_name']) ? $member_data['first_name'] : ''
                ];

                // Log success
                error_log('Wolve Loyalty: Member created successfully - ' . $member_data['phone_number']);
            }

            wp_send_json_success($response);
        } else {
            // Error - but if we created a user, we should clean up
            if ($user_created && $user_id) {
                wp_delete_user($user_id);
                error_log('Wolve Loyalty: Deleted user ' . $user_id . ' due to API failure');
            }

            error_log('Wolve Loyalty: Failed to create member - ' . print_r($member_data, true));
            wp_send_json_error(['message' => __('Failed to join loyalty program. Please try again or contact support.', 'wolve-loyalty')]);
        }
    }

    /**
     * Handle password setting after signup
     */
    public function handle_set_password() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wolve_signup_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'wolve-loyalty')]);
            return;
        }

        $token = isset($_POST['password_token']) ? sanitize_text_field($_POST['password_token']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : ''; // Don't sanitize passwords

        if (empty($token) || empty($password)) {
            wp_send_json_error(['message' => __('Missing required fields.', 'wolve-loyalty')]);
            return;
        }

        // Get user_id from transient
        $user_id = get_transient('wolve_password_' . $token);

        if (!$user_id) {
            wp_send_json_error(['message' => __('Session expired. Please try signing up again.', 'wolve-loyalty')]);
            return;
        }

        // Validate password (min 8 chars)
        if (strlen($password) < 8) {
            wp_send_json_error(['message' => __('Password must be at least 8 characters.', 'wolve-loyalty')]);
            return;
        }

        // Set the password
        wp_set_password($password, $user_id);

        // Delete the password transient
        delete_transient('wolve_password_' . $token);

        // Create login token for auto-login
        $login_token = wp_generate_password(32, false);
        set_transient('wolve_login_' . $login_token, $user_id, 60);

        error_log('Wolve Loyalty: Password set for user ' . $user_id);

        wp_send_json_success([
            'message' => __('Password set successfully!', 'wolve-loyalty'),
            'login_token' => $login_token
        ]);
    }

    /**
     * Handle auto-login via token
     */
    public function handle_login_token() {
        if (isset($_GET['wolve_login']) && !empty($_GET['wolve_login'])) {
            $token = sanitize_text_field($_GET['wolve_login']);

            // Get user ID from transient
            $user_id = get_transient('wolve_login_' . $token);

            if ($user_id) {
                // Valid token found, log the user in
                wp_set_current_user($user_id);
                wp_set_auth_cookie($user_id, true, is_ssl());

                // Delete the transient so token can't be reused
                delete_transient('wolve_login_' . $token);

                // Get user for login action
                $user = get_user_by('id', $user_id);
                if ($user) {
                    do_action('wp_login', $user->user_login, $user);
                }

                error_log('Wolve Loyalty: Auto-login successful for user ' . $user_id);

                // Redirect to remove token from URL
                wp_redirect(remove_query_arg('wolve_login'));
                exit;
            }
        }
    }
}

// Initialize
new Wolve_Loyalty_Signup_Form();