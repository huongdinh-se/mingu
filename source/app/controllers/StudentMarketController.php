<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\FinanceRepository;
use App\Repositories\MarketRepository;
use App\Services\DeadlineService;
use App\Services\MarketService;
use RuntimeException;

final class StudentMarketController extends Controller
{
    public function index(): void
    {
        (new DeadlineService())->processExpiredOrderItems();

        $search = trim((string) ($_GET['q'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));
        $condition = trim((string) ($_GET['condition'] ?? ''));
        $repo = new MarketRepository();
        $userId = (int) Auth::id();

        $this->render('student/market', [
            'pageTitle'   => 'Mua bán sinh viên – Mingu',
            'products'    => $repo->listProducts($search, $category, $condition),
            'myProducts'  => $repo->listProductsBySeller($userId),
            'cartCount'   => count($repo->listCartItems($userId)),
            'userId'      => $userId,
            'filters'     => ['q' => $search, 'category' => $category, 'condition' => $condition],
        ], 'app');
    }

    public function createProduct(): void
    {
        $imageUrl = null;
        if (isset($_FILES['image']) && is_array($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $imageUrl = Uploader::store($_FILES['image'], 'products', Uploader::IMAGE_TYPES, (int) app_config('upload.max_bytes', 5242880));
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/sinh-vien/mua-ban');
                return;
            }
        }
        $res = (new MarketService())->createProduct((int) Auth::id(), $_POST, $imageUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã đăng sản phẩm mới.' : ($res['error'] ?? 'Lỗi đăng sản phẩm.'));
        $this->redirect('/sinh-vien/mua-ban');
    }

    public function toggleProductHidden(string $id): void
    {
        $res = (new MarketService())->toggleProductHidden((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã cập nhật hiển thị sản phẩm.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/mua-ban');
    }

    public function cartAndOrders(): void
    {
        (new DeadlineService())->processExpiredOrderItems();

        $userId = (int) Auth::id();
        $repo = new MarketRepository();
        $wallet = (new FinanceRepository())->findWalletByStudent($userId);

        $this->render('student/market_cart', [
            'pageTitle'  => 'Giỏ hàng & Đơn mua – Mingu',
            'cartItems'  => $repo->listCartItems($userId),
            'orders'     => $repo->listBuyerOrderItems($userId),
            'walletBal'  => (float) ($wallet['balance'] ?? 0),
        ], 'app');
    }

    public function addToCart(): void
    {
        $res = (new MarketService())->addToCart((int) Auth::id(), (int) ($_POST['product_id'] ?? 0), max(1, (int) ($_POST['quantity'] ?? 1)));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã thêm sản phẩm vào giỏ hàng.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/mua-ban');
    }

    public function removeFromCart(string $id): void
    {
        (new MarketService())->removeFromCart((int) Auth::id(), (int) $id);
        $this->redirect('/sinh-vien/mua-ban/gio-hang');
    }

    public function checkout(): void
    {
        $res = (new MarketService())->checkout((int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đặt hàng thành công! Tiền đã được giữ trung gian.' : ($res['error'] ?? 'Không thể đặt hàng.'));
        $this->redirect('/sinh-vien/mua-ban/gio-hang');
    }

    public function buyerCancel(string $id): void
    {
        $res = (new MarketService())->buyerCancel((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã xử lý yêu cầu hủy đơn hàng.' : ($res['error'] ?? 'Không thể hủy.'));
        $this->redirect('/sinh-vien/mua-ban/gio-hang');
    }

    public function confirmReceived(string $id): void
    {
        $res = (new MarketService())->confirmReceived((int) $id, (int) Auth::id(), false);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã xác nhận nhận hàng. Tiền đã được chuyển cho người bán.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/mua-ban/gio-hang');
    }

    public function openDispute(string $id): void
    {
        $evidenceUrl = null;
        if (isset($_FILES['evidence']) && is_array($_FILES['evidence']) && (int) ($_FILES['evidence']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $evidenceUrl = Uploader::store($_FILES['evidence'], 'disputes', Uploader::IMAGE_TYPES, (int) app_config('upload.max_bytes', 5242880));
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/sinh-vien/mua-ban/gio-hang');
                return;
            }
        }
        $res = (new MarketService())->openDispute((int) $id, (int) Auth::id(), (string) ($_POST['reason'] ?? ''), $evidenceUrl);
        self::flash($res['ok'] ? 'warning' : 'danger', $res['ok'] ? 'Đã gửi tranh chấp cho quản lý mua bán xử lý.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/mua-ban/gio-hang');
    }

    public function reviewProduct(string $id): void
    {
        $res = (new MarketService())->submitReview((int) $id, (int) Auth::id(), (int) ($_POST['rating'] ?? 0), (string) ($_POST['content'] ?? ''));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Cảm ơn bạn đã đánh giá sản phẩm!' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/mua-ban/gio-hang');
    }

    public function sellerOrders(): void
    {
        (new DeadlineService())->processExpiredOrderItems();
        $this->render('student/market_seller', [
            'pageTitle' => 'Đơn bán của tôi – Mingu',
            'orders'    => (new MarketRepository())->listSellerOrderItems((int) Auth::id()),
        ], 'app');
    }

    public function sellerAction(string $id): void
    {
        $res = (new MarketService())->sellerAction((int) $id, (int) Auth::id(), (string) ($_POST['action'] ?? ''));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã cập nhật trạng thái đơn bán.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/mua-ban/don-ban');
    }

    public function respondCancelRequest(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $res = (new MarketService())->respondCancelRequest((int) $id, (int) Auth::id(), $approve);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã phản hồi yêu cầu hủy đơn.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/mua-ban/don-ban');
    }
}
