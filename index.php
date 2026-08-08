<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/TransferRequestController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/CommitteeController.php';
require_once __DIR__ . '/controllers/SmeController.php';

$action = $_GET['action'] ?? 'login';

switch ($action) {

    case 'login':
        (new AuthController())->login();
        break;

    case 'register':
        (new AuthController())->register();
        break;

    case 'register-sme':
        (new AuthController())->registerSme();
        break;

    case 'logout':
        (new AuthController())->logout();
        break;

    case 'dashboard':
        requireRole(['student', 'admin', 'committee', 'sme']);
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

    case 'admin-course-edit':
        (new AdminController())->editCourseSyllabus();
        break;

    case 'committee-overview':
        (new CommitteeController())->overview();
        break;

    case 'committee-programme':
        (new CommitteeController())->programmeRequests();
        break;

    case 'committee-request':
        (new CommitteeController())->requestDetail();
        break;

    case 'admin-sme-assignments':
        (new AdminController())->smeAssignments();
        break;

    case 'sme-dashboard':
        (new SmeController())->overview();
        break;

    case 'sme-request':
        (new SmeController())->requestDetail();
        break;

    case 'sme-history':
        (new SmeController())->history();
        break;

    default:
        http_response_code(404);
        echo 'Page not found.';
        break;
}
