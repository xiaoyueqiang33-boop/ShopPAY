<?php
require '/var/www/html/config/database.php';
$db = DB::getInstance();

$adminHash = password_hash('admin123', PASSWORD_DEFAULT);
$demoHash = password_hash('demo123', PASSWORD_DEFAULT);
$db->query('UPDATE admins SET password = ? WHERE username = ?', [$adminHash, 'admin']);

$demo = $db->getRow("SELECT id FROM users WHERE username = 'demo'");
if ($demo) {
    $db->query('UPDATE users SET password = ?, review_status = 1, status = 1 WHERE username = ?', [$demoHash, 'demo']);
} else {
    $db->insert('users', [
        'username' => 'demo',
        'password' => $demoHash,
        'nickname' => '演示用户',
        'phone' => '13800138000',
        'balance' => 1288.00,
        'frozen_balance' => 0,
        'group_id' => 1,
        'status' => 1,
        'review_status' => 1,
    ]);
}

$productCount = (int) $db->getOne('SELECT COUNT(*) FROM products');
if ($productCount === 0) {
    $items = [
        ['iPhone 15 Pro Max 256GB 原色钛金属', 9999, 10999, 1, 2341],
        ['Sony WH-1000XM5 无线降噪耳机', 2299, 2899, 1, 1823],
        ['小米14 Ultra 徕卡光学套装', 5999, 6499, 1, 3421],
        ['iPad Air M2 11英寸 256GB', 4799, 5199, 1, 4521],
        ['星巴克臻选咖啡豆礼盒 250g×3', 298, 368, 2, 3200],
        ['三只松鼠坚果大礼包 1458g', 89.9, 129, 2, 12500],
        ['优衣库 男装 圆领短袖T恤', 79, 99, 2, 23100],
        ['得到APP 年度VIP会员卡', 365, 399, 4, 8900],
    ];
    $i = 1;
    foreach ($items as $p) {
        $db->insert('products', [
            'name' => $p[0],
            'image' => '',
            'price' => $p[1],
            'original_price' => $p[2],
            'description' => $p[0],
            'category_id' => $p[3],
            'sort_order' => $i,
            'status' => 1,
            'sales_count' => $p[4],
        ]);
        $i++;
    }
}

echo "admins=" . $db->getOne('SELECT COUNT(*) FROM admins') . PHP_EOL;
echo "users=" . $db->getOne('SELECT COUNT(*) FROM users') . PHP_EOL;
echo "products=" . $db->getOne('SELECT COUNT(*) FROM products') . PHP_EOL;
echo "categories=" . $db->getOne('SELECT COUNT(*) FROM categories') . PHP_EOL;
echo "templates=" . $db->getOne('SELECT COUNT(*) FROM cashier_templates') . PHP_EOL;
echo "admin_ok=" . (password_verify('admin123', $db->getOne("SELECT password FROM admins WHERE username='admin'")) ? 'yes' : 'no') . PHP_EOL;
echo "demo_ok=" . (password_verify('demo123', $db->getOne("SELECT password FROM users WHERE username='demo'")) ? 'yes' : 'no') . PHP_EOL;
