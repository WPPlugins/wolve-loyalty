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
        if (!empty($member_data['city'])) {
            $data["region"] = $member_data['city'];  // Map city to region for API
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

    /**
     * Whether a loyalty-rewards response belongs to a member. The API only
     * includes `tier` when it found the member ({} when the company has no
     * tiered program); a miss returns cashpoints, coupons and stampCards only.
     */
    public static function is_member_response($rewards)
    {
        return is_array($rewards) && array_key_exists('tier', $rewards);
    }

    public static function has_rewards($rewards)
    {
        return is_array($rewards) && (!empty($rewards['cashpoints']) || !empty($rewards['coupons']));
    }

    public function get_loyalty_rewards()
    {
        $email = Wolve_Loyalty_Auth::get_current_user_email();
        $phone_number = Wolve_Loyalty_Auth::get_current_user_phone_number();

        // Member found by email with nothing to redeem yet (e.g. a tier-only
        // program). The phone lookup may still offer rewards as before; if it
        // does not, this is the answer instead of "not a member".
        $email_member = null;

        // Try email first (primary identifier)
        if (!empty($email)) {
            $api_url = $this->base_url . '/company/member/loyalty-rewards?email=' . rawurlencode($email);
            error_log('Wolve: Trying email lookup: ' . $email);

            $response = wp_remote_get($api_url, [
                'headers' => ['key' => $this->api_key],
                'timeout' => 15,
            ]);

            if (!is_wp_error($response)) {
                $response_code = wp_remote_retrieve_response_code($response);
                $response_body = wp_remote_retrieve_body($response);

                if ($response_code == 200) {
                    $result = json_decode($response_body, true);
                    if (self::has_rewards($result)) {
                        error_log('Wolve: Email lookup successful');
                        return $result;
                    }
                    if (self::is_member_response($result)) {
                        $email_member = $result;
                        error_log('Wolve: Email lookup found member without rewards, trying phone fallback');
                    } else {
                        error_log('Wolve: Email lookup returned empty rewards, trying phone fallback');
                    }
                } else {
                    error_log('Wolve: Email lookup failed with status ' . $response_code . ', trying phone fallback');
                }
            } else {
                error_log('Wolve: Email lookup error: ' . $response->get_error_message() . ', trying phone fallback');
            }
        }

        // Fallback to phone (from Wolve signup only)
        if (!empty($phone_number)) {
            if (!preg_match('/^%2b/i', $phone_number)) {
                $encoded_phone = rawurlencode($phone_number);
                $encoded_phone = preg_replace('/%2B/i', '%2b', $encoded_phone);
            } else {
                $encoded_phone = $phone_number;
            }

            $api_url = $this->base_url . '/company/member/loyalty-rewards?phoneNumber=' . $encoded_phone;
            error_log('Wolve: Trying phone lookup: ' . $phone_number);

            $response = wp_remote_get($api_url, [
                'headers' => ['key' => $this->api_key],
                'timeout' => 15,
            ]);

            if (!is_wp_error($response)) {
                $response_code = wp_remote_retrieve_response_code($response);
                $response_body = wp_remote_retrieve_body($response);

                if ($response_code == 200) {
                    $result = json_decode($response_body, true);
                    // Keep the email member only when the phone lookup found
                    // nobody. A phone member (even one with nothing to redeem)
                    // may be a different member with its own tier progress or
                    // stamp cards, so it wins, as it did before.
                    if ($email_member !== null && !self::has_rewards($result) && !self::is_member_response($result)) {
                        error_log('Wolve: Phone lookup found no member, using email member');
                        return $email_member;
                    }
                    error_log('Wolve: Phone lookup successful');
                    return $result;
                } else {
                    error_log('Wolve: Phone lookup failed with status ' . $response_code . ' Body: ' . $response_body);
                }
            } else {
                error_log('Wolve: Phone lookup error: ' . $response->get_error_message());
            }
        }

        if ($email_member !== null) {
            return $email_member;
        }

        error_log('Wolve: No rewards found with email or phone');
        return [];
    }

    public function get_loyalty_programs() {
        // Endpoint URL for fetching loyalty programs
        $api_url = $this->base_url . '/company/loyalty-programs';

        $response = wp_remote_get($api_url, [
            'headers' => [
                'key' => $this->api_key,
            ],
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) {
            error_log('Error fetching loyalty programs: ' . $response->get_error_message());
            return [];
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code == 200) {
            return json_decode($response_body, true);
        } else {
            error_log('Failed to fetch loyalty programs. Response code: ' . $response_code);
            return [];
        }
    }

    public function create_vipps_member($phone_number, $external_id = null) {
        // Endpoint URL for creating a Vipps member
        $api_url = $this->base_url . '/vipps/member';


        // Prepare data for the API request
        $data = [
            'phoneNumber' => $phone_number,
            'pos' => 'woocommerce'  // Always include POS for WooCommerce source
        ];

        // Add external_id if provided
        if ($external_id) {
            $data['externalId'] = strval($external_id);
        }

        // Send the POST request
        $response = wp_remote_post($api_url, [
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json; charset=utf-8',
                'key' => $this->api_key
            ],
            'body' => wp_json_encode($data),
            'data_format' => 'body',
            'timeout' => 480  // 8 minutes for Vipps user interaction
        ]);

        // Check for errors
        if (is_wp_error($response)) {
            error_log('Vipps API Error: ' . $response->get_error_message());
            return false;
        }

        // Get response code and body
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        // Clear status-based handling
        if ($response_code == 201) {
            // New member created
            $result = json_decode($response_body, true);
            $result['status'] = 'new_member';
            $result['response_code'] = $response_code;
            return $result;

        } else if ($response_code == 409 || $response_code == 200) {
            // Member already exists
            $result = json_decode($response_body, true) ?: [];
            $result['status'] = 'existing_member';
            $result['response_code'] = $response_code;
            return $result;

        } else {
            // Any error (400 or other)
            return false;
        }
    }

    /**
     * Ask the platform whether the identified customer may use a coupon.
     *
     * Endpoint: GET /company/member/coupon-validate
     *
     * @param string $external_coupon_id The WooCommerce coupon (post) ID that
     *                                   Wolve stored as the coupon externalId.
     * @param string $email              Customer email, if available.
     * @param string $phone_number       Customer phone number, if available.
     * @return string|null 'not_ours', 'allowed' or 'denied' on success, or
     *                     null on any failure (network error, non-200,
     *                     unparseable body) so callers can fail open.
     */
    public function validate_coupon_entitlement($external_coupon_id, $email = '', $phone_number = '')
    {
        // The platform endpoint is GET-only, so the identifiers travel in the
        // query string – same contract as the existing member endpoints
        // (e.g. GET /company/member?phoneNumber=...). Never log $api_url.
        $query = 'externalCouponId=' . rawurlencode(strval($external_coupon_id));

        if (!empty($email)) {
            $query .= '&email=' . rawurlencode($email);
        }

        if (!empty($phone_number)) {
            $encoded_phone = rawurlencode($phone_number);
            // Ensure "+" is represented in lowercase – %2b instead of %2B.
            $encoded_phone = preg_replace('/%2B/i', '%2b', $encoded_phone);
            $query .= '&phoneNumber=' . $encoded_phone;
        }

        $api_url = $this->base_url . '/company/member/coupon-validate?' . $query;

        // Log the call – coupon id only, no email/phone in logs.
        error_log('Wolve: coupon-validate check for coupon ' . strval($external_coupon_id));

        $response = wp_remote_get($api_url, [
            'headers' => ['key' => $this->api_key],
            // Shorter than the 15s used elsewhere – this runs during
            // cart/checkout recalculation and must never hold up the shopper.
            'timeout' => 5,
        ]);

        if (is_wp_error($response)) {
            error_log('Wolve: coupon-validate request error: ' . $response->get_error_message());
            return null;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code != 200) {
            // Any non-200 lands here, including a 404 from an environment
            // where the endpoint is not available – callers fail open, so
            // this is a graceful no-op.
            error_log('Wolve: coupon-validate failed with status ' . $response_code);
            return null;
        }

        $result = json_decode($response_body, true);
        if (!is_array($result) || !isset($result['result']) || !in_array($result['result'], ['not_ours', 'allowed', 'denied'], true)) {
            error_log('Wolve: coupon-validate returned unexpected body: ' . $response_body);
            return null;
        }

        return $result['result'];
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