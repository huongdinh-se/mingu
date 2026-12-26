<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\MarketRepository;
use App\Services\DeadlineService;
use App\Services\MarketService;

final class ManagerDisputeController extends Controller
{
    public function index(): void
    {
        (new DeadlineService())->releaseExpiredTasks(2);
        $this->render('manager/disputes', [
            'pageTitle' => 'Giải quyết tranh chấp – Mingu',
            'disputes'  => (new MarketRepository())->listDisputesForManager(),
        ], 'app');
    }



    public function resolve(string $id): void
    {
        $res = (new MarketService())->resolveDispute(
            (int) $id,
            (int) Auth::id(),
            (string) ($_POST['resolution'] ?? ''),
            (string) ($_POST['resolution_reason'] ?? ''),
            (string) ($_POST['internal_note'] ?? '')
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã giải quyết tranh chấp và thông báo cho cả hai bên.' : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/tranh-chap');
    }
}
