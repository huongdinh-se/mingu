<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class PublicController extends Controller
{
    public function landing(): void
    {
        $this->render('public/landing', [
            'pageTitle' => 'Mingu – Hệ thống Quản lý Dịch vụ Sinh viên VKU',
        ], 'public');
    }
}
