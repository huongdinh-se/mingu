<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\TaskRepository;
use App\Services\DeadlineService;
use App\Services\TaskService;

final class TaskController extends Controller
{
    /**
     * UC-08: Manager views shared task queue (or own claimed/done tasks) strictly within assigned field.
     */
    public function managerQueue(): void
    {
        (new DeadlineService())->releaseExpiredTasks(2);

        $field = (string) Auth::managedField();
        $managerId = (int) Auth::id();
        $scope = ($_GET['scope'] ?? 'open') === 'mine' ? 'mine' : 'open';
        $taskType = trim((string) ($_GET['task_type'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $repo = new TaskRepository();
        $result = $repo->paginateForManager($field, $managerId, $scope, $taskType, $status, $page, $perPage);
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));
        $fieldCounts = $repo->countByStatusForField($field);
        $mineCounts = $repo->countMineForManager($field, $managerId);

        $this->render('manager/tasks', [
            'pageTitle'    => 'Danh sách việc chung – Mingu',
            'managedField' => $field,
            'scope'        => $scope,
            'rows'         => $result['rows'],
            'total'        => $result['total'],
            'page'         => $page,
            'totalPages'   => $totalPages,
            'openCount'    => $fieldCounts['OPEN'],
            'mineCount'    => $mineCounts['CLAIMED'],
            'filters'      => [
                'scope'     => $scope,
                'task_type' => $taskType,
                'status'    => $status,
            ],
        ], 'app');
    }

    /**
     * UC-09: Manager claims an OPEN task in their assigned field.
     */
    public function claim(string $id): void
    {
        (new DeadlineService())->releaseExpiredTasks(2);

        $taskId = (int) $id;
        $managerId = (int) Auth::id();
        $field = (string) Auth::managedField();

        $res = (new TaskService())->claimTask($taskId, $managerId, $field);
        if (!$res['ok']) {
            self::flash('danger', $res['error'] ?? 'Không thể nhận việc.');
            $this->redirect('/quan-ly/viec-chung');
            return;
        }

        self::flash('success', "Đã nhận công việc #{$taskId}. Vui lòng xử lý trong vòng 2 ngày.");
        $this->redirect('/quan-ly/viec-chung?scope=mine');
    }

    /**
     * UC-10: Admin views all CLAIMED tasks across fields to reclaim if needed.
     */
    public function adminReclaimList(): void
    {
        (new DeadlineService())->releaseExpiredTasks(2);

        $field = trim((string) ($_GET['field'] ?? ''));
        $taskType = trim((string) ($_GET['task_type'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $repo = new TaskRepository();
        $result = $repo->paginateClaimedForAdmin($field, $taskType, $page, $perPage);
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));

        $this->render('admin/tasks', [
            'pageTitle'  => 'Thu hồi việc – Mingu',
            'rows'       => $result['rows'],
            'total'      => $result['total'],
            'page'       => $page,
            'totalPages' => $totalPages,
            'filters'    => [
                'field'     => $field,
                'task_type' => $taskType,
            ],
        ], 'app');
    }

    /**
     * UC-10: Admin reclaims a CLAIMED task back to OPEN queue.
     */
    public function reclaim(string $id): void
    {
        $taskId = (int) $id;
        $res = (new TaskService())->reclaimTask($taskId);
        if (!$res['ok']) {
            self::flash('danger', $res['error'] ?? 'Không thể thu hồi công việc.');
        } else {
            self::flash('success', "Đã thu hồi công việc #{$taskId} và trả lại danh sách việc chung.");
        }
        $this->redirect('/quan-tri/thu-hoi-viec');
    }
}
