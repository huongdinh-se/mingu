<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\AcademicRepository;
use App\Repositories\AccountRepository;
use App\Services\AccountService;

final class AdminAccountController extends Controller
{
    public function accounts(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $role = trim((string) ($_GET['role'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $repo = new AccountRepository();
        $result = $repo->paginateAccounts($search, $role, $status, $page, $perPage);
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));

        $this->render('admin/accounts', [
            'pageTitle'  => 'Quản lý tài khoản – Mingu',
            'rows'       => $result['rows'],
            'total'      => $result['total'],
            'page'       => $page,
            'totalPages' => $totalPages,
            'filters'    => ['q' => $search, 'role' => $role, 'status' => $status],
            'errors'     => $_SESSION['_mgr_errors'] ?? [],
            'oldMgr'     => $_SESSION['_mgr_old'] ?? [],
        ], 'app');
        unset($_SESSION['_mgr_errors'], $_SESSION['_mgr_old']);
    }



    public function createManager(): void
    {
        $result = (new AccountService())->createManager($_POST);
        if (!$result['ok']) {
            $_SESSION['_mgr_errors'] = $result['errors'] ?? [];
            $_SESSION['_mgr_old'] = [
                'full_name'     => (string) ($_POST['full_name'] ?? ''),
                'vku_email'     => (string) ($_POST['vku_email'] ?? ''),
                'managed_field' => (string) ($_POST['managed_field'] ?? ''),
            ];
            self::flash('danger', 'Không thể tạo tài khoản quản lý. Vui lòng kiểm tra lại thông tin.');
        } else {
            self::flash('success', 'Đã tạo tài khoản quản lý thành công.');
        }
        $this->redirect('/quan-tri/tai-khoan');
    }



    public function toggleStatus(string $id): void
    {
        $result = (new AccountService())->toggleStatus((int) Auth::id(), (int) $id);
        if (!$result['ok']) {
            self::flash('danger', $result['error'] ?? 'Không thể cập nhật trạng thái tài khoản.');
        } else {
            $msg = $result['new_status'] === 'LOCKED' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.';
            self::flash('success', $msg);
        }
        $this->redirect('/quan-tri/tai-khoan');
    }



    public function academics(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $classFilter = (int) ($_GET['class_room_id'] ?? 0);
        $statusFilter = trim((string) ($_GET['study_status'] ?? ''));

        $acadRepo = new AcademicRepository();
        $acctRepo = new AccountRepository();

        $this->render('admin/academics', [
            'pageTitle'    => 'Dữ liệu học vụ & Sinh viên – Mingu',
            'students'     => $acctRepo->listStudents($search, $classFilter > 0 ? $classFilter : null, $statusFilter),
            'faculties'    => $acadRepo->listFaculties(),
            'advisors'     => $acadRepo->listAdvisors(),
            'classes'      => $acadRepo->listClassRooms(),
            'filters'      => [
                'q'             => $search,
                'class_room_id' => $classFilter,
                'study_status'  => $statusFilter,
            ],
        ], 'app');
    }



    public function updateStudent(string $id): void
    {
        $classId = (int) ($_POST['class_room_id'] ?? 0);
        $studyStatus = (string) ($_POST['study_status'] ?? '');
        $res = (new AccountService())->updateStudentAcademic((int) $id, $classId, $studyStatus);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã cập nhật lớp và tình trạng học.' : ($res['error'] ?? 'Lỗi cập nhật.'));
        $this->redirect('/quan-tri/hoc-vu');
    }



    public function saveFaculty(): void
    {
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
        $res = (new AccountService())->saveFaculty($id, (string) ($_POST['name'] ?? ''));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã lưu thông tin khoa.' : ($res['error'] ?? 'Lỗi lưu khoa.'));
        $this->redirect('/quan-tri/hoc-vu');
    }



    public function saveAdvisor(): void
    {
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
        $res = (new AccountService())->saveAdvisor($id, (string) ($_POST['full_name'] ?? ''));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã lưu thông tin giảng viên hướng dẫn.' : ($res['error'] ?? 'Lỗi lưu giảng viên.'));
        $this->redirect('/quan-tri/hoc-vu');
    }



    public function saveClassRoom(): void
    {
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
        $res = (new AccountService())->saveClassRoom(
            $id,
            (int) ($_POST['faculty_id'] ?? 0),
            (int) ($_POST['advisor_id'] ?? 0),
            (string) ($_POST['name'] ?? '')
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã lưu thông tin lớp học.' : ($res['error'] ?? 'Lỗi lưu lớp học.'));
        $this->redirect('/quan-tri/hoc-vu');
    }
}
