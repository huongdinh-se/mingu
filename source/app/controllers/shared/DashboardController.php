<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\DashboardRepository;
use App\Services\DeadlineService;

final class DashboardController extends Controller
{
    public function student(): void
    {
        $summary = (new DashboardRepository())->studentSummary((int) Auth::id());
        $this->render('student/dashboard', [
            'pageTitle' => 'Tổng quan sinh viên – Mingu',
            'summary'   => $summary,
        ], 'app');
    }



    public function manager(): void
    {
        (new DeadlineService())->releaseExpiredTasks(2);
        $field = (string) Auth::managedField();
        $summary = (new DashboardRepository())->managerSummary($field);
        $this->render('manager/dashboard', [
            'pageTitle'    => 'Tổng quan quản lý – Mingu',
            'managedField' => $field,
            'summary'      => $summary,
        ], 'app');
    }



    public function admin(): void
    {
        $summary = (new DashboardRepository())->adminSummary();
        $this->render('admin/dashboard', [
            'pageTitle' => 'Tổng quan quản trị – Mingu',
            'summary'   => $summary,
        ], 'app');
    }
}
