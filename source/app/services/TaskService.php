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

    /**
     * UC-09: Atomic task claim with row-level lock (SELECT ... FOR UPDATE).
     * First manager to claim wins; subsequent managers are informed the task is unavailable.
     *
     * @return array{ok: bool, error?: string, task?: array<string, mixed>}
     */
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

    /**
     * UC-10: Admin manually reclaims a CLAIMED task back to OPEN queue.
     *
     * @return array{ok: bool, error?: string}
     */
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

    /**
     * Map task_type + reference_id to the corresponding processing URL once modules exist.
     */
    public static function detailUrlForTask(array $task): string
    {
        $type = (string) ($task['task_type'] ?? '');
        $refId = (int) ($task['reference_id'] ?? 0);
        return match ($type) {
            'TOP_UP', 'WITHDRAWAL', 'FUND_REQUEST' => '/quan-ly/tai-chinh',
            'PROCEDURE_REQUEST'                    => '/quan-ly/thu-tuc',
            'ATTENDANCE'                           => '/quan-ly/su-kien',
            'BORROW_SLIP', 'EBOOK_REQUEST', 'CONTRIBUTION' => '/quan-ly/thu-vien',
            'DORM_REGISTRATION', 'RESIDENCE_CHANGE' => '/quan-ly/ky-tuc-xa',
            'DISPUTE'                              => '/quan-ly/tranh-chap',
            default                                => '/quan-ly/viec-chung?ref=' . $refId,
        };
    }
}
