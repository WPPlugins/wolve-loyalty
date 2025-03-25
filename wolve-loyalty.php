<?php
/**
 * Plugin Name:       Wolve Loyalty
 * Description:       A loyalty program plugin for WordPress.
 * Author:            Wolve IT
 * Author URI:        https://wolve.ai
 * Tested up to:      6.7.2
 * Version:           1.0.2
 * Text Domain:       wolve-loyalty
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */


if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'includes/admin-page.php';
require_once plugin_dir_path(__FILE__) . 'includes/member/member.php';
require_once plugin_dir_path(__FILE__) . 'includes/receipt/receipt.php';
require_once plugin_dir_path(__FILE__) . 'includes/platform-api.php';
require_once plugin_dir_path(__FILE__) . 'includes/benefits/benefits_display.php';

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

        add_action('woocommerce_payment_complete', array($this, 'handle_receipt_event'));
        add_action('profile_update', array($this, 'handle_profile_update_event'), 10, 2);
        add_action('user_register', array($this, 'handle_customer_created_event'));
        add_action('admin_post_connect_and_activate', array($this, 'connect_and_activate'));
        add_action('admin_post_disconnect', array($this, 'disconnect'));
        add_action('wp_ajax_apply_cashpoints', 'apply_cashpoints');
        add_action('wp_ajax_nopriv_apply_cashpoints', 'apply_cashpoints');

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

        // Ensure phone number has country code +47 and has 8 characters
        if (!empty($phone_number) && !preg_match('/^(\\+47|0047)/', $phone_number)) {
            $cleaned_phone_number = ltrim($phone_number, '0');
            if (strlen($cleaned_phone_number) == 8) {
                $phone_number = '+47' . $cleaned_phone_number;
            } else {
                error_log('Phone number does not have 8 characters.');
                $phone_number = "";
            }
        }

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
        error_log('Customer created with ID: ' . $customer_id);
        add_action('profile_update', function ($user_id, $old_user_data) use ($customer_id) {
            if ($user_id == $customer_id) {
                $phone_number = get_user_meta($user_id, 'billing_phone', true);
                error_log('Phone number after profile update for user ID: ' . $user_id . ' is ' . $phone_number);

                $customer = get_userdata($user_id);
                $data = array(
                    'id' => $user_id,
                    'email' => $customer->user_email,
                    'name' => $customer->display_name,
                    'phone' => $phone_number,
                    'customerId' => $customer_id,
                );

                error_log('Customer data to be sent to the webhook: ' . print_r($data, true));
                $platform_api = new Wolve_Loyalty_PlatformAPI();
                $platform_api->create_member($phone_number, $customer_id);
            }
        }, 10, 2);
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
        ?>
<!-- Phone Number Field -->
<p class="form-row form-row-wide">
    <label for="reg_billing_phone">
        <?php echo esc_html__('Phone Number', 'woocommerce'); ?>
        <span class="required">*</span>
    </label>
    <input type="text" class="input-text" name="billing_phone" id="reg_billing_phone"
        value="<?php echo esc_attr($billing_phone_value); ?>" required />
</p>
<?php
    }
}



// Validate the phone number field if required
add_action('woocommerce_register_post', 'wolve_loyalty_validate_phone_number', 10, 3);
function wolve_loyalty_validate_phone_number($username, $email, $validation_errors)
{
    $require_phone = get_option('wolve_loyalty_require_phone_field');
    if ($require_phone && empty($_POST['billing_phone'])) {
        $validation_errors->add('billing_phone_error', __('Phone number is required.', 'woocommerce'));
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
    // Check if the billing_phone field is set in the POST data
    if (isset($_POST['billing_phone'])) {
        // Remove slashes from the input data
        $sanitized_phone = sanitize_text_field(wp_unslash($_POST['billing_phone']));

        // Optional: Validate the phone number format
        // This regex allows digits, spaces, dashes, parentheses, and plus signs, with a length between 7 and 20 characters
        if (preg_match('/^\+?[0-9\s\-()]{7,20}$/', $sanitized_phone)) {
            // Update the user meta with the sanitized phone number
            update_user_meta($customer_id, 'billing_phone', $sanitized_phone);
        } else {
            // Optional: Add an error notice if the phone number is invalid
            wc_add_notice(__('Please enter a valid phone number.', 'woocommerce'), 'error');
        }
    }
}
add_action('woocommerce_created_customer', 'wolve_loyalty_save_phone_number');


new Wolveloyalty();

?>