<?php
// Thống nhất múi giờ cho date()/strtotime() với giờ máy chủ MySQL (ngayDat dùng CURRENT_TIMESTAMP).
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__ . '/config/helpers.php';
header('Referrer-Policy: no-referrer');
// Whitelist of controller => actions. Anything else is a 404.
$routes = [
    'Home'     => ['index' => ['GET']],
    'Product'  => [
        'index' => ['GET'], 'detail' => ['GET'], 'review' => ['POST'],
        'create' => ['GET'], 'store' => ['POST'], 'edit' => ['GET'], 'update' => ['POST'], 'delete' => ['POST'],
        'inventory' => ['GET'], 'updateStock' => ['POST'],
        'report' => ['GET'], 'adminReviews' => ['GET'], 'respondReview' => ['POST'], 'deleteReview' => ['POST'],
    ],
    'Category' => ['index' => ['GET'], 'create' => ['POST'], 'update' => ['POST'], 'delete' => ['POST']],
    'Cart'     => ['index' => ['GET'], 'add' => ['POST'], 'update' => ['POST'], 'remove' => ['POST']],
    'Order'    => ['index' => ['GET'], 'detail' => ['GET'], 'checkout' => ['GET'], 'place' => ['POST'], 'cancel' => ['POST'], 'repurchase' => ['POST'], 'invoice' => ['GET']],
    'Account'  => ['index' => ['GET', 'POST']],
    'Admin'    => [
        'index' => ['GET'], 'report' => ['GET'], 'customers' => ['GET'],
        'customerDetail' => ['GET'], 'updateCustomer' => ['POST'],
        'orders' => ['GET'], 'orderDetail' => ['GET'], 'updateOrderStatus' => ['POST'], 'exportOrders' => ['GET'],
    ],
    'Auth'     => [
        'login' => ['GET', 'POST'], 'register' => ['GET', 'POST'],
        'forgotPassword' => ['GET', 'POST'], 'resetPassword' => ['GET', 'POST'],
        'captchaImage' => ['GET'],
        'logout' => ['POST']
    ],
];
$controllerName = $_GET['controller'] ?? 'Home';
$action = $_GET['action'] ?? 'index';
if (!is_string($controllerName) || !is_string($action) || !isset($routes[$controllerName][$action])) {
    http_response_code(404); exit('Page not found.');
}
$methods = $routes[$controllerName][$action] ?? ['GET'];
if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) { http_response_code(405); header('Allow: ' . implode(', ', $methods)); exit('Method not allowed.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') checkCsrf();
require_once __DIR__ . '/controllers/' . $controllerName . 'Controller.php';
$class = $controllerName . 'Controller';
(new $class())->$action();
