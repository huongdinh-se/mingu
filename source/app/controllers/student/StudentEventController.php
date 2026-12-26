<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\EventRepository;
use App\Services\EventService;
use RuntimeException;

final class StudentEventController extends Controller
{
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $type = trim((string) ($_GET['type'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $repo = new EventRepository();
        $studentId = (int) Auth::id();

        $this->render('student/events', [
            'pageTitle'       => 'Sự kiện & Điểm rèn luyện – Mingu',
            'events'          => $repo->listEvents($search, $type, $status),
            'myRegistrations' => $repo->listMyRegistrations($studentId),
            'totalPoints'     => $repo->totalRecordedPoints($studentId),
            'filters'         => ['q' => $search, 'type' => $type, 'status' => $status],
        ], 'app');
    }



    public function detail(string $id): void
    {
        $repo = new EventRepository();
        $event = $repo->findById((int) $id);
        if ($event === null) {
            self::renderStaticError(404, 'Không tìm thấy sự kiện.');
            return;
        }
        $studentId = (int) Auth::id();

        $this->render('student/event_detail', [
            'pageTitle'    => $event['name'] . ' – Mingu',
            'event'        => $event,
            'registration' => $repo->findRegistration((int) $id, $studentId),
            'reviews'      => $repo->listReviews((int) $id),
        ], 'app');
    }



    public function register(string $id): void
    {
        $res = (new EventService())->register((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đăng ký tham gia sự kiện thành công.' : ($res['error'] ?? 'Không thể đăng ký.'));
        $this->redirect('/sinh-vien/su-kien/' . (int) $id);
    }



    public function cancelRegistration(string $id): void
    {
        $res = (new EventService())->cancelRegistration((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã hủy đăng ký sự kiện.' : ($res['error'] ?? 'Không thể hủy đăng ký.'));
        $this->redirect('/sinh-vien/su-kien/' . (int) $id);
    }



    public function checkIn(string $id): void
    {
        $imageUrl = '';
        if (!empty($_POST['checkin_data_url']) && is_string($_POST['checkin_data_url'])) {
            $dataUrl = $_POST['checkin_data_url'];
            if (preg_match('#^data:image/(png|jpeg);base64,(.+)$#', $dataUrl, $m)) {
                $bin = base64_decode($m[2], true);
                $maxBytes = (int) app_config('upload.max_bytes', 5242880);
                if ($bin !== false && strlen($bin) > 0 && strlen($bin) <= $maxBytes) {
                    $ext = $m[1] === 'png' ? 'png' : 'jpg';
                    $dir = APP_ROOT . '/public/uploads/attendance';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
                    file_put_contents($dir . '/' . $filename, $bin);
                    $imageUrl = '/uploads/attendance/' . $filename;
                }
            }
        } elseif (isset($_FILES['checkin_image']) && is_array($_FILES['checkin_image']) && (int) ($_FILES['checkin_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $imageUrl = Uploader::store(
                    $_FILES['checkin_image'],
                    'attendance',
                    Uploader::IMAGE_TYPES,
                    (int) app_config('upload.max_bytes', 5242880)
                );
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/sinh-vien/su-kien/' . (int) $id);
                return;
            }
        }

        $res = (new EventService())->checkIn((int) $id, (int) Auth::id(), $imageUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi ảnh điểm danh. Chờ quản lý sự kiện xác nhận.' : ($res['error'] ?? 'Không thể điểm danh.'));
        $this->redirect('/sinh-vien/su-kien/' . (int) $id);
    }



    public function review(string $id): void
    {
        $res = (new EventService())->submitReview(
            (int) $id,
            (int) Auth::id(),
            (int) ($_POST['rating'] ?? 0),
            (string) ($_POST['content'] ?? '')
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Cảm ơn bạn đã đánh giá sự kiện!' : ($res['error'] ?? 'Không thể gửi đánh giá.'));
        $this->redirect('/sinh-vien/su-kien/' . (int) $id);
    }
}
