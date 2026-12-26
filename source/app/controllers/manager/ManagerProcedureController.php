<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\ProcedureRepository;
use App\Services\DeadlineService;
use App\Services\ProcedureService;
use RuntimeException;

final class ManagerProcedureController extends Controller
{
    public function index(): void
    {
        $deadline = new DeadlineService();
        $deadline->releaseExpiredTasks(2);
        $deadline->cancelExpiredProcedureRequests();

        $status = trim((string) ($_GET['status'] ?? ''));
        $repo = new ProcedureRepository();

        $this->render('manager/procedures', [
            'pageTitle'  => 'Quản lý thủ tục & Biểu mẫu – Mingu',
            'procedures' => $repo->listProcedures('', '', false),
            'requests'   => $repo->listRequestsForManager($status),
            'status'     => $status,
        ], 'app');
    }



    public function save(): void
    {
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
        $formUrl = null;

        if (isset($_FILES['form_file']) && is_array($_FILES['form_file']) && (int) ($_FILES['form_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $formUrl = Uploader::store(
                    $_FILES['form_file'],
                    'procedure_forms',
                    Uploader::DOC_TYPES,
                    (int) app_config('upload.max_bytes', 5242880)
                );
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/quan-ly/thu-tuc');
                return;
            }
        }

        $res = (new ProcedureService())->saveProcedure($id, (int) Auth::id(), $_POST, $formUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã lưu thông tin thủ tục.' : ($res['error'] ?? 'Lỗi lưu thủ tục.'));
        $this->redirect('/quan-ly/thu-tuc');
    }



    public function process(string $id): void
    {
        $action = (string) ($_POST['action'] ?? '');
        $reason = (string) ($_POST['reject_reason'] ?? '');
        $res = (new ProcedureService())->processRequest((int) $id, (int) Auth::id(), $action, $reason);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã cập nhật trạng thái yêu cầu thủ tục.' : ($res['error'] ?? 'Không thể xử lý yêu cầu.'));
        $this->redirect('/quan-ly/thu-tuc');
    }
}
