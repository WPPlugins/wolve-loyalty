<?php
if (!defined('ABSPATH')) exit;

class Wolve_Vipps_Signup_Form {
    
    private $default_fields;

    public function __construct() {
        $this->init_default_fields();
        add_shortcode('wolve_vipps_signup', [$this, 'render_vipps_shortcode']);
        add_action('wp_ajax_wolve_vipps_signup', [$this, 'handle_vipps_signup']);
        add_action('wp_ajax_nopriv_wolve_vipps_signup', [$this, 'handle_vipps_signup']);
        add_action('wp_ajax_wolve_vipps_check_status', [$this, 'check_vipps_status']);
        add_action('wp_ajax_nopriv_wolve_vipps_check_status', [$this, 'check_vipps_status']);
        add_action('wp_enqueue_scripts', [$this, 'localize_script']);
    }
    
    private function init_default_fields() {
        $this->default_fields = [
            'phone_number' => [
                'label' => __('Telefonnummer', 'wolve-loyalty'), 
                'required' => true, 
                'type' => 'tel', 
                'placeholder' => '+47 123 45 678'
            ],
            'email' => [
                'label' => __('E-postadresse', 'wolve-loyalty'), 
                'required' => false, 
                'type' => 'email', 
                'placeholder' => 'din@epost.no'
            ],
            'first_name' => [
                'label' => __('Fornavn', 'wolve-loyalty'), 
                'required' => false, 
                'type' => 'text', 
                'placeholder' => ''
            ],
            'last_name' => [
                'label' => __('Etternavn', 'wolve-loyalty'), 
                'required' => false, 
                'type' => 'text', 
                'placeholder' => ''
            ],
            'address' => [
                'label' => __('Gateadresse', 'wolve-loyalty'), 
                'required' => false, 
                'type' => 'text', 
                'placeholder' => ''
            ],
            'postal_code' => [
                'label' => __('Postnummer', 'wolve-loyalty'), 
                'required' => false, 
                'type' => 'text', 
                'placeholder' => '0123'
            ],
            'country' => [
                'label' => __('Land', 'wolve-loyalty'), 
                'required' => false, 
                'type' => 'select', 
                'placeholder' => __('Velg land', 'wolve-loyalty')
            ]
        ];
    }
    

    public function render_vipps_shortcode($atts) {
        // Get default settings from admin
        $admin_defaults = get_option('wolve_loyalty_signup_defaults', [
            'show_fields' => 'phone_number,email,first_name,last_name',
            'required_fields' => 'phone_number',
            'button_text' => __('Bli medlem', 'wolve-loyalty'),
            'success_message' => __('Takk for at du ble medlem i vår kundeklubb!', 'wolve-loyalty'),
            'form_title' => __('Bli med i vår kundeklubb', 'wolve-loyalty'),
            'form_description' => '',
            'marketing_consent_notice' => __('Ved å bli medlem aksepterer du våre markedsføringsbetingelser, og vil motta tilbud på e-post og SMS', 'wolve-loyalty')
        ]);

        // Parse shortcode attributes
        $atts = shortcode_atts([
            'show_fields' => $admin_defaults['show_fields'],
            'required_fields' => $admin_defaults['required_fields'],
            'button_text' => $admin_defaults['button_text'],
            'vipps_button_text' => __('Bli medlem med Vipps', 'wolve-loyalty'),
            'success_message' => $admin_defaults['success_message'],
            'already_member_message' => isset($admin_defaults['already_member_message']) ? $admin_defaults['already_member_message'] : __('Du er allerede medlem av vår kundeklubb!', 'wolve-loyalty'),
            'redirect_url' => '',
            'form_title' => $admin_defaults['form_title'],
            'form_description' => $admin_defaults['form_description'],
            'marketing_consent_notice' => $admin_defaults['marketing_consent_notice']
        ], $atts);

        // Parse field lists for the full form
        $visible_fields = array_map('trim', explode(',', $atts['show_fields']));
        $required_fields = array_map('trim', explode(',', $atts['required_fields']));

        // Pre-fill data if user is logged in
        $current_user = wp_get_current_user();
        $prefill_data = [];
        $is_member = false;  // Track if logged-in user is already a member in Wolve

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

            // Check if user exists as member in Wolve API
            if (!empty($prefill_data['phone_number'])) {
                $api = new Wolve_Loyalty_PlatformAPI();
                $member_check = $api->get_member($prefill_data['phone_number']);

                // If member_check returns array (200 response), member exists
                // If member_check returns null (404 response), member doesn't exist
                // If member_check returns false (error), treat as non-member for safety
                if (is_array($member_check)) {
                    $is_member = true;
                    error_log('Vipps Form: Logged-in user IS a member in Wolve API');
                } else {
                    error_log('Vipps Form: Logged-in user is NOT a member in Wolve API');
                }
            }
        }

        ob_start();
        ?>
<div class="wolve-vipps-signup-container">
    <?php if (!empty($atts['form_title']) && (!is_user_logged_in() || !$is_member)): ?>
    <h2 class="wolve-signup-title"><?php echo esc_html($atts['form_title']); ?></h2>
    <?php endif; ?>

    <?php if (!empty($atts['form_description'])): ?>
    <p class="wolve-signup-description"><?php echo esc_html($atts['form_description']); ?></p>
    <?php endif; ?>

    <?php if (!is_user_logged_in() || !$is_member): ?>
    <!-- Tab Navigation -->
    <div class="wolve-vipps-tabs">
        <button type="button" class="wolve-tab-button active" data-tab="vipps">
            <?php esc_html_e('Bli medlem med Vipps', 'wolve-loyalty'); ?>
        </button>
        <button type="button" class="wolve-tab-button" data-tab="without-vipps">
            <?php esc_html_e('Bli medlem uten Vipps', 'wolve-loyalty'); ?>
        </button>
    </div>
    <?php endif; ?>

    <div id="wolve-signup-messages" class="wolve-messages"></div>

    <!-- Vipps Tab Content -->
    <div class="wolve-tab-content" id="vipps-tab">
        <?php if (is_user_logged_in() && $is_member): ?>
        <?php
                    // Get logged-in user's first name from various sources
                    $logged_in_user = wp_get_current_user();

                    // Try to get first name from user meta
                    $first_name = get_user_meta($logged_in_user->ID, 'first_name', true);

                    // If not found, try WooCommerce billing first name
                    if (empty($first_name)) {
                        $first_name = get_user_meta($logged_in_user->ID, 'billing_first_name', true);
                    }

                    // If still not found and display_name is not an email, use display_name
                    if (empty($first_name) && !filter_var($logged_in_user->display_name, FILTER_VALIDATE_EMAIL)) {
                        $first_name = $logged_in_user->display_name;
                    }

                    // Final fallback
                    if (empty($first_name)) {
                        $first_name = __('Member', 'wolve-loyalty');
                    }
                    ?>
        <!-- Show success state for logged-in users who are members -->
        <div class="vipps-states" style="display: block;">
            <div class="vipps-success-state" style="display: block;">
                <div class="vipps-checkmark">✓</div>
                <p class="vipps-greeting-text"><?php esc_html_e('Hei', 'wolve-loyalty'); ?>
                    <?php echo esc_html($first_name); ?></p>
                <p class="vipps-benefits-text">
                    <?php esc_html_e('For å bruke eventuelle fordeler kan du gå til kassen', 'wolve-loyalty'); ?></p>
            </div>
        </div>
        <?php else: ?>
        <?php
        // Show form for:
        // 1. Non-logged-in users
        // 2. Logged-in users who are not members yet
        ?>
        <form class="wolve-signup-form wolve-vipps-form">
            <?php wp_nonce_field('wolve_signup_nonce', 'wolve_vipps_nonce_field'); ?>

            <input type="hidden" name="visible_fields" value="phone_number">
            <input type="hidden" name="redirect_url" value="<?php echo esc_attr($atts['redirect_url']); ?>">
            <input type="hidden" name="success_message" value="<?php echo esc_attr($atts['success_message']); ?>">
            <input type="hidden" name="is_authenticated" value="<?php echo is_user_logged_in() ? '1' : '0'; ?>">

            <!-- Phone Number Field with Country Code -->
            <div class="wolve-form-field wolve-field-phone_number">
                <label>
                    <?php echo esc_html($this->default_fields['phone_number']['label']); ?>
                    <span class="required">*</span>
                </label>
                <div class="wolve-phone-input-group">
                    <?php
                    // Extract country code and number from prefilled phone if available
                    $default_country_code = '+47';
                    $phone_number_value = '';

                    if (is_user_logged_in() && !empty($prefill_data['phone_number'])) {
                        $full_phone = $prefill_data['phone_number'];
                        // Try to extract country code - check known Nordic codes first
                        $nordic_codes = ['+47', '+46', '+45', '+358'];
                        $matched = false;

                        foreach ($nordic_codes as $code) {
                            if (strpos($full_phone, $code) === 0) {
                                $default_country_code = $code;
                                $phone_number_value = substr($full_phone, strlen($code));
                                $matched = true;
                                break;
                            }
                        }

                        // Fallback to generic pattern if no Nordic code matched
                        if (!$matched && preg_match('/^(\+\d{1,3})(\d+)$/', $full_phone, $matches)) {
                            $default_country_code = $matches[1];
                            $phone_number_value = $matches[2];
                        }
                    }
                    ?>
                    <select name="phone_country_code" id="vipps_phone_country_code" class="wolve-country-code-select"
                        required>
                        <option value="+47" <?php selected($default_country_code, '+47'); ?>>🇳🇴 +47</option>
                        <option value="+46" <?php selected($default_country_code, '+46'); ?>>🇸🇪 +46</option>
                        <option value="+45" <?php selected($default_country_code, '+45'); ?>>🇩🇰 +45</option>
                        <option value="+358" <?php selected($default_country_code, '+358'); ?>>🇫🇮 +358</option>
                    </select>
                    <input type="tel" name="phone_number" id="vipps_phone_number" placeholder="123 45 678"
                           value="<?php echo esc_attr($phone_number_value); ?>" required>
                </div>
                <span class="wolve-field-error" id="error-vipps-phone_number"></span>
            </div>

            <?php if (!empty($atts['marketing_consent_notice'])): ?>
            <div class="wolve-marketing-consent">
                <?php echo esc_html($atts['marketing_consent_notice']); ?>
            </div>
            <?php endif; ?>

            <div class="wolve-form-submit">
                <button type="submit" class="wolve-signup-button">
                    <span class="button-text"><?php echo esc_html($atts['vipps_button_text']); ?></span>
                    <span class="button-loader" style="display: none;">
                        <svg class="wolve-spinner" viewBox="0 0 50 50">
                            <circle class="path" cx="25" cy="25" r="20" fill="none" stroke-width="5"></circle>
                        </svg>
                    </span>
                </button>
            </div>
        </form>

        <!-- Vipps States Container -->
        <div class="vipps-states" style="display: none;">
            <!-- Loading state -->
            <div class="vipps-loading-state" style="display: none;">
                <div class="loader"></div>
                <p class="vipps-loading-text">
                    <?php esc_html_e('Åpne Vipps-appen for å godta forespørselen', 'wolve-loyalty'); ?></p>
            </div>

            <!-- Success state -->
            <div class="vipps-success-state" style="display: none;">
                <div class="vipps-checkmark">✓</div>
                <p class="vipps-success-text"><?php esc_html_e('Registrering fullført', 'wolve-loyalty'); ?></p>
                <p class="vipps-greeting-text" style="display: none;"></p>
                <p class="vipps-benefits-text" style="display: none;">
                    <?php esc_html_e('For å bruke eventuelle fordeler kan du gå til kassen', 'wolve-loyalty'); ?></p>
            </div>

            <!-- Error state -->
            <div class="vipps-error-state" style="display: none;">
                <p class="vipps-error-text"><?php esc_html_e('Oisann, noe gikk galt', 'wolve-loyalty'); ?></p>
                <button type="button"
                    class="vipps-try-again-btn"><?php esc_html_e('Prøv igjen', 'wolve-loyalty'); ?></button>
            </div>
        </div>
        <?php endif; // End of logged-in check ?>
    </div>

    <!-- Without Vipps Tab Content -->
    <div class="wolve-tab-content" id="without-vipps-tab" style="display: none;">
        <form class="wolve-signup-form wolve-full-form">
            <?php wp_nonce_field('wolve_signup_nonce', 'wolve_full_nonce_field'); ?>

            <input type="hidden" name="form_source" value="vipps_manual">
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

                        // Special handling for phone_number field - create two separate fields
                        if ($field_name === 'phone_number'):
                        ?>
            <!-- Country Code Field -->
            <div class="wolve-form-field wolve-field-country_code">
                <label for="full_phone_country_code">
                    <?php _e('Landkode', 'wolve-loyalty'); ?>
                    <?php if ($is_required): ?><span class="required">*</span><?php endif; ?>
                </label>
                <input type="tel" name="full_phone_country_code" id="full_phone_country_code"
                    placeholder="47" value="47" maxlength="4" pattern="[0-9]{1,4}"
                    title="Enter country code (e.g., 47 for Norway)"
                    <?php if ($is_required): ?>required<?php endif; ?>>
                <span class="wolve-field-error" id="error-full_phone_country_code"></span>
            </div>

            <!-- Phone Number Field -->
            <div class="wolve-form-field wolve-field-phone_number">
                <label for="full_phone_number_display">
                    <?php echo esc_html($field_config['label']); ?>
                    <?php if ($is_required): ?><span class="required">*</span><?php endif; ?>
                </label>
                <input type="tel" name="phone_number_display" id="full_phone_number_display"
                    placeholder="123 45 678" <?php if ($is_required): ?>required<?php endif; ?>>
                <!-- Hidden field with full phone number -->
                <input type="hidden" name="phone_number" id="full_phone_number" value="<?php echo esc_attr($field_value); ?>">
                <span class="wolve-field-error" id="error-full_phone_number"></span>
            </div>
            <?php continue; // Skip the regular field rendering ?>
            <?php endif; ?>

            <div class="wolve-form-field wolve-field-<?php echo esc_attr($field_name); ?>">
                <?php if ($field_config['type'] === 'checkbox'): ?>
                <label class="wolve-checkbox-label">
                    <input type="checkbox" name="<?php echo esc_attr($field_name); ?>"
                        id="full_<?php echo esc_attr($field_name); ?>" value="1" <?php checked($field_value, '1'); ?>>
                    <span><?php echo esc_html($field_config['label']); ?></span>
                </label>
                <?php elseif ($field_config['type'] === 'select'): ?>
                <label for="full_<?php echo esc_attr($field_name); ?>">
                    <?php echo esc_html($field_config['label']); ?>
                    <?php if ($is_required): ?><span class="required">*</span><?php endif; ?>
                </label>
                <select name="<?php echo esc_attr($field_name); ?>" id="full_<?php echo esc_attr($field_name); ?>"
                    <?php if ($is_required): ?>required<?php endif; ?>>
                    <option value=""><?php echo esc_html($field_config['placeholder']); ?></option>
                    <?php echo $this->get_country_options($field_value); ?>
                </select>
                <?php else: ?>
                <label for="full_<?php echo esc_attr($field_name); ?>">
                    <?php echo esc_html($field_config['label']); ?>
                    <?php if ($is_required): ?><span class="required">*</span><?php endif; ?>
                </label>
                <input type="<?php echo esc_attr($field_config['type']); ?>" name="<?php echo esc_attr($field_name); ?>"
                    id="full_<?php echo esc_attr($field_name); ?>"
                    placeholder="<?php echo esc_attr($field_config['placeholder']); ?>"
                    value="<?php echo esc_attr($field_value); ?>" <?php if ($is_required): ?>required<?php endif; ?>>
                <?php endif; ?>
                <span class="wolve-field-error" id="error-full_<?php echo esc_attr($field_name); ?>"></span>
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

    public function handle_vipps_signup() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wolve_signup_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'wolve-loyalty')]);
            return;
        }

        // Check if user is already authenticated
        $is_authenticated = isset($_POST['is_authenticated']) && $_POST['is_authenticated'] === '1';
        $current_user_id = get_current_user_id();

        // Get phone number - either combined or separate fields
        if (isset($_POST['full_phone']) && !empty($_POST['full_phone'])) {
            // Use the combined phone number from JS
            $phone_number = sanitize_text_field($_POST['full_phone']);
        } else {
            // Combine country code and number
            $country_code = isset($_POST['phone_country_code']) ? sanitize_text_field($_POST['phone_country_code']) : '+47';
            $number = isset($_POST['phone_number']) ? sanitize_text_field($_POST['phone_number']) : '';
            $phone_number = $country_code . preg_replace('/\s+/', '', $number);
        }

        // Validate phone number
        if (empty($phone_number) || strlen($phone_number) < 8) {
            wp_send_json_error(['message' => __('Phone number is required.', 'wolve-loyalty')]);
            return;
        }

        // Ensure phone number has + prefix (it should from country code)
        if (strpos($phone_number, '+') !== 0) {
            $phone_number = '+' . $phone_number;
        }

        // NEW SIMPLIFIED FLOW - No temporary user creation
        // The API will create both Wolve member and WooCommerce user

        // If user is already logged in, just update their phone number
        if ($is_authenticated && $current_user_id) {
            $existing_phone = get_user_meta($current_user_id, 'billing_phone', true);
            if (empty($existing_phone)) {
                update_user_meta($current_user_id, 'billing_phone', $phone_number);
            }
            error_log('Wolve Loyalty: Authenticated user updating phone number: ' . $phone_number);
        }

        // Call Vipps API - it will create both Wolve member and WooCommerce user
        $api = new Wolve_Loyalty_PlatformAPI();
        $vipps_result = $api->create_vipps_member($phone_number);


        if ($vipps_result !== false) {
            // Check member status
            $status = isset($vipps_result['status']) ? $vipps_result['status'] : 'new_member';
            $is_existing_member = ($status === 'existing_member');

            if (!$is_existing_member) {
                // NEW MEMBER CREATED
                // Extract user data from API response
                $vipps_data = isset($vipps_result['data']) ? $vipps_result['data'] : [];

                // Get the WooCommerce user ID from externalId.woocommerce (correct location!)
                $wc_user_id = null;
                if (isset($vipps_data['externalId']) && isset($vipps_data['externalId']['woocommerce'])) {
                    $wc_user_id = $vipps_data['externalId']['woocommerce'];
                }

                if (!$wc_user_id) {
                    // Fallback: try to get email and look up user
                    $email = isset($vipps_data['email']) ? $vipps_data['email'] : '';

                    if ($email) {
                        $user = get_user_by('email', $email);
                        if ($user) {
                            $wc_user_id = $user->ID;
                            error_log('Wolve Loyalty: Found user by email fallback, ID: ' . $wc_user_id);
                        }
                    }
                }

                if (!$wc_user_id) {
                    error_log('Wolve Loyalty: ERROR - No WooCommerce user ID in response and email fallback failed');
                    wp_send_json_error(['message' => __('Failed to create user account. Please try again.', 'wolve-loyalty')]);
                    return;
                }

                // Extract member data directly from vipps_data (not from nested member object)
                // Data is directly in vipps_data, not nested in member
                $first_name = isset($vipps_data['firstName']) ? $vipps_data['firstName'] : '';
                $last_name = isset($vipps_data['lastName']) ? $vipps_data['lastName'] : '';
                $email = isset($vipps_data['email']) ? $vipps_data['email'] : '';

                // AUTO-LOGIN using WooCommerce user ID (Option 2 from plan)
                $auto_login_success = false;

                // Security check: only auto-login if user was just created (within 60 seconds)
                $user = get_user_by('id', $wc_user_id);
                if ($user) {
                    $time_since_creation = time() - strtotime($user->user_registered);
                    $has_logged_in = get_user_meta($wc_user_id, 'has_logged_in_before', true);

                    if ($time_since_creation <= 60 && !$has_logged_in && !$is_authenticated) {
                        // Perform auto-login using user ID
                        wp_clear_auth_cookie();
                        wp_set_current_user($wc_user_id);
                        wp_set_auth_cookie($wc_user_id, true, is_ssl());

                        // Mark user as created via Vipps
                        update_user_meta($wc_user_id, 'created_via_vipps', true);
                        update_user_meta($wc_user_id, 'vipps_auto_login_used', true);

                        // Fire login action
                        do_action('wp_login', $user->user_login, $user);

                        $auto_login_success = true;
                        error_log('Wolve Loyalty: Auto-login successful for user ID: ' . $wc_user_id);
                    } else {
                        error_log('Wolve Loyalty: Auto-login skipped - User too old or already logged in');
                    }
                }

                // Success response
                $response_data = [
                    'success' => true,
                    'status' => 'new_member',
                    'message' => __('Registrering fullført!', 'wolve-loyalty'),
                    'first_name' => $first_name,
                    'auto_login' => $auto_login_success
                ];

                wp_send_json_success($response_data);

            } else {
                // EXISTING MEMBER
                // Extract firstName for greeting (if available)
                $vipps_data = isset($vipps_result['data']) ? $vipps_result['data'] : [];
                $first_name = isset($vipps_data['firstName']) ? $vipps_data['firstName'] : '';

                // Get the configured Vipps login URL, or use default WordPress login URL
                $vipps_login_url = get_option('wolve_loyalty_vipps_login_url', '');
                if (empty($vipps_login_url)) {
                    $vipps_login_url = wp_login_url();
                }

                // translators: %s is the login URL
                $message = sprintf(
                    __('Du er allerede medlem! Trykk <a href="%s" target="_blank" rel="noopener noreferrer">HER</a> for å logge inn.', 'wolve-loyalty'),
                    esc_url($vipps_login_url)
                );

                // allow safe tags (keeps href/target/rel)
                $message = wp_kses($message, ['a' => ['href' => true, 'target' => true, 'rel' => true]]);

                $response_data = [
                    'status'  => 'existing_member',
                    'message' => $message
                ];

                // Add first_name if available for greeting
                if (!empty($first_name)) {
                    $response_data['first_name'] = $first_name;
                }

                wp_send_json_success($response_data);
            }

        } else {
            // API error (400 or other)
            error_log('Wolve Loyalty: Failed to process Vipps registration - Phone: ' . $phone_number);
            wp_send_json_error(['message' => __('Oisann, noe gikk galt', 'wolve-loyalty')]);
        }
    }

    /**
     * Check if Vipps signup completed for a phone number
     * This is a lightweight endpoint for browser polling
     */
    public function check_vipps_status() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wolve_signup_nonce')) {
            wp_send_json_error(['message' => 'Security verification failed.']);
            return;
        }

        $phone_number = isset($_POST['phone_number']) ? sanitize_text_field($_POST['phone_number']) : '';

        if (empty($phone_number)) {
            wp_send_json_error(['message' => 'Phone number required']);
            return;
        }

        // Check if a user exists with this phone number
        // First check by billing_phone meta
        $users_query = new WP_User_Query([
            'meta_key' => 'billing_phone',
            'meta_value' => $phone_number,
            'meta_compare' => '=',
            'number' => 1
        ]);

        $users = $users_query->get_results();

        if (!empty($users)) {
            $user = $users[0];

            // Check if this is a recently created Vipps user
            $created_via_vipps = get_user_meta($user->ID, 'created_via_vipps', true);
            $time_since_creation = time() - strtotime($user->user_registered);

            // If created via Vipps within last 5 minutes, consider it complete
            if ($created_via_vipps && $time_since_creation <= 300) {
                // Get user data for response
                $first_name = get_user_meta($user->ID, 'first_name', true);

                wp_send_json_success([
                    'status' => 'complete',
                    'user_id' => $user->ID,
                    'first_name' => $first_name,
                    'message' => __('Registrering fullført!', 'wolve-loyalty')
                ]);
                return;
            }
        }

        // Still pending
        wp_send_json_success([
            'status' => 'pending',
            'message' => __('Venter på godkjenning i Vipps...', 'wolve-loyalty')
        ]);
    }

    public function localize_script() {
        // Only localize on pages where the signup form might be used
        if (is_page() || is_single() || is_front_page()) {
            wp_localize_script('wolve-vipps-signup', 'wolve_vipps_translations', [
                'field_required' => __('Dette feltet er påkrevd', 'wolve-loyalty'),
                'phone_invalid' => __('Vennligst oppgi et gyldig telefonnummer', 'wolve-loyalty'),
                'phone_too_short' => __('Telefonnummeret er for kort', 'wolve-loyalty'),
                'email_invalid' => __('Vennligst oppgi en gyldig e-postadresse', 'wolve-loyalty'),
                'hello_greeting' => __('Hei', 'wolve-loyalty'),
                'welcome_greeting' => __('Velkommen!', 'wolve-loyalty'),
                'already_member_text' => __('Du er allerede medlem!', 'wolve-loyalty'),
                'connection_error' => __('Tilkoblingsfeil. Sjekk internettforbindelsen og prøv igjen.', 'wolve-loyalty'),
                'error_occurred' => __('En feil oppstod. Vennligst prøv igjen.', 'wolve-loyalty'),
                'waiting_for_vipps' => __('Venter på godkjenning i Vipps-appen', 'wolve-loyalty'),
                'timeout_message' => __('Tidsavbrudd. Vennligst prøv igjen.', 'wolve-loyalty')
            ]);
        }
    }
}

// Initialize
new Wolve_Vipps_Signup_Form();