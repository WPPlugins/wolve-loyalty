<?php
if (!defined('ABSPATH')) exit;

class Wolve_Loyalty_Signup_Form {
    
    private $default_fields = [
        'phone_number' => ['label' => 'Phone Number', 'required' => true, 'type' => 'tel', 'placeholder' => '+47 123 45 678'],
        'email' => ['label' => 'Email Address', 'required' => false, 'type' => 'email', 'placeholder' => 'your@email.com'],
        'first_name' => ['label' => 'First Name', 'required' => false, 'type' => 'text', 'placeholder' => ''],
        'last_name' => ['label' => 'Last Name', 'required' => false, 'type' => 'text', 'placeholder' => ''],
        'address' => ['label' => 'Street Address', 'required' => false, 'type' => 'text', 'placeholder' => ''],
        'postal_code' => ['label' => 'Postal Code', 'required' => false, 'type' => 'text', 'placeholder' => '0123'],
        'country' => ['label' => 'Country', 'required' => false, 'type' => 'select', 'placeholder' => 'Select Country']
    ];

    public function __construct() {
        add_shortcode('wolve_loyalty_signup', [$this, 'render_signup_shortcode']);
        add_action('wp_ajax_wolve_signup_member', [$this, 'handle_ajax_signup']);
        add_action('wp_ajax_nopriv_wolve_signup_member', [$this, 'handle_ajax_signup']);
    }

    public function render_signup_shortcode($atts) {
        // Get default settings from admin
        $admin_defaults = get_option('wolve_loyalty_signup_defaults', [
            'show_fields' => 'phone_number,email,first_name,last_name',
            'required_fields' => 'phone_number',
            'button_text' => __('Join Loyalty Program', 'wolve-loyalty'),
            'success_message' => __('Thank you for joining our loyalty program!', 'wolve-loyalty'),
            'form_title' => __('Join Our Loyalty Program', 'wolve-loyalty'),
            'form_description' => '',
            'marketing_consent_notice' => __('By joining this program you accept our marketing conditions, and will receive offers on email and SMS', 'wolve-loyalty')
        ]);

        // Parse shortcode attributes with admin defaults as fallback
        $atts = shortcode_atts([
            'show_fields' => $admin_defaults['show_fields'],
            'required_fields' => $admin_defaults['required_fields'],
            'button_text' => $admin_defaults['button_text'],
            'success_message' => $admin_defaults['success_message'],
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
            $prefill_data = [
                'email' => $current_user->user_email,
                'first_name' => get_user_meta($current_user->ID, 'first_name', true) ?: $current_user->first_name,
                'last_name' => get_user_meta($current_user->ID, 'last_name', true) ?: $current_user->last_name,
                'phone_number' => get_user_meta($current_user->ID, 'billing_phone', true),
                'address' => get_user_meta($current_user->ID, 'billing_address_1', true),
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
                
                <input type="hidden" name="visible_fields" value="<?php echo esc_attr(implode(',', $visible_fields)); ?>">
                <input type="hidden" name="redirect_url" value="<?php echo esc_attr($atts['redirect_url']); ?>">
                <input type="hidden" name="success_message" value="<?php echo esc_attr($atts['success_message']); ?>">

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

    public function handle_ajax_signup() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wolve_signup_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'wolve-loyalty')]);
            return;
        }

        // Get visible fields from form submission
        $visible_fields = isset($_POST['visible_fields']) ? explode(',', sanitize_text_field($_POST['visible_fields'])) : [];
        
        // Prepare member data
        $member_data = [];
        
        // Process each visible field
        foreach ($visible_fields as $field) {
            $field = trim($field);
            if (!empty($_POST[$field])) {
                $value = sanitize_text_field(wp_unslash($_POST[$field]));
                
                // Map form fields to API fields
                switch ($field) {
                    case 'phone_number':
                        // Ensure phone number has + prefix
                        if (!empty($value)) {
                            if (strpos($value, '+') !== 0) {
                                $value = '+' . $value;
                            }
                            $member_data['phone_number'] = $value;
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
                    case 'postal_code':
                        $member_data['postal_code'] = $value;
                        break;
                    case 'country':
                        $member_data['country'] = $value;
                        break;
                }
            }
        }

        // Validate required phone number
        if (empty($member_data['phone_number'])) {
            wp_send_json_error(['message' => __('Phone number is required.', 'wolve-loyalty')]);
            return;
        }
        
        // Set marketing consent to true (user agreed by submitting the form)
        $member_data['accepts_sms'] = true;
        $member_data['accepts_email'] = true;

        // Generate external ID if user is logged in
        $current_user_id = get_current_user_id();
        if ($current_user_id) {
            $member_data['external_id'] = 'wp_user_' . $current_user_id;
            
            // Update user meta with phone number
            update_user_meta($current_user_id, 'billing_phone', $member_data['phone_number']);
        }

        // Call API to create member
        $api = new Wolve_Loyalty_PlatformAPI();
        $result = $api->create_member($member_data);

        if ($result !== false) {
            // Check if member already exists
            if (isset($result['alreadyExists']) && $result['alreadyExists'] === true) {
                // Member already exists
                $response = [
                    'success' => true,
                    'message' => __('You are already a member of our loyalty program!', 'wolve-loyalty'),
                    'redirect_url' => isset($_POST['redirect_url']) ? esc_url_raw($_POST['redirect_url']) : ''
                ];
                
                // Log existing member
                error_log('Wolve Loyalty: Member already exists - ' . $member_data['phone_number']);
            } else {
                // New member created successfully
                $response = [
                    'success' => true,
                    'message' => isset($_POST['success_message']) ? sanitize_text_field($_POST['success_message']) : __('Successfully joined the loyalty program!', 'wolve-loyalty'),
                    'redirect_url' => isset($_POST['redirect_url']) ? esc_url_raw($_POST['redirect_url']) : ''
                ];
                
                // Log success
                error_log('Wolve Loyalty: Member created successfully - ' . $member_data['phone_number']);
            }
            
            wp_send_json_success($response);
        } else {
            // Error
            error_log('Wolve Loyalty: Failed to create member - ' . print_r($member_data, true));
            wp_send_json_error(['message' => __('Failed to join loyalty program. Please try again or contact support.', 'wolve-loyalty')]);
        }
    }
}

// Initialize
new Wolve_Loyalty_Signup_Form();