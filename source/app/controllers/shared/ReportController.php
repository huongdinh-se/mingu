<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\ReportRepository;
use App\Services\ReportService;
use RuntimeException;

final class ReportController extends Controller
{
    public function studentIndex(): void
    {
        $repo = new ReportRepository();
        $this->render('student/reports', [
            'pageTitle'     => 'Báo cáo vi phạm – Mingu',
            'reports'       => $repo->listByReporter((int) Auth::id()),
            'targetOptions' => $repo->listReportableTargets(),
        ], 'app');
    }



    public function submit(): void
    {
        $fileUrl = null;
        if (isset($_FILES['attachment']) && is_array($_FILES['attachment']) && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $fileUrl = Uploader::store($_FILES['attachment'], 'reports', Uploader::DOC_TYPES, (int) app_config('upload.max_bytes', 5242880));
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/sinh-vien/bao-cao');
                return;
            }
        }
        $res = (new ReportService())->submitReport((int) Auth::id(), $_POST, $fileUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi báo cáo vi phạm. Quản trị viên sẽ xem xét sớm nhất.' : ($res['error'] ?? 'Lỗi gửi báo cáo.'));
        $this->redirect('/sinh-vien/bao-cao');
    }



    public function cancel(string $id): void
    {
        $res = (new ReportService())->cancelReport((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã hủy báo cáo.' : ($res['error'] ?? 'Không thể hủy báo cáo.'));
        $this->redirect('/sinh-vien/bao-cao');
    }



    public function adminIndex(): void
    {
        $status = trim((string) ($_GET['status'] ?? ''));
        $field = trim((string) ($_GET['field'] ?? ''));

        $this->render('admin/reports', [
            'pageTitle' => 'Xử lý báo cáo – Mingu',
            'reports'   => (new ReportRepository())->listForAdmin($status, $field),
            'filters'   => ['status' => $status, 'field' => $field],
        ], 'app');
    }



    public function adminHandle(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $postAction = ($_POST['post_action'] ?? 'HIDE') === 'DELETE' ? 'DELETE' : 'HIDE';
        $res = (new ReportService())->handleReport((int) $id, (int) Auth::id(), $approve, $postAction);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($approve ? 'Đã duyệt báo cáo và xử lý đối tượng vi phạm.' : 'Đã từ chối báo cáo.') : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-tri/bao-cao');
    }
}
