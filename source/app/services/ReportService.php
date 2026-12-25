<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Labels;
use PDO;

final class ReportService
{
    public const FIELDS = ['PROCEDURE', 'EVENT', 'DORM', 'LIBRARY', 'MARKET', 'FINANCE', 'COMMUNITY', 'ACCOUNT'];
    public const TARGET_TYPES = [
        'POST', 'COMMENT', 'EVENT_REVIEW', 'MATERIAL_REVIEW', 'PRODUCT_REVIEW',
        'PRODUCT', 'LIBRARY_MATERIAL', 'EVENT', 'PROCEDURE', 'ACCOUNT',
    ];

    private PDO $pdo;
    private NotificationService $notifications;
    private EventService $events;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->notifications = new NotificationService($this->pdo);
        $this->events = new EventService($this->pdo);
    }

    /**
     * UC-68: Submit a violation report against any of the 10 target types.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function submitReport(int $reporterId, array $input, ?string $attachmentFileUrl = null): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $field = trim((string) ($input['field'] ?? 'COMMUNITY'));
        $desc = trim((string) ($input['description'] ?? ''));
        $link = trim((string) ($input['attachment_link'] ?? ''));
        $type = trim((string) ($input['reported_type'] ?? ''));
        $targetId = (int) ($input['reported_id'] ?? 0);

        if ($title === '' || $desc === '' || $targetId <= 0) {
            return ['ok' => false, 'error' => 'Vui lòng nhập đầy đủ tiêu đề, mô tả và mã đối tượng bị báo cáo.'];
        }
        if (!in_array($field, self::FIELDS, true) || !in_array($type, self::TARGET_TYPES, true)) {
            return ['ok' => false, 'error' => 'Lĩnh vực hoặc loại đối tượng báo cáo không hợp lệ.'];
        }

        $this->pdo->prepare(
            "INSERT INTO report (reporter_id, title, field, description, attachment_file_url, attachment_link, reported_type, reported_id, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', NOW())"
        )->execute([
            $reporterId, $title, $field, $desc, $attachmentFileUrl,
            $link !== '' ? $link : null, $type, $targetId,
        ]);
        return ['ok' => true, 'id' => (int) $this->pdo->lastInsertId()];
    }

    /**
     * UC-69: Reporter cancels their report while still PENDING (CN-43).
     *
     * @return array{ok: bool, error?: string}
     */
    public function cancelReport(int $reportId, int $reporterId): array
    {
        $stmt = $this->pdo->prepare('SELECT reporter_id, status FROM report WHERE id = ? LIMIT 1');
        $stmt->execute([$reportId]);
        $r = $stmt->fetch();
        if ($r === false || (int) $r['reporter_id'] !== $reporterId) {
            return ['ok' => false, 'error' => 'Không tìm thấy báo cáo của bạn.'];
        }
        if ($r['status'] !== 'PENDING') {
            return ['ok' => false, 'error' => 'Báo cáo đã được xử lý và bị khóa, không thể hủy.'];
        }
        $this->pdo->prepare("UPDATE report SET status = 'CANCELLED' WHERE id = ?")->execute([$reportId]);
        return ['ok' => true];
    }

    /**
     * UC-70: Admin approves or rejects a PENDING report (CN-41, CN-42).
     * Once processed, report is locked and reporter is notified.
     *
     * @return array{ok: bool, error?: string}
     */
    public function handleReport(int $reportId, int $adminId, bool $approve, string $postAction = 'HIDE'): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM report WHERE id = ? FOR UPDATE');
            $stmt->execute([$reportId]);
            $r = $stmt->fetch();
            if ($r === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy báo cáo.'];
            }
            if ($r['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Báo cáo đã được xử lý trước đó và đã bị khóa.'];
            }

            $reporterId = (int) $r['reporter_id'];
            $typeLabel = Labels::get('reported_type', (string) $r['reported_type']);

            if ($approve) {
                $this->applyTargetAction((string) $r['reported_type'], (int) $r['reported_id'], $adminId, $postAction);
                $this->pdo->prepare("UPDATE report SET status = 'APPROVED', handler_id = ? WHERE id = ?")
                    ->execute([$adminId, $reportId]);
                $this->notifications->send(
                    $reporterId,
                    "Báo cáo #{$reportId} (\"{$r['title']}\" — {$typeLabel}) đã được quản trị viên DUYỆT và xử lý."
                );
            } else {
                $this->pdo->prepare("UPDATE report SET status = 'REJECTED', handler_id = ? WHERE id = ?")
                    ->execute([$adminId, $reportId]);
                $this->notifications->send(
                    $reporterId,
                    "Báo cáo #{$reportId} (\"{$r['title']}\" — {$typeLabel}) đã bị TỪ CHỐI; nội dung gốc được giữ nguyên."
                );
            }

            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    private function applyTargetAction(string $type, int $targetId, int $adminId, string $postAction): void
    {
        switch ($type) {
            case 'POST':
                $newStatus = $postAction === 'DELETE' ? 'DELETED' : 'HIDDEN';
                $this->pdo->prepare('UPDATE post SET status = ? WHERE id = ?')->execute([$newStatus, $targetId]);
                break;
            case 'COMMENT':
                $this->pdo->prepare('DELETE FROM comment WHERE id = ?')->execute([$targetId]);
                break;
            case 'EVENT_REVIEW':
                $this->pdo->prepare('DELETE FROM event_review WHERE id = ?')->execute([$targetId]);
                break;
            case 'MATERIAL_REVIEW':
                $this->pdo->prepare('DELETE FROM material_review WHERE id = ?')->execute([$targetId]);
                break;
            case 'PRODUCT_REVIEW':
                $this->pdo->prepare('DELETE FROM product_review WHERE id = ?')->execute([$targetId]);
                break;
            case 'PRODUCT':
                $this->pdo->prepare("UPDATE product SET status = 'HIDDEN' WHERE id = ?")->execute([$targetId]);
                break;
            case 'LIBRARY_MATERIAL':
                $this->pdo->prepare("UPDATE library_material SET status = 'UNAVAILABLE' WHERE id = ?")->execute([$targetId]);
                break;
            case 'EVENT':
                // Cancel event & notify all registered students (uses inner check cleanly)
                $evStmt = $this->pdo->prepare("SELECT name, status FROM `event` WHERE id = ? LIMIT 1");
                $evStmt->execute([$targetId]);
                $ev = $evStmt->fetch();
                if ($ev !== false && $ev['status'] !== 'CANCELLED') {
                    $this->pdo->prepare("UPDATE `event` SET status = 'CANCELLED' WHERE id = ?")->execute([$targetId]);
                    $regStmt = $this->pdo->prepare("SELECT student_id FROM event_registration WHERE event_id = ? AND status = 'REGISTERED'");
                    $regStmt->execute([$targetId]);
                    $ids = array_map('intval', $regStmt->fetchAll(PDO::FETCH_COLUMN));
                    if (!empty($ids)) {
                        $this->notifications->sendMany($ids, "Sự kiện \"{$ev['name']}\" đã bị hủy do xử lý báo cáo vi phạm.");
                    }
                }
                break;
            case 'PROCEDURE':
                $this->pdo->prepare("UPDATE `procedure` SET status = 'STOPPED' WHERE id = ?")->execute([$targetId]);
                break;
            case 'ACCOUNT':
                if ($targetId !== $adminId) {
                    $this->pdo->prepare("UPDATE account SET status = 'LOCKED' WHERE id = ?")->execute([$targetId]);
                }
                break;
        }
    }
}
