<?php
require '/var/www/html/config/database.php';
$db = DB::getInstance();
$exists = $db->getOne("SELECT id FROM orders WHERE out_trade_no = 'NXDEMO0001'");
if (!$exists) {
    $db->insert('orders', [
        'out_trade_no' => 'NXDEMO0001',
        'user_id' => 1,
        'product_id' => 1,
        'product_name' => 'iPhone 15 Pro Max 256GB 原色钛金属',
        'product_image' => '',
        'product_price' => 9999.00,
        'money' => 9999.00,
        'cashier_tpl' => 'meituan',
        'pay_type' => 'epay',
        'pay_channel' => 'wxpay',
        'status' => 0,
        'share_user_id' => 1,
        'is_paid_for' => 1,
        'expire_time' => date('Y-m-d H:i:s', time() + 1800),
    ]);
}
echo "order=" . $db->getOne("SELECT out_trade_no FROM orders WHERE out_trade_no='NXDEMO0001'") . PHP_EOL;
