<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\DormRepository;
use App\Services\DeadlineService;
use App\Services\DormService;

final class ManagerDormController extends Controller
{
    public function index(): void
    {
        $deadline = new DeadlineService();
        $deadline->releaseExpiredTasks(2);
        $deadline->cancelExpiredDormRegistrations();
        $deadline->cutOverdueDormUtilities();

        $repo = new DormRepository();
        $rooms = $repo->listRooms();
        $roomResidents = [];
        foreach ($rooms as $r) {
            $roomResidents[(int) $r['id']] = $repo->listResidentsOfRoom((int) $r['id']);
        }

        $this->render('manager/dorm', [
            'pageTitle'       => 'Quản lý ký túc xá – Mingu',
            'areas'           => $repo->listAreas(),
            'buildings'       => $repo->listBuildings(),
            'floors'          => $repo->listFloors(),
            'rooms'           => $rooms,
            'roomResidents'   => $roomResidents,
            'prices'          => $repo->listRoomPrices(),
            'vacantBeds'      => $repo->listVacantBeds(),
            'registrations'   => $repo->listRegistrationsForManager(),
            'changeRequests'  => $repo->listChangeRequestsForManager(),
            'utilityInvoices' => $repo->listUtilityInvoices(),
        ], 'app');
    }



    public function createArea(): void
    {
        $res = (new DormService())->createArea((string) ($_POST['name'] ?? ''));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã thêm khu ký túc xá.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function createBuilding(): void
    {
        $res = (new DormService())->createBuilding((int) ($_POST['dorm_area_id'] ?? 0), (string) ($_POST['name'] ?? ''));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã thêm tòa nhà.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function createFloor(): void
    {
        $res = (new DormService())->createFloor((int) ($_POST['dorm_building_id'] ?? 0), (int) ($_POST['floor_number'] ?? 0));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã thêm tầng.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function createRoom(): void
    {
        $res = (new DormService())->createRoom($_POST);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã thêm phòng.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function createBed(): void
    {
        $res = (new DormService())->createBed((int) ($_POST['dorm_room_id'] ?? 0), (string) ($_POST['bed_type'] ?? 'SINGLE'));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã thêm giường.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function updatePrice(string $id): void
    {
        $res = (new DormService())->updateRoomPrice((int) $id, (float) ($_POST['monthly_price'] ?? 0));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã cập nhật giá phòng.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function reviewRegistration(string $id): void
    {
        $res = (new DormService())->reviewRegistration(
            (int) $id,
            (int) Auth::id(),
            (string) ($_POST['action'] ?? ''),
            (string) ($_POST['review_note'] ?? ''),
            (string) ($_POST['payment_due_date'] ?? '')
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã cập nhật xét duyệt đăng ký lưu trú.' : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function assignBed(string $id): void
    {
        $res = (new DormService())->assignBed((int) $id, (int) ($_POST['bed_id'] ?? 0));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã xếp giường và tạo thông tin lưu trú.' : ($res['error'] ?? 'Lỗi xếp giường.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function processChangeRequest(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $targetBedId = !empty($_POST['target_bed_id']) ? (int) $_POST['target_bed_id'] : null;
        $res = (new DormService())->processChangeRequest((int) $id, $approve, $targetBedId);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã xử lý yêu cầu thay đổi lưu trú.' : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function assignRoomHead(string $id): void
    {
        $res = (new DormService())->assignRoomHead((int) $id, (int) ($_POST['room_head_id'] ?? 0));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã chọn trưởng phòng.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }



    public function issueUtilityInvoice(): void
    {
        $res = (new DormService())->issueUtilityInvoice(
            (int) ($_POST['dorm_room_id'] ?? 0),
            (float) ($_POST['amount'] ?? 0),
            (string) ($_POST['due_date'] ?? '')
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã lập hóa đơn điện nước và gửi cho trưởng phòng.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/quan-ly/ky-tuc-xa');
    }
}
