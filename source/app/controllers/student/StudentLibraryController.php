<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\FinanceRepository;
use App\Repositories\LibraryRepository;
use App\Services\DeadlineService;
use App\Services\LibraryService;
use App\Services\MediaImportService;
use RuntimeException;

final class StudentLibraryController extends Controller
{
    public function index(): void
    {
        $deadline = new DeadlineService();
        $deadline->updateOverdueBorrowSlips();
        $deadline->expireElectronicBorrowRequests(2);

        $search = trim((string) ($_GET['q'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));
        $language = trim((string) ($_GET['language'] ?? ''));
        $type = trim((string) ($_GET['type'] ?? ''));

        $studentId = (int) Auth::id();
        $repo = new LibraryRepository();
        $hasFine = (new FinanceRepository())->hasUnpaidInvoice($studentId, 'LIBRARY_FINE');

        $this->render('student/library', [
            'pageTitle'      => 'Thư viện – Mingu',
            'materials'      => $repo->listMaterials($search, $category, $language, $type),
            'availableBooks' => $repo->listAvailablePrintBooks(),
            'borrowSlips'    => $repo->listBorrowSlipsByStudent($studentId),
            'ebookRequests'  => $repo->listEbookRequestsByStudent($studentId),
            'contributions'  => $repo->listContributionsByStudent($studentId),
            'hasFine'        => $hasFine,
            'filters'        => ['q' => $search, 'category' => $category, 'language' => $language, 'type' => $type],
        ], 'app');
    }



    public function detail(string $id): void
    {
        $repo = new LibraryRepository();
        $material = $repo->findById((int) $id);
        if ($material === null) {
            self::renderStaticError(404, 'Không tìm thấy tài liệu.');
            return;
        }
        $studentId = (int) Auth::id();
        $hasAccess = $material['material_type'] === 'electronic'
            && ($material['access_type'] === 'FREE' || $repo->hasActiveEbookAccess($studentId, (int) $id));

        $this->render('student/library_detail', [
            'pageTitle' => $material['title'] . ' – Mingu',
            'material'  => $material,
            'reviews'   => $repo->listReviews((int) $id),
            'hasAccess' => $hasAccess,
            'hasFine'   => (new FinanceRepository())->hasUnpaidInvoice($studentId, 'LIBRARY_FINE'),
        ], 'app');
    }



    public function createBorrowSlip(): void
    {
        $ids = isset($_POST['material_ids']) && is_array($_POST['material_ids']) ? $_POST['material_ids'] : [];
        $dueDate = (string) ($_POST['due_date'] ?? '');
        $res = (new LibraryService())->createBorrowSlip((int) Auth::id(), $ids, $dueDate);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã tạo phiếu mượn sách in. Số bản đã được trừ tạm thời.' : ($res['error'] ?? 'Không thể tạo phiếu mượn.'));
        $this->redirect('/sinh-vien/thu-vien');
    }



    public function cancelBorrowSlip(string $id): void
    {
        $res = (new LibraryService())->cancelBorrowSlipByStudent((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã hủy phiếu mượn và hoàn lại số bản sách.' : ($res['error'] ?? 'Không thể hủy phiếu.'));
        $this->redirect('/sinh-vien/thu-vien');
    }



    public function requestEbook(string $id): void
    {
        $res = (new LibraryService())->requestEbook(
            (int) $id,
            (int) Auth::id(),
            (string) ($_POST['reason'] ?? ''),
            (int) ($_POST['borrow_days'] ?? 0)
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi yêu cầu mượn tài liệu điện tử.' : ($res['error'] ?? 'Không thể gửi yêu cầu.'));
        $this->redirect('/sinh-vien/thu-vien/' . (int) $id);
    }



    public function contribute(): void
    {
        if (!isset($_FILES['file']) || !is_array($_FILES['file']) || (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            self::flash('danger', 'Vui lòng tải tệp tài liệu đóng góp.');
            $this->redirect('/sinh-vien/thu-vien');
            return;
        }
        $cover = (new MediaImportService())->resolveMediaInput(
            isset($_FILES['cover_image']) && is_array($_FILES['cover_image']) ? $_FILES['cover_image'] : null,
            (string) ($_POST['cover_image_url'] ?? ''),
            'library_covers',
            false
        );
        if (!$cover['ok']) {
            self::flash('danger', (string) ($cover['error'] ?? 'Không thể đính kèm ảnh bìa.'));
            $this->redirect('/sinh-vien/thu-vien');
            return;
        }
        try {
            $fileUrl = Uploader::store($_FILES['file'], 'library_contrib', Uploader::DOC_TYPES, (int) app_config('upload.max_bytes', 5242880));
            $coverUrl = $cover['file_url'] ?? null;
        } catch (RuntimeException $e) {
            self::flash('danger', $e->getMessage());
            $this->redirect('/sinh-vien/thu-vien');
            return;
        }

        $res = (new LibraryService())->contribute((int) Auth::id(), $_POST, $fileUrl, $coverUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi đóng góp tài liệu. Chờ quản lý thư viện duyệt.' : ($res['error'] ?? 'Lỗi gửi đóng góp.'));
        $this->redirect('/sinh-vien/thu-vien');
    }



    public function review(string $id): void
    {
        $res = (new LibraryService())->submitReview(
            (int) $id,
            (int) Auth::id(),
            (int) ($_POST['rating'] ?? 0),
            (string) ($_POST['content'] ?? '')
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Cảm ơn bạn đã đánh giá tài liệu!' : ($res['error'] ?? 'Không thể gửi đánh giá.'));
        $this->redirect('/sinh-vien/thu-vien/' . (int) $id);
    }
}
