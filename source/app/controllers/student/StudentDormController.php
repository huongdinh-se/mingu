<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\DormRepository;
use App\Repositories\FinanceRepository;
use App\Services\DeadlineService;
use App\Services\DormService;
use RuntimeException;

final class StudentDormController extends Controller
{
    public function index(): void
    {
        $deadline = new DeadlineService();
        $deadline->cancelExpiredDormRegistrations();
        $deadline->cutOverdueDormUtilities();

        $studentId = (int) Auth::id();
        $repo = new DormRepository();

        $this->render('student/dorm', [
            'pageTitle'      => 'Ký túc xá – Mingu',
            'prices'         => $repo->listRoomPrices(),
            'rooms'          => $repo->listRooms(),
            'registrations'  => $repo->listRegistrationsByStudent($studentId),
            'residence'      => $repo->findActiveResidenceByStudent($studentId),
            'changeRequests' => $repo->listChangeRequestsByStudent($studentId),
            'hasRoomDebt'    => (new FinanceRepository())->hasUnpaidInvoice($studentId, 'DORM_ROOM'),
        ], 'app');
    }



    public function register(): void
    {
        $res = (new DormService())->registerResidence(
            (int) Auth::id(),
            (int) ($_POST['room_price_id'] ?? 0),
            (string) ($_POST['term'] ?? ''),
            (string) ($_POST['start_date'] ?? '')
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi đăng ký lưu trú (tính trọn kỳ 5 tháng). Vui lòng chờ quản lý xét duyệt.' : ($res['error'] ?? 'Không thể đăng ký.'));
        $this->redirect('/sinh-vien/ky-tuc-xa');
    }



    public function uploadSupplement(string $id): void
    {
        if (!isset($_FILES['supplement_file']) || !is_array($_FILES['supplement_file'])) {
            self::flash('danger', 'Vui lòng chọn tệp bổ sung.');
            $this->redirect('/sinh-vien/ky-tuc-xa');
            return;
        }
        try {
            $url = Uploader::store($_FILES['supplement_file'], 'dorm_supplements', Uploader::DOC_TYPES, (int) app_config('upload.max_bytes', 5242880));
        } catch (RuntimeException $e) {
            self::flash('danger', $e->getMessage());
            $this->redirect('/sinh-vien/ky-tuc-xa');
            return;
        }
        $res = (new DormService())->uploadSupplement((int) $id, (int) Auth::id(), $url);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã bổ sung giấy tờ thành công.' : ($res['error'] ?? 'Lỗi tải giấy tờ.'));
        $this->redirect('/sinh-vien/ky-tuc-xa');
    }



    public function cancelRegistration(string $id): void
    {
        $res = (new DormService())->cancelRegistrationByStudent((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã hủy đăng ký lưu trú (và hoàn đủ tiền phòng nếu đã thanh toán).' : ($res['error'] ?? 'Không thể hủy đăng ký.'));
        $this->redirect('/sinh-vien/ky-tuc-xa');
    }



    public function submitChangeRequest(): void
    {
        $res = (new DormService())->submitChangeRequest(
            (int) Auth::id(),
            (int) ($_POST['residence_id'] ?? 0),
            (string) ($_POST['change_type'] ?? ''),
            !empty($_POST['new_end_date']) ? (string) $_POST['new_end_date'] : null
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi yêu cầu thay đổi lưu trú.' : ($res['error'] ?? 'Không thể gửi yêu cầu.'));
        $this->redirect('/sinh-vien/ky-tuc-xa');
    }
}
