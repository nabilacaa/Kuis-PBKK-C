<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public Routes
$routes->get('/', 'HomeController::index', ['as' => 'home']);
$routes->get('events', 'EventController::index', ['as' => 'events.index']);
$routes->get('events/(:segment)', 'EventController::show/$1', ['as' => 'events.show']);

// Authentication Routes
$routes->get('login', 'AuthController::login', ['as' => 'login']);
$routes->post('auth/login', 'AuthController::processLogin');
$routes->get('register', 'AuthController::register', ['as' => 'register']);
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('logout', 'AuthController::logout', ['as' => 'logout']);
$routes->get('forgot-password', 'AuthController::forgotPassword');
$routes->post('forgot-password', 'AuthController::processForgotPassword');

// Customer Routes
$routes->group('customer', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'CustomerController::index', ['as' => 'customer.dashboard']);
    $routes->get('profile', 'CustomerController::profile', ['as' => 'customer.profile']);
    $routes->post('profile', 'CustomerController::updateProfile');

    $routes->get('bookings', 'BookingController::index', ['as' => 'customer.bookings']);
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');

    $routes->post('payments', 'PaymentController::store');
    $routes->post('payments/(:segment)/simulate', 'PaymentController::simulatePay/$1');

    $routes->get('tickets', 'ETicketController::index', ['as' => 'customer.tickets']);
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::downloadPdf/$1');
});

// Ticket Officer Routes
$routes->group('officer', ['filter' => 'role:officer,admin,organizer'], static function (RouteCollection $routes): void {
    $routes->get('checkin', 'ValidationController::index', ['as' => 'officer.checkin']);
    $routes->post('checkin/scan', 'ValidationController::scan');
});

// Admin & Organizer Management Routes
$routes->group('admin', ['filter' => 'role:admin,organizer'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'DashboardController::admin', ['as' => 'admin.dashboard']);

    // Event Categories
    $routes->get('categories', 'EventController::categories');
    $routes->post('categories', 'EventController::storeCategory');
    $routes->post('categories/(:num)/delete', 'EventController::deleteCategory/$1');

    // Events CRUD (mendukung method RESTful dan POST fallback)
    $routes->get('events', 'EventController::adminIndex', ['as' => 'admin.events']);
    $routes->get('events/create', 'EventController::create');
    $routes->post('events', 'EventController::store');
    $routes->get('events/(:num)/edit', 'EventController::edit/$1');
    $routes->put('events/(:num)', 'EventController::update/$1');
    $routes->post('events/(:num)/update', 'EventController::update/$1');
    $routes->delete('events/(:num)', 'EventController::delete/$1');
    $routes->post('events/(:num)/delete', 'EventController::delete/$1');

    // Ticket Categories per Event
    $routes->get('events/(:num)/tickets', 'TicketController::index/$1');
    $routes->post('events/(:num)/tickets', 'TicketController::store/$1');
    $routes->post('tickets/(:num)/toggle', 'TicketController::toggle/$1');

    // Bookings, Payments, E-Tickets, Check-in, Reports
    $routes->get('bookings', 'BookingController::adminIndex');
    $routes->get('payments', 'PaymentController::index');
    $routes->post('payments/(:num)/verify', 'PaymentController::verify/$1');
    $routes->get('tickets', 'ETicketController::adminIndex');
    $routes->get('checkin', 'ValidationController::index');
    $routes->post('checkin/scan', 'ValidationController::scan');
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/csv', 'ReportController::exportCsv');
    $routes->get('reports/pdf', 'ReportController::exportPdf');
});

// Super Admin Only Routes (User Management)
$routes->group('admin', ['filter' => 'role:admin'], static function (RouteCollection $routes): void {
    $routes->get('users', 'UserController::index');
    $routes->post('users', 'UserController::store');
    $routes->post('users/(:num)/toggle', 'UserController::toggleStatus/$1');
    $routes->post('users/(:num)/delete', 'UserController::delete/$1');
});

// Payment Gateway Webhook (tanpa session login, verifikasi HMAC signature)
$routes->post('webhooks/payment', 'PaymentController::webhook');
