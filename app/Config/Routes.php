<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'AuthController::login');

// Nhóm Routes Xác thực (Authenticate)
$routes->group('auth', static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::loginSubmit');
    $routes->post('register', 'AuthController::registerSubmit');
    $routes->get('google', 'AuthController::googleLogin');
    $routes->get('google-callback', 'AuthController::googleCallback');
    $routes->post('logout', 'AuthController::logout');
});

// Nhóm Routes Quản lý QR Code cá nhân (Bảo vệ bởi Filter auth)
$routes->group('qrcode', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'QrCodeController::index');
    $routes->post('create', 'QrCodeController::create');
    $routes->get('edit/(:num)', 'QrCodeController::edit/$1');
    $routes->post('update/(:num)', 'QrCodeController::update/$1');
    $routes->post('delete/(:num)', 'QrCodeController::delete/$1');
    $routes->get('list', 'QrCodeController::list');
    $routes->get('get-json/(:num)', 'QrCodeController::getJson/$1');
    $routes->post('preview-ajax', 'QrCodeController::previewAjax');
    $routes->post('update-shortcode/(:num)', 'QrCodeController::updateShortCode/$1');
});

// Route chỉnh sửa hồ sơ cá nhân / người dùng (User thường chỉ sửa được chính mình; Super User sửa được tất cả)
$routes->group('admin', ['filter' => 'auth'], static function ($routes) {
    $routes->get('users/edit/(:num)', 'UserController::edit/$1');
    $routes->post('users/edit/(:num)', 'UserController::edit/$1');
});

// Nhóm Routes Quản trị hệ thống (Bắt buộc đăng nhập + quyền super_user)
$routes->group('admin', ['filter' => ['auth', 'admin']], static function ($routes) {
    // Quản lý Users
    $routes->get('users', 'UserController::index');
    $routes->get('users/create', 'UserController::create');
    $routes->post('users/create', 'UserController::create');
    $routes->post('users/delete/(:num)', 'UserController::delete/$1');
    $routes->post('users/toggle-active/(:num)', 'UserController::toggleActive/$1');

    // Quản lý QR Code toàn hệ thống
    $routes->get('qrcode', 'Admin\QrCodeController::index');
    $routes->get('qrcode/list', 'Admin\QrCodeController::index');
    $routes->get('qrcode/edit/(:num)', 'Admin\QrCodeController::edit/$1');
    $routes->post('qrcode/edit/(:num)', 'Admin\QrCodeController::edit/$1');
    $routes->post('qrcode/delete/(:num)', 'Admin\QrCodeController::delete/$1');
    $routes->get('qrcode/get-json/(:num)', 'Admin\QrCodeController::getJson/$1');
    $routes->post('qrcode/update-shortcode/(:num)', 'Admin\QrCodeController::updateShortCode/$1');
});

// Route chuyển hướng từng link con từ trang trung gian (đếm lượt click + kiểm duyệt URL)
$routes->get('go/(:segment)/(:num)', 'ShortUrlController::redirectDetail/$1/$2');

// Route xử lý chuyển hướng short link (đặt cuối cùng)
$routes->get('(:segment)', [App\Controllers\ShortUrlController::class, 'redirectLink']);
