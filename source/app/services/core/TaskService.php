<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Labels;
use App\Repositories\TaskRepository;
use PDO;

final class TaskService
{
    public const TASK_TYPES = [
        'PROCEDURE_REQUEST', 'ATTENDANCE', 'DORM_REGISTRATION', 'RESIDENCE_CHANGE',
        'BORROW_SLIP', 'EBOOK_REQUEST', 'CONTRIBUTION', 'TOP_UP', 'WITHDRAWAL',
        'FUND_REQUEST', 'DISPUTE',
    ];

    private PDO $pdo;
    private TaskRepository $tasks;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->tasks = new TaskRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }



    public function createTask(string $field, string $taskType, int $referenceId): int
    {
        return $this->tasks->create($field, $taskType, $referenceId, 'OPEN');
    }



    public function claimTask(int $taskId, int $managerId, string $managerField): array
    {
        $this->pdo->beginTransaction();
        try {
            $task = $this->tasks->findByIdForUpdate($taskId);
            if ($task === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Công việc không tồn tại.'];
            }

            if ($task['field'] !== $managerField) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Bạn không có quyền nhận công việc thuộc lĩnh vực khác.'];
            }

            if ($task['status'] !== 'OPEN' || $task['manager_id'] !== null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Việc không còn khả dụng hoặc đã được quản lý khác nhận trước.'];
            }

            $this->tasks->claim($taskId, $managerId);
            $this->pdo->commit();

            $task['manager_id'] = $managerId;
            $task['status'] = 'CLAIMED';
            return ['ok' => true, 'task' => $task];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }



    public function reclaimTask(int $taskId): array
    {
        $this->pdo->beginTransaction();
        try {
            $task = $this->tasks->findByIdForUpdate($taskId);
            if ($task === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Công việc không tồn tại.'];
            }

            if ($task['status'] !== 'CLAIMED') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Chỉ có thể thu hồi công việc đang ở trạng thái Đã nhận.'];
            }

            $previousManagerId = $task['manager_id'] !== null ? (int) $task['manager_id'] : null;
            $this->tasks->releaseToOpen($taskId);

            if ($previousManagerId !== null) {
                $typeLabel = Labels::get('task_type', (string) $task['task_type']);
                $this->notifications->send(
                    $previousManagerId,
                    "Công việc #{$taskId} ({$typeLabel}) đã được quản trị viên thu hồi và trả lại danh sách việc chung."
                );
            }

            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }



    public function completeByRef(string $taskType, int $referenceId): void
    {
        $this->tasks->markDoneByRef($taskType, $referenceId);
    }



    public function cancelByRef(string $taskType, int $referenceId): void
    {
        $this->tasks->markCancelledByRef($taskType, $referenceId);
    }



    public static function detailUrlForTask(array $task): string
    {
        $type = (string) ($task['task_type'] ?? '');
        $refId = (int) ($task['reference_id'] ?? 0);
        switch ($type) {
            case 'TOP_UP':
            case 'WITHDRAWAL':
            case 'FUND_REQUEST':
                return '/quan-ly/tai-chinh';
            case 'PROCEDURE_REQUEST':
                return '/quan-ly/thu-tuc';
            case 'ATTENDANCE':
                return '/quan-ly/su-kien';
            case 'BORROW_SLIP':
            case 'EBOOK_REQUEST':
            case 'CONTRIBUTION':
                return '/quan-ly/thu-vien';
            case 'DORM_REGISTRATION':
            case 'RESIDENCE_CHANGE':
                return '/quan-ly/ky-tuc-xa';
            case 'DISPUTE':
                return '/quan-ly/tranh-chap';
            default:
                return '/quan-ly/viec-chung?ref=' . $refId;
        }
    }
}
