<?php
if (!defined('ABSPATH')) {
    exit;
}

class Wolve_Loyalty_Auth
{
    // Method to check if the user is logged in
    public static function is_user_logged_in()
    {
        return is_user_logged_in();
    }

    // Method to get the current user's phone number
    public static function get_current_user_phone_number()
    {
        $user_id = get_current_user_id();
        if ($user_id) {
            $phone_number = get_user_meta($user_id, 'billing_phone', true);
            if (empty($phone_number)) {
                $phone_number = get_user_meta($user_id, 'shipping_phone', true);
            }
            return $phone_number;
        }
        return '';
    }
}
?>