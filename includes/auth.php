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

    // Method to get the current user's phone number (from Wolve signup, with legacy fallback)
    public static function get_current_user_phone_number()
    {
        $user_id = get_current_user_id();
        if ($user_id) {
            // Primary: Use phone from Wolve loyalty signup (new secure field)
            $phone_number = get_user_meta($user_id, 'wolve_loyalty_phone', true);

            // Legacy fallback: billing_phone for existing members (read-only)
            if (empty($phone_number)) {
                $phone_number = get_user_meta($user_id, 'billing_phone', true);
            }

            return $phone_number;
        }
        return '';
    }

    // Method to get the current user's email address (WordPress account email only, not billing)
    public static function get_current_user_email()
    {
        $user_id = get_current_user_id();
        if ($user_id) {
            // Use WordPress user email only - billing_email can be spoofed at checkout
            $user = get_userdata($user_id);
            if ($user) {
                return $user->user_email;
            }
        }
        return '';
    }
}
?>