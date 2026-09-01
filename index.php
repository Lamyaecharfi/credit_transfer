<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/TransferRequestController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/CommitteeController.php';
require_once __DIR__ . '/controllers/SmeController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/ProfileController.php';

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

    case 'verify-email':
        (new AuthController())->verifyEmail();
        break;

    case 'resend-verification':
        (new AuthController())->resendVerification();
        break;

    case 'dashboard':
        (new DashboardController())->show();
        break;

    case 'student-notifications':
        (new DashboardController())->notifications();
        break;

    case 'menu':
        requireRole(['student', 'admin', 'committee', 'sme']);
        require __DIR__ . '/views/menu.php';
        break;

    case 'profile':
        (new ProfileController())->show();
        break;

    case 'request':
        (new TransferRequestController())->showForm();
        break;

    case 'my-requests':
        (new TransferRequestController())->myRequests();
        break;
    case 'my-request-detail':
    (new TransferRequestController())->requestDetail();
        break;
    case 'admin-institutions':
        (new AdminController())->institutions();
        break;

    case 'admin-institution-edit':
        (new AdminController())->editInstitution();
        break;

    case 'admin-institution-delete':
        (new AdminController())->deleteInstitution();
        break;

    case 'admin-programs':
        (new AdminController())->programs();
        break;

    case 'admin-program-delete':
        (new AdminController())->deleteProgram();
        break;

    case 'admin-course-import-review':
        (new AdminController())->courseImportReview();
        break;

    case 'admin-program-edit':
        (new AdminController())->editProgram();
        break;

    case 'admin-courses':
        (new AdminController())->courses();
        break;

    case 'admin-course-delete':
        (new AdminController())->deleteCourse();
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

    case 'committee-extraction-queue':
        (new CommitteeController())->extractionQueue();
        break;

    case 'committee-extraction-review':
        (new CommitteeController())->extractionReview();
        break;

    case 'committee-request':
        (new CommitteeController())->requestDetail();
        break;

    case 'committee-my-subjects':
        (new CommitteeController())->mySubjects();
        break;

    case 'committee-notifications':
        (new CommitteeController())->notifications();
        break;

    case 'admin-sme-assignments':
        (new AdminController())->smeAssignments();
        break;

    case 'admin-departments':
        (new AdminController())->departments();
        break;

    case 'admin-department-program-unassign':
        (new AdminController())->unassignProgramDepartment();
        break;

    case 'admin-committee-assignments':
        (new AdminController())->committeeAssignments();
        break;

    case 'admin-committee-assignment-delete':
        (new AdminController())->deleteCommitteeAssignment();
        break;

    case 'admin-students':
        (new AdminController())->students();
        break;

    case 'admin-completed-requests':
        (new AdminController())->completedRequests();
        break;
    case 'admin-history':
        (new AdminController())->history();
        break;
    case 'admin-pending-sitewide':
        (new AdminController())->pendingSitewide();
        break;
 
    case 'committee-history':
        (new CommitteeController())->history();
        break;
    case 'admin-sme-accounts':
        (new AdminController())->smeAccounts();
        break;
    case 'admin-committee-accounts':
        (new AdminController())->committeeAccounts();
        break;
    case 'admin-sme-assignment-delete':
        (new AdminController())->deleteSmeAssignment();
        break;

    case 'sme-dashboard':
        (new SmeController())->overview();
        break;

    case 'sme-programme':
        (new SmeController())->programmeRequests();
        break;

    case 'sme-my-mappings':
        (new SmeController())->myMappings();
        break;

    case 'sme-my-mappings-programme':
        (new SmeController())->myMappingsProgramme();
        break;

    case 'sme-notifications':
        (new SmeController())->notifications();
        break;

    case 'sme-request':
        (new SmeController())->requestDetail();
        break;

    case 'sme-history':
        (new SmeController())->history();
        break;
    case 'admin-sme-account-delete':
    (new AdminController())->deleteSmeAccount();
        break;

    case 'admin-committee-account-delete':
    (new AdminController())->deleteCommitteeAccount();
        break;

    default:
        http_response_code(404);
        echo 'Page not found.';
        break;
        
}
