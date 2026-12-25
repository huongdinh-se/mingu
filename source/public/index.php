<?php
declare(strict_types=1);

/**
 * Mingu - Hệ thống Quản lý Dịch vụ Sinh viên VKU
 * Single Front Controller (PHP 8.3/8.4, InfinityFree open_basedir compatible).
 */

define('MINGU_APP', true);
define('APP_ROOT', dirname(__DIR__));

// Simple PSR-4-style autoloader (no Composer required)
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $parts = explode('\\', $relative);
    $fileName = array_pop($parts);
    $dirParts = array_map('strtolower', $parts);
    $path = APP_ROOT . '/app/' . ($dirParts ? implode('/', $dirParts) . '/' : '') . $fileName . '.php';

    if (is_file($path)) {
        require $path;
    }
});

require APP_ROOT . '/app/core/Helpers.php';

use App\Controllers\AdminAccountController;
use App\Controllers\AiController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ManagerDisputeController;
use App\Controllers\ManagerDormController;
use App\Controllers\ManagerEventController;
use App\Controllers\ManagerFinanceController;
use App\Controllers\ManagerLibraryController;
use App\Controllers\ManagerProcedureController;
use App\Controllers\NotificationController;
use App\Controllers\ProfileController;
use App\Controllers\PublicController;
use App\Controllers\ReportController;
use App\Controllers\StudentCommunityController;
use App\Controllers\StudentDormController;
use App\Controllers\StudentEventController;
use App\Controllers\StudentFinanceController;
use App\Controllers\StudentLibraryController;
use App\Controllers\StudentMarketController;
use App\Controllers\StudentProcedureController;
use App\Controllers\TaskController;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Env;
use App\Core\Middleware;
use App\Core\Router;

// Load environment variables (never exposed publicly)
Env::load(APP_ROOT . '/.env', APP_ROOT . '/app/config/env.local.php');
$GLOBALS['mingu_config'] = require APP_ROOT . '/app/config/config.php';

date_default_timezone_set((string) app_config('app.timezone', 'Asia/Ho_Chi_Minh'));

// Error reporting according to APP_DEBUG
$debug = (bool) app_config('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
$logDir = (string) app_config('storage.logs_dir', APP_ROOT . '/storage/logs');
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/php_errors.log');
}

// Configure DB singleton (lazy connection: connects only when queried)
Database::configure((array) app_config('db', []));

// Secure session bootstrap
Auth::startSession(
    (string) app_config('session.name', 'MINGUSESSID'),
    (int) app_config('session.lifetime', 7200)
);

// Initialize Router
$router = new Router();

// Public & Auth routes
$router->get('/', [PublicController::class, 'landing']);
$router->get('/gioi-thieu', [PublicController::class, 'landing']);

$router->get('/dang-nhap', [AuthController::class, 'showLogin'], [Middleware::guestOnly()]);
$router->post('/dang-nhap', [AuthController::class, 'handleLogin'], [Middleware::guestOnly(), Middleware::requireCsrf()]);

$router->get('/dang-ky', [AuthController::class, 'showRegister'], [Middleware::guestOnly()]);
$router->post('/dang-ky', [AuthController::class, 'handleRegister'], [Middleware::guestOnly(), Middleware::requireCsrf()]);

$router->post('/dang-xuat', [AuthController::class, 'handleLogout'], [Middleware::requireAuth(), Middleware::requireCsrf()]);

// Student core & finance routes
$router->get('/sinh-vien/tong-quan', [DashboardController::class, 'student'], [Middleware::requireRole(['STUDENT'])]);
$router->get('/sinh-vien/ho-so', [ProfileController::class, 'show'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/ho-so', [ProfileController::class, 'update'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->get('/sinh-vien/thong-bao', [NotificationController::class, 'index'], [Middleware::requireRole(['STUDENT'])]);
$router->get('/sinh-vien/vi', [StudentFinanceController::class, 'wallet'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/vi/nap-tien', [StudentFinanceController::class, 'submitTopUp'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/vi/rut-tien', [StudentFinanceController::class, 'submitWithdrawal'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/vi/xac-nhan-chuyen/{id}', [StudentFinanceController::class, 'confirmTransfer'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->get('/sinh-vien/hoa-don', [StudentFinanceController::class, 'invoices'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/hoa-don/{id}/thanh-toan', [StudentFinanceController::class, 'payInvoice'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

// Student Procedures
$router->get('/sinh-vien/thu-tuc', [StudentProcedureController::class, 'index'], [Middleware::requireRole(['STUDENT'])]);
$router->get('/sinh-vien/thu-tuc/{id}', [StudentProcedureController::class, 'showSubmit'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/thu-tuc/{id}', [StudentProcedureController::class, 'submit'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/thu-tuc/yeu-cau/{id}/huy', [StudentProcedureController::class, 'cancel'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

// Student Events
$router->get('/sinh-vien/su-kien', [StudentEventController::class, 'index'], [Middleware::requireRole(['STUDENT'])]);
$router->get('/sinh-vien/su-kien/{id}', [StudentEventController::class, 'detail'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/su-kien/{id}/dang-ky', [StudentEventController::class, 'register'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/su-kien/{id}/huy-dang-ky', [StudentEventController::class, 'cancelRegistration'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/su-kien/{id}/diem-danh', [StudentEventController::class, 'checkIn'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/su-kien/{id}/danh-gia', [StudentEventController::class, 'review'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

// Student Library
$router->get('/sinh-vien/thu-vien', [StudentLibraryController::class, 'index'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/thu-vien/phieu-muon', [StudentLibraryController::class, 'createBorrowSlip'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/thu-vien/phieu-muon/{id}/huy', [StudentLibraryController::class, 'cancelBorrowSlip'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/thu-vien/dong-gop', [StudentLibraryController::class, 'contribute'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->get('/sinh-vien/thu-vien/{id}', [StudentLibraryController::class, 'detail'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/thu-vien/{id}/muon-dien-tu', [StudentLibraryController::class, 'requestEbook'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/thu-vien/{id}/danh-gia', [StudentLibraryController::class, 'review'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

// Student Dormitory
$router->get('/sinh-vien/ky-tuc-xa', [StudentDormController::class, 'index'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/ky-tuc-xa/dang-ky', [StudentDormController::class, 'register'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/ky-tuc-xa/dang-ky/{id}/bo-sung', [StudentDormController::class, 'uploadSupplement'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/ky-tuc-xa/dang-ky/{id}/huy', [StudentDormController::class, 'cancelRegistration'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/ky-tuc-xa/thay-doi', [StudentDormController::class, 'submitChangeRequest'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

// Student Community & Chat
$router->get('/sinh-vien/cong-dong', [StudentCommunityController::class, 'feed'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/cong-dong/bai-viet', [StudentCommunityController::class, 'createPost'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/cong-dong/bai-viet/{id}/trang-thai', [StudentCommunityController::class, 'setPostStatus'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/cong-dong/bai-viet/{id}/thich', [StudentCommunityController::class, 'toggleLike'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/cong-dong/bai-viet/{id}/luu', [StudentCommunityController::class, 'toggleSave'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/cong-dong/bai-viet/{id}/binh-luan', [StudentCommunityController::class, 'addComment'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

$router->get('/sinh-vien/tro-chuyen', [StudentCommunityController::class, 'chat'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/ban-be/gui', [StudentCommunityController::class, 'sendFriendRequest'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/ban-be/{id}/phan-hoi', [StudentCommunityController::class, 'respondFriendRequest'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/tro-chuyen/ca-nhan', [StudentCommunityController::class, 'startDirectChat'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/tro-chuyen/nhom', [StudentCommunityController::class, 'createGroup'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/tro-chuyen/{id}/gui', [StudentCommunityController::class, 'sendMessage'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/tro-chuyen/tin-nhan/{id}/thu-hoi', [StudentCommunityController::class, 'recallMessage'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/tro-chuyen/{id}/roi-nhom', [StudentCommunityController::class, 'leaveGroup'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

// Student Marketplace
$router->get('/sinh-vien/mua-ban', [StudentMarketController::class, 'index'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/mua-ban/san-pham', [StudentMarketController::class, 'createProduct'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/mua-ban/san-pham/{id}/an-hien', [StudentMarketController::class, 'toggleProductHidden'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->get('/sinh-vien/mua-ban/gio-hang', [StudentMarketController::class, 'cartAndOrders'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/mua-ban/gio-hang/them', [StudentMarketController::class, 'addToCart'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/mua-ban/gio-hang/{id}/xoa', [StudentMarketController::class, 'removeFromCart'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/mua-ban/dat-hang', [StudentMarketController::class, 'checkout'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/mua-ban/don-mua/{id}/huy', [StudentMarketController::class, 'buyerCancel'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/mua-ban/don-mua/{id}/xac-nhan', [StudentMarketController::class, 'confirmReceived'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/mua-ban/don-mua/{id}/tranh-chap', [StudentMarketController::class, 'openDispute'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/mua-ban/don-mua/{id}/danh-gia', [StudentMarketController::class, 'reviewProduct'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->get('/sinh-vien/mua-ban/don-ban', [StudentMarketController::class, 'sellerOrders'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/mua-ban/don-ban/{id}/xu-ly', [StudentMarketController::class, 'sellerAction'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/mua-ban/yeu-cau-huy/{id}/phan-hoi', [StudentMarketController::class, 'respondCancelRequest'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

// Student Reports
$router->get('/sinh-vien/bao-cao', [ReportController::class, 'studentIndex'], [Middleware::requireRole(['STUDENT'])]);
$router->post('/sinh-vien/bao-cao', [ReportController::class, 'submit'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);
$router->post('/sinh-vien/bao-cao/{id}/huy', [ReportController::class, 'cancel'], [Middleware::requireRole(['STUDENT']), Middleware::requireCsrf()]);

// Shared AI Assistant JSON endpoints (Auth + CSRF required)
$router->post('/api/ai/chat', [AiController::class, 'chat'], [Middleware::requireAuth(true), Middleware::requireCsrf(true)]);
$router->post('/api/ai/reset', [AiController::class, 'reset'], [Middleware::requireAuth(true), Middleware::requireCsrf(true)]);

// Manager core routes
$router->get('/quan-ly/tong-quan', [DashboardController::class, 'manager'], [Middleware::requireRole(['MANAGER'])]);
$router->get('/quan-ly/ho-so', [ProfileController::class, 'show'], [Middleware::requireRole(['MANAGER'])]);
$router->post('/quan-ly/ho-so', [ProfileController::class, 'update'], [Middleware::requireRole(['MANAGER']), Middleware::requireCsrf()]);
$router->get('/quan-ly/viec-chung', [TaskController::class, 'managerQueue'], [Middleware::requireRole(['MANAGER'])]);
$router->post('/quan-ly/viec-chung/{id}/nhan', [TaskController::class, 'claim'], [Middleware::requireRole(['MANAGER']), Middleware::requireCsrf()]);
$router->get('/quan-ly/thong-bao', [NotificationController::class, 'index'], [Middleware::requireRole(['MANAGER'])]);

// Finance Manager routes (strictly FINANCE field only)
$router->get('/quan-ly/tai-chinh', [ManagerFinanceController::class, 'index'], [Middleware::requireManagerField('FINANCE')]);
$router->post('/quan-ly/tai-chinh/nap-tien/{id}/duyet', [ManagerFinanceController::class, 'reviewTopUp'], [Middleware::requireManagerField('FINANCE'), Middleware::requireCsrf()]);
$router->post('/quan-ly/tai-chinh/rut-tien/{id}/duyet', [ManagerFinanceController::class, 'reviewWithdrawal'], [Middleware::requireManagerField('FINANCE'), Middleware::requireCsrf()]);
$router->post('/quan-ly/tai-chinh/quy/yeu-cau', [ManagerFinanceController::class, 'createFundRequest'], [Middleware::requireManagerField('FINANCE'), Middleware::requireCsrf()]);
$router->post('/quan-ly/tai-chinh/quy/{id}/duyet', [ManagerFinanceController::class, 'reviewFundRequest'], [Middleware::requireManagerField('FINANCE'), Middleware::requireCsrf()]);
$router->post('/quan-ly/tai-chinh/quy/chuyen-sinh-vien', [ManagerFinanceController::class, 'transferToStudent'], [Middleware::requireManagerField('FINANCE'), Middleware::requireCsrf()]);

// Procedure Manager routes (strictly PROCEDURE field only)
$router->get('/quan-ly/thu-tuc', [ManagerProcedureController::class, 'index'], [Middleware::requireManagerField('PROCEDURE')]);
$router->post('/quan-ly/thu-tuc/luu', [ManagerProcedureController::class, 'save'], [Middleware::requireManagerField('PROCEDURE'), Middleware::requireCsrf()]);
$router->post('/quan-ly/thu-tuc/yeu-cau/{id}/xu-ly', [ManagerProcedureController::class, 'process'], [Middleware::requireManagerField('PROCEDURE'), Middleware::requireCsrf()]);

// Event Manager routes (strictly EVENT field only)
$router->get('/quan-ly/su-kien', [ManagerEventController::class, 'index'], [Middleware::requireManagerField('EVENT')]);
$router->post('/quan-ly/su-kien/luu', [ManagerEventController::class, 'save'], [Middleware::requireManagerField('EVENT'), Middleware::requireCsrf()]);
$router->post('/quan-ly/su-kien/{id}/trang-thai', [ManagerEventController::class, 'updateStatus'], [Middleware::requireManagerField('EVENT'), Middleware::requireCsrf()]);
$router->post('/quan-ly/su-kien/{id}/huy', [ManagerEventController::class, 'cancel'], [Middleware::requireManagerField('EVENT'), Middleware::requireCsrf()]);
$router->post('/quan-ly/su-kien/diem-danh/{id}/duyet', [ManagerEventController::class, 'reviewAttendance'], [Middleware::requireManagerField('EVENT'), Middleware::requireCsrf()]);

// Library Manager routes (strictly LIBRARY field only)
$router->get('/quan-ly/thu-vien', [ManagerLibraryController::class, 'index'], [Middleware::requireManagerField('LIBRARY')]);
$router->post('/quan-ly/thu-vien/tai-lieu', [ManagerLibraryController::class, 'createMaterial'], [Middleware::requireManagerField('LIBRARY'), Middleware::requireCsrf()]);
$router->post('/quan-ly/thu-vien/phieu-muon/{id}/duyet', [ManagerLibraryController::class, 'reviewBorrowSlip'], [Middleware::requireManagerField('LIBRARY'), Middleware::requireCsrf()]);
$router->post('/quan-ly/thu-vien/phieu-muon/{id}/tra', [ManagerLibraryController::class, 'createReturnSlip'], [Middleware::requireManagerField('LIBRARY'), Middleware::requireCsrf()]);
$router->post('/quan-ly/thu-vien/dien-tu/{id}/duyet', [ManagerLibraryController::class, 'reviewEbookRequest'], [Middleware::requireManagerField('LIBRARY'), Middleware::requireCsrf()]);
$router->post('/quan-ly/thu-vien/dong-gop/{id}/duyet', [ManagerLibraryController::class, 'reviewContribution'], [Middleware::requireManagerField('LIBRARY'), Middleware::requireCsrf()]);

// Dormitory Manager routes (strictly DORM field only)
$router->get('/quan-ly/ky-tuc-xa', [ManagerDormController::class, 'index'], [Middleware::requireManagerField('DORM')]);
$router->post('/quan-ly/ky-tuc-xa/khu', [ManagerDormController::class, 'createArea'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/toa', [ManagerDormController::class, 'createBuilding'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/tang', [ManagerDormController::class, 'createFloor'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/phong', [ManagerDormController::class, 'createRoom'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/giuong', [ManagerDormController::class, 'createBed'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/gia/{id}', [ManagerDormController::class, 'updatePrice'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/dang-ky/{id}/duyet', [ManagerDormController::class, 'reviewRegistration'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/dang-ky/{id}/xep-giuong', [ManagerDormController::class, 'assignBed'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/thay-doi/{id}/xu-ly', [ManagerDormController::class, 'processChangeRequest'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/phong/{id}/truong-phong', [ManagerDormController::class, 'assignRoomHead'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);
$router->post('/quan-ly/ky-tuc-xa/dien-nuoc', [ManagerDormController::class, 'issueUtilityInvoice'], [Middleware::requireManagerField('DORM'), Middleware::requireCsrf()]);

// Market Manager routes (strictly MARKET field only)
$router->get('/quan-ly/tranh-chap', [ManagerDisputeController::class, 'index'], [Middleware::requireManagerField('MARKET')]);
$router->post('/quan-ly/tranh-chap/{id}/giai-quyet', [ManagerDisputeController::class, 'resolve'], [Middleware::requireManagerField('MARKET'), Middleware::requireCsrf()]);

// Admin core routes
$router->get('/quan-tri/tong-quan', [DashboardController::class, 'admin'], [Middleware::requireRole(['ADMIN'])]);
$router->get('/quan-tri/ho-so', [ProfileController::class, 'show'], [Middleware::requireRole(['ADMIN'])]);
$router->post('/quan-tri/ho-so', [ProfileController::class, 'update'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);
$router->get('/quan-tri/thong-bao', [NotificationController::class, 'index'], [Middleware::requireRole(['ADMIN'])]);
$router->get('/quan-tri/thu-hoi-viec', [TaskController::class, 'adminReclaimList'], [Middleware::requireRole(['ADMIN'])]);
$router->post('/quan-tri/thu-hoi-viec/{id}', [TaskController::class, 'reclaim'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);

$router->get('/quan-tri/tai-khoan', [AdminAccountController::class, 'accounts'], [Middleware::requireRole(['ADMIN'])]);
$router->post('/quan-tri/tai-khoan/tao-quan-ly', [AdminAccountController::class, 'createManager'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);
$router->post('/quan-tri/tai-khoan/{id}/trang-thai', [AdminAccountController::class, 'toggleStatus'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);

$router->get('/quan-tri/hoc-vu', [AdminAccountController::class, 'academics'], [Middleware::requireRole(['ADMIN'])]);
$router->post('/quan-tri/hoc-vu/sinh-vien/{id}', [AdminAccountController::class, 'updateStudent'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);
$router->post('/quan-tri/hoc-vu/khoa', [AdminAccountController::class, 'saveFaculty'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);
$router->post('/quan-tri/hoc-vu/giang-vien', [AdminAccountController::class, 'saveAdvisor'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);
$router->post('/quan-tri/hoc-vu/lop', [AdminAccountController::class, 'saveClassRoom'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);

// Admin Reports
$router->get('/quan-tri/bao-cao', [ReportController::class, 'adminIndex'], [Middleware::requireRole(['ADMIN'])]);
$router->post('/quan-tri/bao-cao/{id}/xu-ly', [ReportController::class, 'adminHandle'], [Middleware::requireRole(['ADMIN']), Middleware::requireCsrf()]);

// 404 handler
$router->setNotFound(static function (): void {
    Controller::renderStaticError(404, 'Trang bạn đang tìm không tồn tại hoặc đã được di chuyển.');
});

// Global exception handler (never leak secrets/stack traces in production)
try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    error_log('[MINGU] Uncaught exception: ' . $e->getMessage());
    $msg = $debug ? $e->getMessage() : 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
    Controller::renderStaticError(500, $msg);
}
