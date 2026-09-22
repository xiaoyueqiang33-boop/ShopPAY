<?php
/**
 * NEXUS 商城 API 入口（明文路由）
 *
 * 替换原加密授权入口，按现有控制器方法分发请求。
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$apiDir = __DIR__;

require_once $root . '/config/database.php';
require_once $root . '/config/jwt.php';
require_once $root . '/config/Crypto.php';

spl_autoload_register(static function (string $class) use ($root) {
    if (str_starts_with($class, 'NexusMall\\Payments\\')) {
        $name = substr($class, strlen('NexusMall\\Payments\\'));
        $file = $root . '/payments/' . $name . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

require_once $apiDir . '/middleware/Cors.php';
require_once $apiDir . '/middleware/Auth.php';
require_once $apiDir . '/middleware/UserAuth.php';
require_once $apiDir . '/controllers/BaseController.php';

Cors::handle();

foreach ([
    'AdminController.php',
    'UserController.php',
    'ProductController.php',
    'OrderController.php',
    'PayController.php',
    'SiteController.php',
    'UploadController.php',
] as $file) {
    $path = $apiDir . '/controllers/' . $file;
    if (is_file($path)) {
        require_once $path;
    }
}

$GLOBALS['routeParams'] = [];

try {
    dispatch(
        strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        api_path()
    );
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'code' => 1,
        'msg'  => '服务器错误: ' . $e->getMessage(),
        'data' => null,
    ], JSON_UNESCAPED_UNICODE);
}

function api_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $uri = '/' . ltrim($uri, '/');
    if (preg_match('#/api(?:/index\.php)?(?:/|$)(.*)$#', $uri, $m)) {
        return trim($m[1], '/');
    }
    if (!empty($_SERVER['PATH_INFO'])) {
        return trim((string) $_SERVER['PATH_INFO'], '/');
    }
    return '';
}

function json_out(int $code, string $msg, $data = null, int $http = 200): void
{
    http_response_code($http);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['code' => $code, 'msg' => $msg, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function call_ctrl(string $class, string $action, bool $adminAuth = false, bool $userAuth = false): void
{
    if ($adminAuth) {
        Auth::handle();
    }
    if ($userAuth) {
        UserAuth::handle();
    }
    if (!class_exists($class) || !method_exists($class, $action)) {
        json_out(1, "接口未实现: {$class}::{$action}", null, 404);
    }
    (new $class())->{$action}();
}

function dispatch(string $method, string $path): void
{
    $path = trim($path, '/');
    if ($path === '' || $path === 'index.php') {
        json_out(0, 'NEXUS API', ['ok' => true]);
    }

    // 公开
    if ($method === 'GET' && $path === 'site/config') {
        call_ctrl('SiteController', 'publicConfig');
    }
    if ($method === 'GET' && $path === 'products') {
        call_ctrl('ProductController', 'index');
    }
    if ($method === 'GET' && preg_match('#^products/(\d+)$#', $path, $m)) {
        $_GET['id'] = $m[1];
        call_ctrl('ProductController', 'detail');
    }
    if ($method === 'GET' && $path === 'categories') {
        call_ctrl('ProductController', 'categories');
    }
    if ($method === 'GET' && ($path === 'order' || preg_match('#^order/([^/]+)$#', $path, $m))) {
        if (!empty($m[1])) {
            $_GET['trade_no'] = $m[1];
        }
        call_ctrl('OrderController', 'detail');
    }
    if ($method === 'POST' && $path === 'cart/checkout') {
        call_ctrl('OrderController', 'create', false, true);
    }
    if ($method === 'POST' && ($path === 'order/status' || $path === 'admin/order/status')) {
        call_ctrl('OrderController', 'updateStatus', str_starts_with($path, 'admin/'));
    }
    if ($method === 'POST' && $path === 'pay/submit') {
        call_ctrl('PayController', 'submit');
    }
    if ($method === 'POST' && $path === 'pay/notify/epay') {
        call_ctrl('PayController', 'epayNotify');
    }
    if ($method === 'POST' && $path === 'pay/notify/lakala') {
        call_ctrl('PayController', 'lakalaNotify');
    }
    if ($method === 'POST' && ($path === 'pay/notify/lakala_moss' || $path === 'pay/notify/lakala-moss')) {
        call_ctrl('PayController', 'mossNotify');
    }
    if ($method === 'POST' && $path === 'pay/notify/wxpay') {
        call_ctrl('PayController', 'wxpayNotify');
    }
    if ($method === 'POST' && $path === 'upload') {
        call_ctrl('UploadController', 'upload');
    }

    // 用户
    if ($method === 'POST' && $path === 'user/register') {
        call_ctrl('UserController', 'register');
    }
    if ($method === 'POST' && $path === 'user/login') {
        call_ctrl('UserController', 'login');
    }
    if ($method === 'GET' && $path === 'user/profile') {
        call_ctrl('UserController', 'getProfile', false, true);
    }
    if ($method === 'POST' && $path === 'user/profile') {
        call_ctrl('UserController', 'updateProfile', false, true);
    }
    if ($method === 'POST' && $path === 'user/apply-merchant') {
        call_ctrl('UserController', 'applyMerchant', false, true);
    }
    if ($method === 'GET' && $path === 'user/products') {
        call_ctrl('UserController', 'getMyProducts', false, true);
    }
    if ($method === 'POST' && $path === 'user/products') {
        call_ctrl('UserController', 'createProduct', false, true);
    }
    if ($method === 'POST' && $path === 'user/products/status') {
        call_ctrl('UserController', 'updateProductStatus', false, true);
    }
    if ($method === 'GET' && $path === 'user/orders') {
        call_ctrl('UserController', 'getMyOrders', false, true);
    }
    if ($method === 'POST' && $path === 'user/withdraw') {
        call_ctrl('UserController', 'requestWithdraw', false, true);
    }
    if ($method === 'GET' && $path === 'user/withdrawals') {
        call_ctrl('UserController', 'getWithdrawals', false, true);
    }
    if ($method === 'GET' && $path === 'user/balance-log') {
        call_ctrl('UserController', 'getBalanceLog', false, true);
    }
    if ($method === 'GET' && ($path === 'user/group-info' || $path === 'user/groups')) {
        call_ctrl('UserController', 'getGroupInfo', false, true);
    }
    if ($method === 'POST' && ($path === 'user/purchase-group' || $path === 'user/buy-group')) {
        call_ctrl('UserController', 'purchaseGroup', false, true);
    }

    // 后台
    if ($method === 'POST' && $path === 'admin/login') {
        call_ctrl('AdminController', 'login');
    }
    if ($method === 'GET' && $path === 'admin/dashboard') {
        call_ctrl('AdminController', 'dashboard', true);
    }
    if ($method === 'GET' && $path === 'admin/users') {
        call_ctrl('AdminController', 'users', true);
    }
    if ($method === 'POST' && $path === 'admin/review-user') {
        call_ctrl('AdminController', 'reviewUser', true);
    }
    if ($method === 'GET' && $path === 'admin/products') {
        call_ctrl('AdminController', 'products', true);
    }
    if ($method === 'POST' && $path === 'admin/products') {
        call_ctrl('AdminController', 'saveProduct', true);
    }
    if ($method === 'DELETE' && preg_match('#^admin/users/(\d+)$#', $path, $m)) {
        $GLOBALS['routeParams'] = ['id' => $m[1]];
        call_ctrl('AdminController', 'deleteUser', true);
    }
    if ($method === 'DELETE' && (preg_match('#^admin/products/(\d+)$#', $path, $m) || $path === 'admin/products')) {
        if (!empty($m[1])) {
            $_GET['id'] = $m[1];
        }
        call_ctrl('AdminController', 'deleteProduct', true);
    }
    if ($method === 'GET' && $path === 'admin/orders') {
        call_ctrl('AdminController', 'orders', true);
    }
    if ($method === 'GET' && $path === 'admin/templates') {
        call_ctrl('AdminController', 'templates', true);
    }
    if ($method === 'POST' && $path === 'admin/templates') {
        call_ctrl('AdminController', 'saveTemplate', true);
    }
    if ($method === 'GET' && $path === 'admin/config') {
        call_ctrl('AdminController', 'getConfig', true);
    }
    if ($method === 'POST' && $path === 'admin/config') {
        call_ctrl('AdminController', 'saveConfig', true);
    }
    if ($method === 'GET' && $path === 'admin/payment-logs') {
        call_ctrl('AdminController', 'paymentLogs', true);
    }
    if ($method === 'GET' && $path === 'admin/withdrawals') {
        call_ctrl('AdminController', 'withdrawList', true);
    }
    if ($method === 'POST' && $path === 'admin/review-withdraw') {
        call_ctrl('AdminController', 'reviewWithdraw', true);
    }
    if ($method === 'POST' && $path === 'admin/complete-withdraw') {
        call_ctrl('AdminController', 'completeWithdraw', true);
    }
    if ($method === 'POST' && $path === 'admin/review-merchant') {
        call_ctrl('AdminController', 'reviewMerchant', true);
    }
    if ($method === 'GET' && $path === 'admin/categories') {
        call_ctrl('AdminController', 'categories', true);
    }
    if ($method === 'POST' && $path === 'admin/categories') {
        call_ctrl('AdminController', 'saveCategory', true);
    }
    if ($method === 'POST' && $path === 'admin/delete-category') {
        call_ctrl('AdminController', 'deleteCategory', true);
    }
    if ($method === 'GET' && $path === 'admin/user-groups') {
        call_ctrl('AdminController', 'userGroups', true);
    }
    if ($method === 'POST' && $path === 'admin/user-groups') {
        call_ctrl('AdminController', 'saveUserGroup', true);
    }
    if ($method === 'POST' && $path === 'admin/delete-user-group') {
        call_ctrl('AdminController', 'deleteUserGroup', true);
    }
    if ($method === 'POST' && $path === 'admin/adjust-balance') {
        call_ctrl('AdminController', 'adjustBalance', true);
    }
    if ($method === 'POST' && ($path === 'admin/orders/clean' || $path === 'orders/clean')) {
        call_ctrl('AdminController', 'cleanExpiredOrders', true);
    }
    if ($method === 'POST' && $path === 'admin/password') {
        call_ctrl('AdminController', 'changePassword', true);
    }

    json_out(1, '接口不存在: /api/' . $path, null, 404);
}
