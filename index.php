<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/TransferRequestController.php';
require_once __DIR__ . '/controllers/AdminController.php';

$action = $_GET['action'] ?? 'login';

switch ($action) {

    case 'login':
        (new AuthController())->login();
        break;

    case 'register':
        (new AuthController())->register();
        break;

    case 'logout':
        (new AuthController())->logout();
        break;

    case 'dashboard':
        requireRole(['student', 'admin', 'committee']);
        require __DIR__ . '/views/dashboard.php';
        break;

    case 'request':
        (new TransferRequestController())->showForm();
        break;

    case 'my-requests':
        (new TransferRequestController())->myRequests();
        break;

    case 'admin-institutions':
        (new AdminController())->institutions();
        break;

    case 'admin-programs':
        (new AdminController())->programs();
        break;

    case 'admin-courses':
        (new AdminController())->courses();
        break;

    default:
        http_response_code(404);
        echo 'Page not found.';
        break;
}
