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

final class StudentProcedureController extends Controller
{
    public function index(): void
    {
        (new DeadlineService())->cancelExpiredProcedureRequests();

        $search = trim((string) ($_GET['q'] ?? ''));
        $type = trim((string) ($_GET['type'] ?? ''));
        $repo = new ProcedureRepository();

        $this->render('student/procedures', [
            'pageTitle'  => 'Hồ sơ thủ tục – Mingu',
            'procedures' => $repo->listProcedures($search, $type, false),
            'types'      => $repo->listDistinctTypes(),
            'requests'   => $repo->listRequestsByStudent((int) Auth::id()),
            'filters'    => ['q' => $search, 'type' => $type],
        ], 'app');
    }



    public function showSubmit(string $id): void
    {
        $repo = new ProcedureRepository();
        $proc = $repo->findProcedureById((int) $id);
        if ($proc === null) {
            self::renderStaticError(404, 'Không tìm thấy thủ tục.');
            return;
        }

        $this->render('student/procedure_submit', [
            'pageTitle' => 'Gửi yêu cầu: ' . $proc['name'] . ' – Mingu',
            'procedure' => $proc,
            'error'     => null,
        ], 'app');
    }



    public function submit(string $id): void
    {
        $attachmentUrl = null;
        if (isset($_FILES['attachment']) && is_array($_FILES['attachment']) && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $attachmentUrl = Uploader::store(
                    $_FILES['attachment'],
                    'procedures',
                    Uploader::DOC_TYPES,
                    (int) app_config('upload.max_bytes', 5242880)
                );
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/sinh-vien/thu-tuc/' . (int) $id);
                return;
            }
        }

        $res = (new ProcedureService())->submitRequest((int) $id, (int) Auth::id(), (string) ($_POST['content'] ?? ''), $attachmentUrl);
        if (!$res['ok']) {
            self::flash('danger', $res['error'] ?? 'Không thể gửi yêu cầu.');
            $this->redirect('/sinh-vien/thu-tuc/' . (int) $id);
            return;
        }

        if (!empty($res['invoice_id'])) {
            self::flash('warning', 'Đã gửi yêu cầu thủ tục và tạo hóa đơn lệ phí. Vui lòng thanh toán để yêu cầu được chuyển cho quản lý xử lý.');
        } else {
            self::flash('success', 'Đã gửi yêu cầu thủ tục thành công.');
        }
        $this->redirect('/sinh-vien/thu-tuc');
    }



    public function cancel(string $id): void
    {
        $res = (new ProcedureService())->cancelRequestByStudent((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã hủy yêu cầu thủ tục (và hoàn lệ phí vào ví nếu đã thanh toán).' : ($res['error'] ?? 'Không thể hủy yêu cầu.'));
        $this->redirect('/sinh-vien/thu-tuc');
    }
}
