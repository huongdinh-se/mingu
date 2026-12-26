<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\NotificationService;

final class NotificationController extends Controller
{
    public function index(): void
    {
        $userId = (int) Auth::id();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $result = (new NotificationService())->listForUser($userId, $page, $perPage);
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));

        $role = (string) Auth::role();
        if ($role === 'STUDENT') {
            $baseUrl = '/sinh-vien/thong-bao';
        } elseif ($role === 'MANAGER') {
            $baseUrl = '/quan-ly/thong-bao';
        } elseif ($role === 'ADMIN') {
            $baseUrl = '/quan-tri/thong-bao';
        } else {
            $baseUrl = '/';
        }

        $this->render('shared/notifications', [
            'pageTitle'  => 'Thông báo – Mingu',
            'rows'       => $result['rows'],
            'total'      => $result['total'],
            'page'       => $page,
            'totalPages' => $totalPages,
            'baseUrl'    => $baseUrl,
        ], 'app');
    }
}
