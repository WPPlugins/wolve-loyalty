<?php

// Global helper to normalise phone numbers for worldwide support
if (!function_exists('wolve_loyalty_normalize_phone_number')) {
    function wolve_loyalty_normalize_phone_number($phone)
    {
        // Strip spaces, parentheses, dashes etc. but keep leading +
        $phone = preg_replace('/[^\d\+]/', '', $phone);

        // Convert leading 00 (international call prefix) to +
        if (strpos($phone, '00') === 0) {
            $phone = '+' . substr($phone, 2);
        }

        return $phone;
    }
}

class Wolve_Loyalty_Member
{
    public static function get_phone_number($user_id)
    {
        $customer = new WC_Customer($user_id);
        $phone_number = $customer->get_billing_phone();

        // Use the normalisation helper instead of hard-coding +47
        $phone_number = wolve_loyalty_normalize_phone_number($phone_number);

        return $phone_number;
    }
}
?>