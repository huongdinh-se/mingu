<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\LibraryRepository;
use App\Services\DeadlineService;
use App\Services\LibraryService;
use App\Services\MediaImportService;
use RuntimeException;

final class ManagerLibraryController extends Controller
{
    public function index(): void
    {
        $deadline = new DeadlineService();
        $deadline->releaseExpiredTasks(2);
        $deadline->updateOverdueBorrowSlips();
        $deadline->expireElectronicBorrowRequests(2);

        $repo = new LibraryRepository();
        $this->render('manager/library', [
            'pageTitle'     => 'Quản lý thư viện – Mingu',
            'materials'     => $repo->listMaterials(),
            'borrowSlips'   => $repo->listBorrowSlipsForManager(),
            'ebookRequests' => $repo->listEbookRequestsForManager(),
            'contributions' => $repo->listContributionsForManager(),
        ], 'app');
    }



    public function createMaterial(): void
    {
        $cover = (new MediaImportService())->resolveMediaInput(
            isset($_FILES['cover_image']) && is_array($_FILES['cover_image']) ? $_FILES['cover_image'] : null,
            (string) ($_POST['cover_image_url'] ?? ''),
            'library_covers',
            false
        );
        if (!$cover['ok']) {
            self::flash('danger', (string) ($cover['error'] ?? 'Không thể đính kèm ảnh bìa.'));
            $this->redirect('/quan-ly/thu-vien');
            return;
        }
        $coverUrl = $cover['file_url'] ?? null;

        try {
            $fileUrl = null;
            if (isset($_FILES['file']) && is_array($_FILES['file']) && (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $fileUrl = Uploader::store($_FILES['file'], 'library_ebooks', Uploader::DOC_TYPES, (int) app_config('upload.max_bytes', 5242880));
            }
        } catch (RuntimeException $e) {
            self::flash('danger', $e->getMessage());
            $this->redirect('/quan-ly/thu-vien');
            return;
        }

        $res = (new LibraryService())->createMaterial($_POST, $coverUrl, $fileUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã thêm tài liệu vào thư viện.' : ($res['error'] ?? 'Lỗi thêm tài liệu.'));
        $this->redirect('/quan-ly/thu-vien');
    }



    public function reviewBorrowSlip(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $res = (new LibraryService())->reviewBorrowSlip((int) $id, (int) Auth::id(), $approve);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($approve ? 'Đã duyệt phiếu mượn.' : 'Đã từ chối và hoàn lại số bản sách.') : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/thu-vien');
    }



    public function createReturnSlip(string $id): void
    {
        $items = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
        $res = (new LibraryService())->createReturnSlip((int) $id, (int) Auth::id(), $items);
        $msg = 'Đã lập phiếu trả sách.';
        if ($res['ok'] && !empty($res['invoice_id'])) {
            $msg .= ' Đã tạo hóa đơn phạt thư viện #' . $res['invoice_id'] . '.';
        }
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? $msg : ($res['error'] ?? 'Lỗi lập phiếu trả.'));
        $this->redirect('/quan-ly/thu-vien');
    }



    public function reviewEbookRequest(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $res = (new LibraryService())->reviewEbookRequest((int) $id, (int) Auth::id(), $approve);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($approve ? 'Đã duyệt yêu cầu mượn tài liệu điện tử.' : 'Đã từ chối yêu cầu.') : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/thu-vien');
    }



    public function reviewContribution(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $res = (new LibraryService())->reviewContribution((int) $id, (int) Auth::id(), $approve);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($approve ? 'Đã duyệt và đăng tài liệu đóng góp.' : 'Đã từ chối đóng góp.') : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/thu-vien');
    }
}
