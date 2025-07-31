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

        // Log the API call
        error_log('Creating member with data: ' . print_r($member_data, true));

        // Prepare data for the API request - only include non-empty values
        $data = [];
        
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
            error_log('Error in creating member: ' . $response->get_error_message());
            return false;
        } else {
            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);

            error_log('HTTP response code: ' . $response_code);
            error_log('API response body: ' . $response_body);

            if ($response_code == 200) {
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
        error_log('Sending receipt data to API: ' . print_r($data, true));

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
            error_log('HTTP response code: ' . $response_code);
            error_log('API response body: ' . $response_body);
        }
    }
    public function save_pos($data)
    {
        $api_url = $this->base_url . '/company/pos';

        // Log the data before sending the request
        error_log('Sending receipt data to API: ' . print_r($data, true));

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
            error_log('HTTP response code: ' . $response_code);
            error_log('API response body: ' . $response_body);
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

            error_log('HTTP response code: ' . $response_code);
            error_log('Response Body: ' . $response_body);

            if ($response_code == 200) {
                return json_decode($response_body, true);
            } else {
                return [];
            }
        }
    }
}


?>