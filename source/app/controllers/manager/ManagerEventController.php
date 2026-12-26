<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\EventRepository;
use App\Services\DeadlineService;
use App\Services\EventService;
use App\Services\MediaImportService;

final class ManagerEventController extends Controller
{
    public function index(): void
    {
        (new DeadlineService())->releaseExpiredTasks(2);
        $repo = new EventRepository();

        $this->render('manager/events', [
            'pageTitle'   => 'Quản lý sự kiện – Mingu',
            'events'      => $repo->listEvents(),
            'attendances' => $repo->listAttendancesForManager(),
        ], 'app');
    }



    public function save(): void
    {
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
        $media = (new MediaImportService())->resolveMediaInput(
            isset($_FILES['image']) && is_array($_FILES['image']) ? $_FILES['image'] : null,
            (string) ($_POST['image_url'] ?? ''),
            'events',
            false
        );
        if (!$media['ok']) {
            self::flash('danger', (string) ($media['error'] ?? 'Không thể đính kèm ảnh sự kiện.'));
            $this->redirect('/quan-ly/su-kien');
            return;
        }

        $res = (new EventService())->saveEvent($id, (int) Auth::id(), $_POST, $media['file_url'] ?? null);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã lưu sự kiện (trạng thái Sắp diễn ra).' : ($res['error'] ?? 'Lỗi lưu sự kiện.'));
        $this->redirect('/quan-ly/su-kien');
    }



    public function updateStatus(string $id): void
    {
        $status = (string) ($_POST['status'] ?? '');
        $res = (new EventService())->updateStatus((int) $id, $status);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã cập nhật trạng thái sự kiện.' : ($res['error'] ?? 'Không thể đổi trạng thái.'));
        $this->redirect('/quan-ly/su-kien');
    }



    public function cancel(string $id): void
    {
        $res = (new EventService())->cancelEvent((int) $id);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã hủy sự kiện và gửi thông báo cho tất cả sinh viên đã đăng ký.' : ($res['error'] ?? 'Không thể hủy sự kiện.'));
        $this->redirect('/quan-ly/su-kien');
    }



    public function reviewAttendance(string $id): void
    {
        $present = ($_POST['result'] ?? '') === 'PRESENT';
        $res = (new EventService())->reviewAttendance((int) $id, (int) Auth::id(), $present);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($present ? 'Đã duyệt có mặt và cộng điểm rèn luyện.' : 'Đã ghi nhận vắng mặt.') : ($res['error'] ?? 'Lỗi xử lý điểm danh.'));
        $this->redirect('/quan-ly/su-kien');
    }
}
