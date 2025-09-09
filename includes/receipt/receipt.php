<?php

class Wolve_Loyalty_Receipt
{
    public static function prepare_items($order)
    {
        $items = [];
        foreach ($order->get_items('line_item') as $item_id => $item) { // Unsure if we need to specify 'line_items'
            $product = $item->get_product();
            $items[] = [
                'name' => $product->get_name(),
                'id' => (string) $product->get_id(),
                'quantity' => $item->get_quantity(),
                'price' => $item->get_total() + $item->get_total_tax(),
            ];
        }
        foreach ($order->get_items('shipping') as $item_id => $item) {
            $items[] = [
                'name' => 'Shipping',
                'id' => 'shipping',
                'quantity' => 1,
                'price' => $item->get_total() + $item->get_total_tax(),
            ];
        }

        return $items;
    }

    public static function prepare_payments($order)
    {
        return [
            [
                'amount' => $order->get_total(),
                'currency' => get_woocommerce_currency(),
            ],
        ];
    }

    public static function prepare_coupons($order)
    {
        $coupons = [];
        $coupon_items = $order->get_items('coupon');
        foreach ($coupon_items as $item_id => $item) {
            $coupon_code = $item->get_code();
            $coupon = new WC_Coupon($coupon_code);
            $coupon_id = $coupon->get_id();

            $coupons[] = [
                'code' => $coupon_code,
                'id' => $coupon_id,
                'discount' => $item->get_discount(),
            ];
        }
        return $coupons;
    }
}
?>