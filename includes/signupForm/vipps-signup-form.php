<?php
if (!defined('ABSPATH')) exit;

class Wolve_Vipps_Signup_Form {
    
    private $default_fields;

    public function __construct() {
        $this->init_default_fields();
        add_shortcode('wolve_vipps_signup', [$this, 'render_vipps_shortcode']);
        add_action('wp_ajax_wolve_vipps_signup', [$this, 'handle_vipps_signup']);
        add_action('wp_ajax_nopriv_wolve_vipps_signup', [$this, 'handle_vipps_signup']);
        add_action('wp_ajax_wolve_check_vipps_status', [$this, 'handle_check_vipps_status']);
        add_action('wp_ajax_nopriv_wolve_check_vipps_status', [$this, 'handle_check_vipps_status']);
        add_action('init', [$this, 'handle_vipps_login_token']);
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
            'city' => [
                'label' => __('By', 'wolve-loyalty'),
                'required' => false,
                'type' => 'text',
                'placeholder' => 'Oslo, Bergen, Trondheim...'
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
    
    public function handle_vipps_login_token() {
        // Check for login token in URL
        if (isset($_GET['vipps_login']) && !empty($_GET['vipps_login'])) {
            $token = sanitize_text_field($_GET['vipps_login']);

            // Get user ID from transient
            $user_id = get_transient('vipps_login_' . $token);

            if ($user_id) {
                // Valid token found, log the user in
                wp_set_current_user($user_id);
                wp_set_auth_cookie($user_id, true, is_ssl());

                // Delete the transient so token can't be reused
                delete_transient('vipps_login_' . $token);

                // Get user for login action
                $user = get_user_by('id', $user_id);
                if ($user) {
                    do_action('wp_login', $user->user_login, $user);
                }

                // Cleanup: fix pending email if user still has @pending.vipps or @pending.loyalty
                $this->cleanup_pending_email($user_id);

                error_log('Wolve Loyalty: User logged in via Vipps token - User ID: ' . $user_id);

                // Redirect to remove token from URL
                wp_redirect(remove_query_arg('vipps_login'));
                exit;
            } else {
                error_log('Wolve Loyalty: Invalid or expired Vipps login token');
            }
        }
    }

    /**
     * Fix @pending.vipps or @pending.loyalty emails by fetching real data from Wolve API.
     * Called on login as a safety net for users who slipped through the cracks.
     */
    private function cleanup_pending_email($user_id) {
        $user = get_userdata($user_id);
        if (!$user) {
            return;
        }

        $email = $user->user_email;
        if (strpos($email, '@pending.vipps') === false && strpos($email, '@pending.loyalty') === false) {
            return; // Email is fine, nothing to clean up
        }

        error_log('Wolve Loyalty: Detected pending email for user ' . $user_id . ': ' . $email . ', attempting cleanup');

        // Get phone number to look up member in Wolve
        $phone = get_user_meta($user_id, 'wolve_loyalty_phone', true);
        if (empty($phone)) {
            $phone = get_user_meta($user_id, 'billing_phone', true);
        }
        if (empty($phone)) {
            error_log('Wolve Loyalty: No phone number found for user ' . $user_id . ', cannot cleanup pending email');
            return;
        }

        // Fetch member data from Wolve API
        $api = new Wolve_Loyalty_PlatformAPI();
        $member_data = $api->get_member($phone);

        if (!is_array($member_data) || empty($member_data['email'])) {
            error_log('Wolve Loyalty: No email found in Wolve for phone ' . $phone . ', cannot cleanup');
            return;
        }

        $real_email = $member_data['email'];

        // Check if another WP user already has this email
        $existing_email_user = get_user_by('email', $real_email);
        if ($existing_email_user && $existing_email_user->ID != $user_id) {
            error_log('Wolve Loyalty: Email ' . $real_email . ' already used by user ' . $existing_email_user->ID . ', cannot update user ' . $user_id);
            return;
        }

        // Update user with real data
        $update_data = [
            'ID' => $user_id,
            'user_email' => $real_email,
        ];

        $first_name = isset($member_data['firstName']) ? $member_data['firstName'] : '';
        $last_name = isset($member_data['lastName']) ? $member_data['lastName'] : '';

        if (!empty($first_name)) {
            $update_data['first_name'] = $first_name;
            $update_data['nickname'] = $first_name;
        }
        if (!empty($last_name)) {
            $update_data['last_name'] = $last_name;
        }
        if (!empty($first_name) || !empty($last_name)) {
            $update_data['display_name'] = trim($first_name . ' ' . $last_name);
        }

        $result = wp_update_user($update_data);

        if (!is_wp_error($result)) {
            // Update username if it's still temporary
            global $wpdb;
            if (strpos($user->user_login, 'user_') === 0) {
                $wpdb->update(
                    $wpdb->users,
                    ['user_login' => $real_email],
                    ['ID' => $user_id]
                );
            }

            // Update billing meta
            update_user_meta($user_id, 'billing_email', $real_email);
            if (!empty($first_name)) {
                update_user_meta($user_id, 'billing_first_name', $first_name);
            }
            if (!empty($last_name)) {
                update_user_meta($user_id, 'billing_last_name', $last_name);
            }

            delete_user_meta($user_id, 'pending_vipps_verification');

            error_log('Wolve Loyalty: Successfully cleaned up pending email for user ' . $user_id . ' → ' . $real_email);
        } else {
            error_log('Wolve Loyalty: Failed to cleanup pending email for user ' . $user_id . ': ' . $result->get_error_message());
        }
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
                'city' => get_user_meta($current_user->ID, 'billing_city', true),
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
                    $logged_in_user = wp_get_current_user();
                    $first_name = $logged_in_user->first_name ?: __('Member', 'wolve-loyalty');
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

        // Step 1: Determine the WordPress user (if one exists already)
        $user_id = null;
        $user_created = false;

        if ($is_authenticated && $current_user_id) {
            // User is already logged in - use their existing account
            $user_id = $current_user_id;

            // Update their phone number if not already set
            $existing_phone = get_user_meta($user_id, 'billing_phone', true);
            if (empty($existing_phone)) {
                update_user_meta($user_id, 'billing_phone', $phone_number);
            }

            error_log('Wolve Loyalty: Using authenticated user ID ' . $user_id . ' for Vipps signup');
        } else {
            // Not authenticated - check if a WordPress user already exists with this phone
            $existing_users = get_users([
                'meta_key' => 'billing_phone',
                'meta_value' => $phone_number,
                'number' => 1
            ]);

            if (!empty($existing_users)) {
                $user_id = $existing_users[0]->ID;
                error_log('Wolve Loyalty: Existing user found with phone ' . $phone_number . ', ID: ' . $user_id);
            }
            // If no existing user, we'll create one AFTER the Vipps API call succeeds
        }

        // Step 2: Call Vipps API with phone number (and external_id if we have a user)
        $api = new Wolve_Loyalty_PlatformAPI();
        $vipps_result = $api->create_vipps_member($phone_number, $user_id);

        if ($vipps_result === false) {
            // API error (400, timeout, or other) - no WP user was created, clean failure
            error_log('Wolve Loyalty: Failed to process Vipps registration - ' . $phone_number);
            wp_send_json_error(['message' => __('Oisann, noe gikk galt', 'wolve-loyalty')]);
            return;
        }

        // Extract member data from API response (works for both new and existing members)
        $status = isset($vipps_result['status']) ? $vipps_result['status'] : 'new_member';
        $is_existing_member = ($status === 'existing_member');
        $vipps_data = isset($vipps_result['data']) ? $vipps_result['data'] : $vipps_result;
        $email = isset($vipps_data['email']) ? $vipps_data['email'] : '';
        $first_name = isset($vipps_data['firstName']) ? $vipps_data['firstName'] : '';
        $last_name = isset($vipps_data['lastName']) ? $vipps_data['lastName'] : '';
        $vipps_phone = isset($vipps_data['phoneNumber']) ? $vipps_data['phoneNumber'] : $phone_number;

        // Step 3: Create WordPress user if one doesn't exist yet
        if (!$user_id && !$is_authenticated) {
            // Determine email and username for new WP user
            $wp_email = !empty($email) ? $email : 'user_' . preg_replace('/[^0-9]/', '', $phone_number) . '@pending.vipps';
            $wp_username = !empty($email) ? $email : 'user_' . preg_replace('/[^0-9]/', '', $phone_number);

            // Check if another WP user already has this email
            if (!empty($email)) {
                $existing_email_user = get_user_by('email', $email);
                if ($existing_email_user) {
                    // Use existing user with this email instead of creating a new one
                    $user_id = $existing_email_user->ID;
                    $user_created = true; // Treat as new for profile update and pending flag
                    update_user_meta($user_id, 'billing_phone', $phone_number);
                    update_user_meta($user_id, 'pending_vipps_verification', true);
                    error_log('Wolve Loyalty: Found existing WP user by email ' . $email . ', ID: ' . $user_id);
                }
            }

            if (!$user_id) {
                $random_password = wp_generate_password(12, false);
                add_filter('wolve_skip_auto_member_creation', '__return_true');

                $user_id = wp_create_user($wp_username, $random_password, $wp_email);

                if (is_wp_error($user_id)) {
                    error_log('Wolve Loyalty: Failed to create WordPress user - ' . $user_id->get_error_message());
                    wp_send_json_error(['message' => __('Failed to create user account. Please try again.', 'wolve-loyalty')]);
                    return;
                }

                $user_created = true;
                update_user_meta($user_id, 'billing_phone', $phone_number);
                update_user_meta($user_id, 'pending_vipps_verification', true);
                error_log('Wolve Loyalty: Created WordPress user with ID ' . $user_id . ' for phone ' . $phone_number);
            }
        }

        // Step 4: Update WordPress user with real data
        // Only update profile for authenticated users or newly created users — never let
        // an unauthenticated request modify an existing user's data (prevents account tampering)
        if ($user_id && ($is_authenticated || $user_created)) {
            $update_data = [
                'ID' => $user_id,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'nickname' => !empty($first_name) ? $first_name : '',
                'display_name' => trim($first_name . ' ' . $last_name),
            ];

            // Update email if we have a real one
            if (!empty($email)) {
                // Check email isn't taken by another user
                $existing_email_user = get_user_by('email', $email);
                if (!$existing_email_user || $existing_email_user->ID == $user_id) {
                    $update_data['user_email'] = $email;
                }
            }

            $update_result = wp_update_user($update_data);

            if (!is_wp_error($update_result)) {
                // Update username to use email if it was temporary
                if (!empty($email)) {
                    global $wpdb;
                    $current_login = get_userdata($user_id)->user_login;
                    if (strpos($current_login, 'user_') === 0) {
                        $wpdb->update(
                            $wpdb->users,
                            ['user_login' => $email],
                            ['ID' => $user_id]
                        );
                    }
                }

                // Set billing information
                if (!empty($first_name)) {
                    update_user_meta($user_id, 'billing_first_name', $first_name);
                }
                if (!empty($last_name)) {
                    update_user_meta($user_id, 'billing_last_name', $last_name);
                }
                update_user_meta($user_id, 'billing_phone', $vipps_phone);
                if (!empty($email)) {
                    update_user_meta($user_id, 'billing_email', $email);
                }

                // Set additional address information if available
                if (!empty($vipps_data['address'])) {
                    $address_lines = explode("\n", $vipps_data['address']);
                    update_user_meta($user_id, 'billing_address_1', $address_lines[0]);
                    if (isset($address_lines[1])) {
                        update_user_meta($user_id, 'billing_address_2', $address_lines[1]);
                    }
                }
                if (!empty($vipps_data['postalCode'])) {
                    update_user_meta($user_id, 'billing_postcode', $vipps_data['postalCode']);
                }
                if (!empty($vipps_data['region'])) {
                    update_user_meta($user_id, 'billing_city', $vipps_data['region']);
                }
                if (!empty($vipps_data['country'])) {
                    update_user_meta($user_id, 'billing_country', $vipps_data['country']);
                }

                error_log('Wolve Loyalty: Updated WordPress user ' . $user_id . ' with Vipps/Wolve data');
            }

            // Keep pending_vipps_verification flag — it will be cleaned up by
            // handle_check_vipps_status() after issuing a login token (mobile app-switch recovery)
        }

        // Step 5: For existing members who are NOT authenticated, do NOT auto-login.
        // This prevents account takeover by simply entering someone's phone number.
        // Only new members get a login token (Vipps verified their phone ownership).
        if ($is_existing_member && !$is_authenticated) {
            error_log('Wolve Loyalty: Existing member attempted Vipps signup without auth - Phone: ' . $phone_number . ' - login blocked');
            wp_send_json_success([
                'success' => true,
                'status' => 'already_member',
                'message' => __('Du er allerede medlem! Vennligst logg inn.', 'wolve-loyalty'),
            ]);
            return;
        }

        // Step 6: Create login token for non-authenticated NEW members only
        $login_token = null;
        if (!$is_authenticated && $user_id && !is_wp_error($user_id)) {
            $login_token = wp_generate_password(32, false);
            set_transient('vipps_login_' . $login_token, $user_id, 60);
            error_log('Wolve Loyalty: Created login token for user ID ' . $user_id);
        }

        // Step 7: Send success response
        error_log('Wolve Loyalty: Vipps registration completed - Phone: ' . $phone_number . ', WP User ID: ' . $user_id . ', Status: ' . $status);

        wp_send_json_success([
            'success' => true,
            'status' => $status,
            'message' => __('Registrering fullført!', 'wolve-loyalty'),
            'first_name' => $first_name,
            'user_created' => $user_created,
            'user_id' => $user_id,
            'login_token' => $login_token,
        ]);
    }

    /**
     * Handle AJAX request to check Vipps signup status
     * Used for mobile app-switch recovery when AJAX callback doesn't fire
     */
    public function handle_check_vipps_status() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wolve_signup_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'wolve-loyalty')]);
            return;
        }

        // Get phone number
        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
        if (empty($phone)) {
            wp_send_json_error(['message' => __('Phone number is required.', 'wolve-loyalty'), 'status' => 'missing_phone']);
            return;
        }

        // Ensure phone number has + prefix
        if (strpos($phone, '+') !== 0) {
            $phone = '+' . $phone;
        }

        error_log('Wolve Loyalty: Checking Vipps status for phone: ' . $phone);

        // First check Wolve API directly - this is the source of truth
        $api = new Wolve_Loyalty_PlatformAPI();
        $member_data = $api->get_member($phone);

        if (!is_array($member_data)) {
            // Member not found in Wolve - registration not complete yet
            error_log('Wolve Loyalty: Member not found in Wolve API for phone ' . $phone);
            wp_send_json_error(['message' => __('Registration not complete yet.', 'wolve-loyalty'), 'status' => 'not_found']);
            return;
        }

        // Member exists in Wolve! Now find or create WordPress user
        error_log('Wolve Loyalty: Member found in Wolve API, looking up WordPress user');

        // Find user by phone number in WordPress
        $existing_users = get_users([
            'meta_key' => 'billing_phone',
            'meta_value' => $phone,
            'number' => 1
        ]);

        $user_id = null;
        $first_name = isset($member_data['firstName']) ? $member_data['firstName'] : '';

        if (!empty($existing_users)) {
            $user = $existing_users[0];
            $user_id = $user->ID;

            // Check if user is still pending verification (means they just signed up via Vipps)
            $is_pending = get_user_meta($user_id, 'pending_vipps_verification', true);
            if ($is_pending) {
                // Update WordPress user with data from Wolve API
                $email = isset($member_data['email']) ? $member_data['email'] : '';
                $last_name = isset($member_data['lastName']) ? $member_data['lastName'] : '';

                if (!empty($email)) {
                    // Check if email can be used
                    $existing_email_user = get_user_by('email', $email);
                    if (!$existing_email_user || $existing_email_user->ID == $user_id) {
                        wp_update_user([
                            'ID' => $user_id,
                            'user_email' => $email,
                            'first_name' => $first_name,
                            'last_name' => $last_name,
                            'nickname' => $first_name,
                            'display_name' => trim($first_name . ' ' . $last_name)
                        ]);
                    }
                }

                // Update billing info
                update_user_meta($user_id, 'billing_first_name', $first_name);
                update_user_meta($user_id, 'billing_last_name', $last_name);
                if (!empty($email)) {
                    update_user_meta($user_id, 'billing_email', $email);
                }

                // Remove pending flag
                delete_user_meta($user_id, 'pending_vipps_verification');

                error_log('Wolve Loyalty: Updated pending WordPress user ' . $user_id . ' with Wolve data');

                // Generate login token ONLY for pending (newly created) users
                $login_token = wp_generate_password(32, false);
                set_transient('vipps_login_' . $login_token, $user_id, 60);

                error_log('Wolve Loyalty: Status check successful for new user ' . $user_id . ', created login token');

                wp_send_json_success([
                    'status' => 'registered',
                    'login_token' => $login_token,
                    'first_name' => $first_name,
                    'user_id' => $user_id
                ]);
                return;
            }

            // User exists but is NOT pending — they're an established member.
            // Do NOT issue a login token (prevents auth bypass via phone number).
            error_log('Wolve Loyalty: Status check for existing member ' . $user_id . ' - login blocked (no pending flag)');
            wp_send_json_success([
                'status' => 'already_member',
                'message' => __('Du er allerede medlem! Vennligst logg inn.', 'wolve-loyalty'),
                'first_name' => $first_name,
            ]);
        } else {
            // No WordPress user found
            error_log('Wolve Loyalty: No WordPress user found for phone ' . $phone . ', member exists in Wolve');
            wp_send_json_error(['message' => __('User account not found.', 'wolve-loyalty'), 'status' => 'wp_user_not_found']);
        }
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
                'error_occurred' => __('En feil oppstod. Vennligst prøv igjen.', 'wolve-loyalty')
            ]);
        }
    }
}

// Initialize
new Wolve_Vipps_Signup_Form();