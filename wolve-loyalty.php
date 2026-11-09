<?php
/**
 * Plugin Name:       Wolve Loyalty
 * Description:       Automate rewards, boost repeat purchases and grow revenue. Online and in-store.
 * Author:            Wolve AI
 * Author URI:        https://wolve.ai
 * Tested up to:      7.1.4
 * Version:           1.5.7
 * Text Domain:       wolve-loyalty
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */


if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'includes/i18n/text-defaults.php';
require_once plugin_dir_path(__FILE__) . 'includes/admin-page.php';
require_once plugin_dir_path(__FILE__) . 'includes/member/member.php';
require_once plugin_dir_path(__FILE__) . 'includes/receipt/receipt.php';
require_once plugin_dir_path(__FILE__) . 'includes/platform-api.php';
require_once plugin_dir_path(__FILE__) . 'includes/benefits/benefits_display.php';
require_once plugin_dir_path(__FILE__) . 'includes/benefits/coupon_validation.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/my-account/my-account.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/Info-page/info-page.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/currency/currency-map.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/signupForm/signup-form.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/signupForm/vipps-signup-form.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/product-points/product-points-display.php';

// Conditionally load the My Account endpoint if enabled and WooCommerce is active
add_action( 'plugins_loaded', function() {
    $endpoint_enabled = get_option( 'wolve_loyalty_enable_myaccount_endpoint', 0 );
    if ( $endpoint_enabled && class_exists( 'WooCommerce' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'includes/my-account/my-account-endpoint.php';
    }
} );

// -----------------------------------------------------------------------------
// Debug helper: Log cart fees as soon as the WooCommerce order object is created
// -----------------------------------------------------------------------------

add_action(
    'woocommerce_checkout_create_order',
    function ( $order, $data ) {
        // WooCommerce may clear the cart or it might not be initialised here, so
        // guard against null to avoid a fatal error (and guarantee the log entry).

        $fees = null;
        if ( function_exists( 'WC' ) && WC()->cart ) {
            $fees = WC()->cart->get_fees();
        }

        error_log( 'Wolve-loyalty - cart fees arriving at create_order: ' .
                   print_r( $fees, true ) );
    },
    5,
    2
);


class Wolveloyalty
{
    private $api_key;
    private $store_id;
    private $company_id;
    private $is_connected;

    public function __construct()
    {
        $this->api_key = get_option('wolve_loyalty_api_key');
        $this->store_id = get_option('wolve_loyalty_store_id');
        $this->company_id = get_option('wolve_loyalty_company_id');
        $this->is_connected = get_option('wolve_loyalty_is_connected');

        // Run upgrade check for version-based migrations
        $this->maybe_run_upgrade();

        // Load plugin text domain for translations
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        add_action('woocommerce_payment_complete', array($this, 'handle_receipt_event'));
        add_action('profile_update', array($this, 'handle_profile_update_event'), 10, 2);
        add_action('user_register', array($this, 'handle_customer_created_event'));
        add_action('admin_post_connect_and_activate', array($this, 'connect_and_activate'));
        add_action('admin_post_disconnect', array($this, 'disconnect'));

    }
    
    public function load_textdomain() {
        load_plugin_textdomain('wolve-loyalty', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }

    /**
     * Run version-based upgrades. Populates new text fields added in later versions
     * using add_option() so existing customised values are never overwritten.
     */
    private function maybe_run_upgrade() {
        $current_version = '1.5.4';
        $stored_version  = get_option( 'wolve_loyalty_plugin_version', '0' );

        if ( version_compare( $stored_version, $current_version, '>=' ) ) {
            return;
        }

        // For existing clients (have API key), preserve the Norwegian tab label
        // they've been seeing, rather than switching to their locale's default.
        if ( get_option( 'wolve_loyalty_api_key', false ) ) {
            add_option( 'wolve_loyalty_myaccount_tab_label', 'Lojalitetsprogram' );
        }

        // Populate any text defaults that don't exist yet (safe for existing values)
        $locale   = get_option( 'wolve_loyalty_default_locale', get_locale() );
        $defaults = Wolve_Loyalty_Text_Defaults::get_defaults( $locale );

        foreach ( $defaults as $key => $value ) {
            if ( strpos( $key, 'signup_' ) === 0 ) {
                continue;
            }
            add_option( $key, $value );
        }

        update_option( 'wolve_loyalty_plugin_version', $current_version );
    }

    // Setter for API Key
    public function setApiKey($api_key)
    {
        $this->api_key = $api_key;
        update_option('wolve_loyalty_api_key', $api_key);
    }

    // Setter for Company ID
    public function setCompanyId($company_id)
    {
        $this->company_id = $company_id;
        update_option('wolve_loyalty_company_id', $company_id);
    }

    public function setIsConnected($is_connected)
    {
        $this->is_connected = $is_connected;
        update_option('wolve_loyalty_is_connected', $is_connected);
    }

    public function handle_receipt_event($order_id)
    {
        $cashpoints_used = 0;
        error_log('fetch_receipt_from_loyalty_api function runs');

        $order = wc_get_order($order_id);
        $user_id = $order->get_user_id();
        $customer_id = $user_id ? (string) $user_id : "";
        $phone_number = $order->get_billing_phone();

        if (empty($phone_number)) {
            $phone_number = $order->get_shipping_phone();
        }

        // Normalise the phone number for worldwide support
        $phone_number = wolve_loyalty_normalize_phone_number($phone_number);

        if (!$phone_number) {
            error_log('Phone number is missing.');
            return;
        }

        foreach ($order->get_meta_data() as $meta_data) {
            $meta = $meta_data->get_data();
            if ($meta['key'] === 'wolve_loyalty_points_used') {
                $cashpoints_used = (int) $meta['value']; // Cast to int to ensure the value is an integer
                break; // Exit the loop once we find the key
            }
        }


        // Log the cashpoints used for debugging
        error_log('Cashpoints used from receipt function: ' . $cashpoints_used);

        $receipt_id = (string) $order->get_id();

        $items = Wolve_Loyalty_Receipt::prepare_items($order);
        $payments = Wolve_Loyalty_Receipt::prepare_payments($order);
        $coupons = Wolve_Loyalty_Receipt::prepare_coupons($order);

        $data = [
            'customerId' => $customer_id,
            'phoneNumber' => $phone_number,
            'receiptId' => $receipt_id,
            'companyId' => $this->company_id,
            'payments' => $payments,
            'items' => $items,
            'coupons' => $coupons,
            'bonusUsed' => $cashpoints_used,
            'total' => $order->get_total(),
            'pos' => 'woocommerce'
        ];
        $platform_api = new Wolve_Loyalty_PlatformAPI();
        $platform_api->send_receipt($data);

        error_log('Prepared receipt for API: ' . print_r($data, true));
    }

    public function handle_profile_update_event($user_id, $old_user_data)
    {
        $phone_number = get_user_meta($user_id, 'billing_phone', true);
        error_log('Profile updated for user ID: ' . $user_id);
        error_log('Updated phone number: ' . $phone_number);
    }
    public function connect_and_activate()
    {
        // Check if the API key or company ID is falsy (null, empty, or false)
        if (empty($this->api_key) || empty($this->company_id)) {
            return array(
                'success' => false,
                'message' => 'Connection Unsuccessful, please save the API Key and Company ID in the General Settings.'
            );
        }

        $user_id = get_current_user_id();
        $shop_url = get_site_url();

        if (class_exists('WooCommerce')) {
            $user = get_user_by('ID', $user_id);
            if (!$user) {
                error_log('Invalid user ID provided.');
                return false;
            }

            $key_data = array(
                'description' => 'API Key for Wolve Loyalty',
                'user_id' => $user_id,
                'permissions' => 'read_write',
            );

            $consumer_key = 'ck_' . wc_rand_hash();
            $consumer_secret = 'cs_' . wc_rand_hash();

            $data = array(
                'user_id' => $user_id,
                'description' => $key_data['description'],
                'permissions' => $key_data['permissions'],
                'consumer_key' => wc_api_hash($consumer_key),
                'consumer_secret' => $consumer_secret,
                'truncated_key' => substr($consumer_key, -7),
                'last_access' => null,
                'nonces' => null,
            );

            global $wpdb;
            $table_name = $wpdb->prefix . 'woocommerce_api_keys';
            $wpdb->insert($table_name, $data);

            if ($wpdb->insert_id) {
                $data = [
                    'key' => $this->api_key,
                    'storeUrl' => $shop_url,
                    'consumerKey' => $consumer_key,
                    'consumerSecret' => $consumer_secret,
                    'pos' => 'woocommerce'
                ];

                try {
                    $platform_api = new Wolve_Loyalty_PlatformAPI();
                    $save_pos_response = $platform_api->save_pos($data);

                    error_log('Save POS Response: ' . print_r($save_pos_response, true));

                    if (isset($save_pos_response['message'])) {

                        return array(
                            'success' => true,
                            'message' => $save_pos_response['message']
                        );
                    } else {
                        return array(
                            'success' => false,
                            'message' => 'Connection Unsuccessful, please try again.'
                        );
                    }
                } catch (Exception $e) {
                    error_log('Error saving POS: ' . $e->getMessage());
                    return false;
                }

            } else {
                error_log('Failed to insert WooCommerce API key into the database.');
                return false;
            }
        } else {
            error_log('WooCommerce is not active.');
            return false;
        }

    }

    public function handle_customer_created_event($customer_id)
    {
        // Debug: Log the incoming customer_id
        error_log('=== WOLVE DEBUG: handle_customer_created_event called ===');
        error_log('WOLVE DEBUG: Received customer_id parameter: ' . var_export($customer_id, true));
        error_log('WOLVE DEBUG: customer_id type: ' . gettype($customer_id));

        // Validate the customer_id
        if (!is_numeric($customer_id) || $customer_id <= 0) {
            error_log('WOLVE ERROR: Invalid customer_id received: ' . var_export($customer_id, true));
            return;
        }

        // Check if automatic member registration is disabled in admin settings
        $auto_register = get_option('wolve_loyalty_register_all_as_members', 1); // Default to 1 (enabled)
        if (!$auto_register) {
            error_log('Skipping automatic member creation for user ID: ' . $customer_id . ' (disabled in admin settings)');
            return;
        }

        // Check if we should skip automatic member creation (e.g., from signup forms)
        if (apply_filters('wolve_skip_auto_member_creation', false)) {
            error_log('Skipping automatic member creation for user ID: ' . $customer_id . ' (handled by form)');
            return;
        }

        // Verify we have a valid WordPress user
        $user = get_userdata($customer_id);
        if (!$user) {
            error_log('WOLVE ERROR: No WordPress user found with ID: ' . $customer_id);
            return;
        }

        error_log('WOLVE DEBUG: Found WordPress user - username: ' . $user->user_login . ', email: ' . $user->user_email);

        // Get phone number directly
        $phone_number = get_user_meta($customer_id, 'billing_phone', true);

        if (empty($phone_number)) {
            error_log('WOLVE DEBUG: No phone number yet, scheduling retry on profile_update');
            // Schedule a retry after profile update
            $plugin_instance = $this;
            add_action('profile_update', function ($user_id, $old_user_data) use ($customer_id, $plugin_instance) {
                if ($user_id == $customer_id) {
                    error_log('WOLVE DEBUG: profile_update triggered for user ' . $user_id);
                    $plugin_instance->create_member_from_user($user_id);
                }
            }, 10, 2);
        } else {
            error_log('WOLVE DEBUG: Phone number found, creating member immediately');
            // Create member immediately
            $this->create_member_from_user($customer_id);
        }
    }

    /**
     * Create a Wolve member from a WordPress user
     *
     * @param int $user_id The WordPress user ID
     */
    private function create_member_from_user($user_id)
    {
        // Validate user ID
        if (!is_numeric($user_id) || $user_id <= 0) {
            error_log('WOLVE ERROR: Invalid user_id for member creation: ' . var_export($user_id, true));
            return;
        }

        error_log('WOLVE DEBUG: create_member_from_user called with user_id: ' . $user_id);

        $phone_number = get_user_meta($user_id, 'billing_phone', true);
        if (empty($phone_number)) {
            error_log('WOLVE DEBUG: No phone number found for user ' . $user_id . ', skipping member creation');
            return;
        }

        $customer = get_userdata($user_id);
        if (!$customer) {
            error_log('WOLVE ERROR: Could not get userdata for ID: ' . $user_id);
            return;
        }

        // Prepare member data with all available fields
        $member_data = array(
            'phone_number' => $phone_number,
            'external_id' => (string) $user_id,  // Explicitly cast to string and use the verified user_id
            'email' => $customer->user_email,
            'first_name' => get_user_meta($user_id, 'billing_first_name', true) ?: $customer->first_name,
            'last_name' => get_user_meta($user_id, 'billing_last_name', true) ?: $customer->last_name,
            'address' => get_user_meta($user_id, 'billing_address_1', true),
            'postal_code' => get_user_meta($user_id, 'billing_postcode', true),
            'country' => get_user_meta($user_id, 'billing_country', true),
            'accepts_sms' => true,  // Default to true, you may want to make this configurable
            'accepts_email' => true // Default to true, you may want to make this configurable
        );

        // Debug: Log the external_id specifically
        error_log('WOLVE DEBUG: Creating member with WordPress user ID: ' . $user_id);
        error_log('WOLVE DEBUG: external_id in member_data: ' . $member_data['external_id']);
        error_log('WOLVE DEBUG: Full member data: ' . print_r($member_data, true));

        $platform_api = new Wolve_Loyalty_PlatformAPI();
        $platform_api->create_member($member_data);
    }

}

add_action('woocommerce_register_form', 'wolve_loyalty_wooc_extra_register_fields');
function wolve_loyalty_wooc_extra_register_fields()
{
    // Retrieve the option to determine if the phone field is required
    $require_phone = get_option('wolve_loyalty_require_phone_field');

    if ($require_phone) {
        // Initialize the billing phone variable
        $billing_phone_value = '';

        // Check if the form was submitted and the 'billing_phone' field exists
        if (isset($_POST['billing_phone']) && !empty($_POST['billing_phone'])) {
            // Remove slashes from the input
            $sanitized_phone = sanitize_text_field(wp_unslash($_POST['billing_phone']));

            // Assign sanitized input to variable without escaping
            $billing_phone_value = $sanitized_phone;
        }

        // Initialize country code variable
        $country_code_value = '';
        if (isset($_POST['phone_country_code']) && !empty($_POST['phone_country_code'])) {
            $country_code_value = sanitize_text_field(wp_unslash($_POST['phone_country_code']));
        }

        // Initialize phone number variable
        $phone_number_value = '';
        if (isset($_POST['phone_number']) && !empty($_POST['phone_number'])) {
            $phone_number_value = sanitize_text_field(wp_unslash($_POST['phone_number']));
        }
        ?>
<div class="form-row form-row-wide wolve-phone-wrapper" style="display:flex; align-items:flex-end;">

    <!-- Country code -->
    <p class="form-row" style="margin:0;">
        <label for="reg_phone_country_code">
            <?php _e( 'Phone', 'woocommerce' ); ?> <span class="required">*</span>
        </label>
        <input type="text" name="phone_country_code" id="reg_phone_country_code" class="input-text" placeholder="+1"
            maxlength="4" /* allows e.g. +358 */ style="width:80px;text-align:center;"
            value="<?php echo esc_attr( $country_code_value ); ?>" required />
    </p>

    <!-- Local phone number (label kept for accessibility, visually hidden) -->
    <p class="form-row" style="margin:0; flex:1;">
        <label for="reg_phone_number" class="screen-reader-text" style="position:absolute;left:-9999px;">
            <?php _e( 'Phone number', 'woocommerce' ); ?> <span class="required">*</span>
        </label>
        <input type="text" name="phone_number" id="reg_phone_number" class="input-text"
            value="<?php echo esc_attr( $phone_number_value ); ?>" required />
    </p>

</div>
<?php
    }
}



// Validate the phone number field if required
add_action('woocommerce_register_post', 'wolve_loyalty_validate_phone_number', 10, 3);
function wolve_loyalty_validate_phone_number($username, $email, $validation_errors)
{
    $require_phone = get_option('wolve_loyalty_require_phone_field');

    // Skip for REST API and WP AJAX requests (API/non-browser)
    if ( defined('REST_REQUEST') && REST_REQUEST ) {
        return $validation_errors;
    }
    if ( function_exists('wp_doing_ajax') && wp_doing_ajax() ) {
        return $validation_errors;
    }

    // Browser form submissions only
    if ( $require_phone ) {
        if ( empty( $_POST['phone_country_code'] ) || empty( $_POST['phone_number'] ) ) {
            $validation_errors->add( 'billing_phone_error',
                __( 'Country code and phone number are both required.', 'woocommerce' ) );
        }
    }
    return $validation_errors;
}

// Save the phone number to user meta
add_action('woocommerce_created_customer', 'wolve_loyalty_save_phone_number');
/**
 * Save the billing phone number for a customer.
 *
 * @param int $customer_id The ID of the customer.
 */
function wolve_loyalty_save_phone_number($customer_id)
{
    if ( isset( $_POST['phone_country_code'], $_POST['phone_number'] ) ) {
        $country   = sanitize_text_field( wp_unslash( $_POST['phone_country_code'] ) );
        $number    = sanitize_text_field( wp_unslash( $_POST['phone_number'] ) );

        $full_phone = $country . preg_replace( '/\s+/', '', $number ); // "+47" . "12345678"

        update_user_meta( $customer_id, 'billing_phone', $full_phone );
    }
}


// ── Activation hook: populate locale-aware text defaults on fresh install ──
register_activation_hook( __FILE__, 'wolve_loyalty_activate' );

function wolve_loyalty_activate() {
    $has_version = get_option( 'wolve_loyalty_plugin_version', false );
    $has_api_key = get_option( 'wolve_loyalty_api_key', false );

    if ( ! $has_version && ! $has_api_key ) {
        // Fresh install — populate text defaults based on site locale
        $locale   = get_locale();
        $defaults = Wolve_Loyalty_Text_Defaults::get_defaults( $locale );

        // Individual text options (add_option is a no-op if option already exists)
        foreach ( $defaults as $key => $value ) {
            // Skip signup_ prefixed keys — those go into the array option
            if ( strpos( $key, 'signup_' ) === 0 ) {
                continue;
            }
            add_option( $key, $value );
        }

        // Signup defaults array
        $signup_defaults = Wolve_Loyalty_Text_Defaults::get_signup_defaults( $locale );
        add_option( 'wolve_loyalty_signup_defaults', $signup_defaults );

        update_option( 'wolve_loyalty_default_locale', $locale );
    }

    update_option( 'wolve_loyalty_plugin_version', '1.5.4' );
}

new Wolveloyalty();

add_action('wp_enqueue_scripts', 'enqueue_wolve_loyalty_scripts');

// Enqueue stylesheet for the My-Account area only.
add_action( 'wp_enqueue_scripts', function () {
    if ( is_account_page() ) {
        $base = plugin_dir_url( __FILE__ );

        wp_enqueue_style(
            'wolve-loyalty-my-account',
            $base . 'includes/my-account/my-account.css',
            [],
            '1.9'  // Show first 3 coupons by default, rest behind "Vis alle"
        );

        wp_enqueue_script(
            'wolve-loyalty-my-account-js',
            $base . 'includes/my-account/my-account.js',
            [],
            '1.0',
            true
        );
    }
} );

// Enqueue scripts for the signup form when shortcode is present
add_action( 'wp_enqueue_scripts', function () {
    global $post;
    
    // Check if we're on a singular post/page and if it contains the shortcode
    if ( is_singular() && is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'wolve_loyalty_signup' ) ) {
        $base = plugin_dir_url( __FILE__ );
        
        // Enqueue CSS
        wp_enqueue_style(
            'wolve-signup-form-styles',
            $base . 'includes/signupForm/signup-form.css',
            [],
            '1.1.0'  // Added country code field styling
        );
        
        // Enqueue JavaScript
        wp_enqueue_script(
            'wolve-signup-form-script',
            $base . 'includes/signupForm/signup-form.js',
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
} );

// Enqueue styles and scripts for Vipps signup form
add_action( 'wp_enqueue_scripts', function() {
    // Check if the Vipps signup shortcode is present
    global $post;
    if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'wolve_vipps_signup' ) ) {
        $base = plugin_dir_url( __FILE__ );
        
        // Enqueue base signup form CSS (for shared styles)
        wp_enqueue_style(
            'wolve-signup-form-styles',
            $base . 'includes/signupForm/signup-form.css',
            [],
            '1.1.0'  // Added country code field styling
        );
        
        // Enqueue Vipps-specific CSS
        wp_enqueue_style(
            'wolve-vipps-signup-styles',
            $base . 'includes/signupForm/vipps-signup-form.css',
            ['wolve-signup-form-styles'],
            '1.0.0'
        );
        
        // Enqueue Vipps JavaScript
        wp_enqueue_script(
            'wolve-vipps-signup-script',
            $base . 'includes/signupForm/vipps-signup-form.js',
            ['jquery'],
            '1.0.0',
            true
        );
        
        // Localize script for AJAX (reuse same nonce)
        wp_localize_script('wolve-vipps-signup-script', 'wolve_signup_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wolve_signup_nonce')
        ]);
    }
} );

?>