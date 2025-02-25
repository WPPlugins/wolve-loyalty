<?php

class Wolve_Loyalty_Member
{
    public static function get_phone_number($user_id)
    {
        $customer = new WC_Customer($user_id);
        $phone_number = $customer->get_billing_phone();

        if (!empty($phone_number) && substr($phone_number, 0, 3) !== '+47') {
            $phone_number = '+47' . ltrim($phone_number, '+');
        }

        return $phone_number;
    }
}
?>