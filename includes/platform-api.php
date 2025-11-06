<?php
// Ensure this file cannot be accessed directly
if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    require_once plugin_dir_path(__FILE__) . 'auth.php';
});

// Function to fetch stored API key
function wolve_loyalty_fetch_stored_api_key()
{
    return get_option('wolve_loyalty_api_key');
}

class Wolve_Loyalty_PlatformAPI
{
    private $api_key;
    private $company_id;
    private $base_url;

    public function __construct()
    {
        $this->api_key = wolve_loyalty_fetch_stored_api_key();
        $this->company_id = get_option('wolve_loyalty_company_id');
        $this->base_url = 'https://api.wolve.ai/api/v1'; //PRODUCTION BRANCH  
    }

    public function create_member($member_data)
    {
        // Endpoint URL for creating a member
        $api_url = $this->base_url . '/company/member';


        // Prepare data for the API request - only include non-empty values
        $data = [];

        // Add POS field for WooCommerce source - Critical for external_id storage!
        $data['pos'] = 'woocommerce';

        // Required fields
        if (!empty($member_data['phone_number'])) {
            $data["phoneNumber"] = $member_data['phone_number'];
        }
        if (!empty($member_data['external_id'])) {
            $data["externalId"] = strval($member_data['external_id']);
        }
        
        // Optional fields
        if (!empty($member_data['email'])) {
            $data["email"] = $member_data['email'];
        }
        if (!empty($member_data['first_name'])) {
            $data["firstName"] = $member_data['first_name'];
        }
        if (!empty($member_data['last_name'])) {
            $data["lastName"] = $member_data['last_name'];
        }
        if (!empty($member_data['address'])) {
            $data["address"] = $member_data['address'];
        }
        if (!empty($member_data['postal_code'])) {
            $data["postalCode"] = $member_data['postal_code'];
        }
        if (!empty($member_data['country'])) {
            $data["country"] = $member_data['country'];
        }
        if (isset($member_data['accepts_sms'])) {
            $data["acceptsSms"] = (bool)$member_data['accepts_sms'];
        }
        if (isset($member_data['accepts_email'])) {
            $data["acceptsEmail"] = (bool)$member_data['accepts_email'];
        }


        // Send the request
        $response = wp_remote_post($api_url, [
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json; charset=utf-8',
                'key' => $this->api_key
            ],
            'body' => wp_json_encode($data),
            'data_format' => 'body',
            'timeout' => 15,
        ]);

        // Log the API response
        if (is_wp_error($response)) {
            return false;
        } else {
            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);

            if ($response_code == 200 || $response_code == 201) {
                return json_decode($response_body, true);
            } else {
                return false;
            }
        }
    }


    public function send_receipt($data)
    {
        $api_url = $this->base_url . '/receipt';

        // Log the data before sending the request

        $response = wp_remote_post($api_url, [
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json; charset=utf-8',
                'key' => $this->api_key
            ],
            'body' => wp_json_encode($data),
            'data_format' => 'body',
            'timeout' => 15,
        ]);

        // Log the response from the API
        if (is_wp_error($response)) {
            error_log('Error in sending data to the loyalty API: ' . $response->get_error_message());
        } else {
            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);
        }
    }
    public function save_pos($data)
    {
        $api_url = $this->base_url . '/company/pos';

        // Log the data before sending the request

        $response = wp_remote_post($api_url, [
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json; charset=utf-8',
                'key' => $this->api_key
            ],
            'body' => wp_json_encode($data),
            'data_format' => 'body',
            'timeout' => 15,
        ]);

        // Log the response from the API
        if (is_wp_error($response)) {
            error_log('Error in sending data to the Save POS API: ' . $response->get_error_message());
        } else {
            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);
            if ($response_code == 200) {
                return json_decode($response_body, true);
            } else {
                return false;
            }
        }
    }

    public function get_loyalty_rewards()
    {
        $phone_number = Wolve_Loyalty_Auth::get_current_user_phone_number();
        if (empty($phone_number)) {
            error_log('Phone number is missing.');
            return [];
        }


        if (!preg_match('/^%2b/i', $phone_number)) {
            $phone_number = rawurlencode($phone_number);
            // Ensure "+" is represented in lowercase – %2b instead of %2B.
            $phone_number = preg_replace('/%2B/i', '%2b', $phone_number);
        }

        $api_url = $this->base_url . '/company/member/loyalty-rewards?phoneNumber=' . $phone_number;

        $response = wp_remote_get($api_url, [
            'headers' => [
                'key' => $this->api_key,
            ],
            'timeout' => 15,
        ]);

        // Log the response for debugging
        error_log('Response: ' . print_r($response, true));

        if (is_wp_error($response)) {
            error_log('Error in fetching loyalty rewards: ' . $response->get_error_message());
            return [];
        } else {
            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);

            if ($response_code == 200) {
                return json_decode($response_body, true);
            } else {
                return [];
            }
        }
    }

    public function create_vipps_member($phone_number, $external_id = null) {
        // Endpoint URL for creating a Vipps member
        $api_url = $this->base_url . '/vipps/member';

        // Simplified data - no 'pos' or 'externalId' needed
        // Backend creates WooCommerce user directly
        $data = [
            'phoneNumber' => $phone_number
        ];

        // Send the POST request
        $response = wp_remote_post($api_url, [
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json; charset=utf-8',
                'key' => $this->api_key
            ],
            'body' => wp_json_encode($data),
            'data_format' => 'body',
            'timeout' => 180  // 3 minutes - matches actual Vipps CIBA timeout
        ]);

        // Check for errors
        if (is_wp_error($response)) {
            error_log('Vipps API Error: ' . $response->get_error_message());
            return false;
        }

        // Get response code and body
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        // Log response for debugging (remove in production)
        error_log('Vipps API Response Code: ' . $response_code);
        error_log('Vipps API Response Body: ' . $response_body);

        // Clear status-based handling
        if ($response_code == 201) {
            // New member created with WooCommerce user
            $result = json_decode($response_body, true);
            $result['status'] = 'new_member';
            $result['response_code'] = $response_code;

            // Log successful creation with WooCommerce ID
            if (isset($result['data']['externalId']['woocommerce'])) {
                error_log('Vipps member created successfully - WooCommerce ID: ' . $result['data']['externalId']['woocommerce']);
            } else {
                error_log('Vipps member created but no WooCommerce ID found in response');
            }

            return $result;

        } else if ($response_code == 409 || $response_code == 200) {
            // Member already exists
            $result = json_decode($response_body, true) ?: [];
            $result['status'] = 'existing_member';
            $result['response_code'] = $response_code;

            // Log existing member
            error_log('Vipps member already exists for phone: ' . $phone_number);

            return $result;

        } else {
            // Any error (400 or other)
            error_log('Vipps API Error - Response Code: ' . $response_code);
            error_log('Error Body: ' . $response_body);
            return false;
        }
    }

    public function get_loyalty_programs()
    {
        // Check for cached data first (5 minutes cache)
        $cache_key = 'wolve_loyalty_programs_cache';
        $cached_data = get_transient($cache_key);

        if ($cached_data !== false) {
            return $cached_data;
        }

        // Endpoint URL for fetching loyalty programs
        $api_url = $this->base_url . '/company/loyalty-programs';

        // Send the GET request
        $response = wp_remote_get($api_url, [
            'headers' => [
                'key' => $this->api_key
            ],
            'timeout' => 15,
        ]);

        // Check for errors
        if (is_wp_error($response)) {
            error_log('Error fetching loyalty programs: ' . $response->get_error_message());
            return false;
        }

        // Get response code and body
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code == 200) {
            $result = json_decode($response_body, true);

            // Extract the data array from the response
            $programs = isset($result['data']) ? $result['data'] : $result;

            // Cache the successful response for 5 minutes
            set_transient($cache_key, $programs, 300);

            return $programs;
        } else {
            error_log('Failed to fetch loyalty programs. Response code: ' . $response_code);
            return false;
        }
    }

    public function get_member($phone_number)
    {
        if (empty($phone_number)) {
            error_log('get_member: Phone number is missing.');
            return false;
        }

        // Ensure phone number is properly URL encoded
        if (!preg_match('/^%2b/i', $phone_number)) {
            $phone_number = rawurlencode($phone_number);
            // Ensure "+" is represented in lowercase – %2b instead of %2B.
            $phone_number = preg_replace('/%2B/i', '%2b', $phone_number);
        }

        // Endpoint URL for fetching member
        $api_url = $this->base_url . '/company/member?phoneNumber=' . $phone_number;

        // Log the API call
        error_log('Checking if member exists with phone: ' . $phone_number);

        // Send the GET request
        $response = wp_remote_get($api_url, [
            'headers' => [
                'key' => $this->api_key
            ],
            'timeout' => 15,
        ]);

        // Check for errors
        if (is_wp_error($response)) {
            error_log('Error checking member: ' . $response->get_error_message());
            return false;
        }

        // Get response code and body
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code == 200) {
            // Member exists
            return json_decode($response_body, true);
        } else if ($response_code == 404) {
            // Member does not exist
            return null;  // Return null to distinguish from error (false)
        } else {
            // Other error
            return false;
        }
    }
}


?>