<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\CommunityRepository;
use PDO;

final class CommunityService
{
    public const POST_TYPES = ['STUDY', 'JOB', 'DORM', 'RENTAL', 'LOST_FOUND', 'EXTRACURRICULAR', 'SHARING', 'OTHER'];

    private PDO $pdo;
    private CommunityRepository $repo;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->repo = new CommunityRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }

    // =========================================================================
    // UC-53 & UC-54: POSTS
    // =========================================================================

    /**
     * @param array<int, array{file_type: string, file_url: string}> $attachments
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function createPost(
        int $authorId,
        string $postType,
        string $title,
        string $content,
        string $visibility,
        array $attachments = []
    ): array {
        $cleanContent = trim($content);
        if ($cleanContent === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập nội dung bài viết.'];
        }
        $type = in_array($postType, self::POST_TYPES, true) ? $postType : 'OTHER';
        $vis = in_array($visibility, ['PUBLIC', 'FRIENDS'], true) ? $visibility : 'PUBLIC';
        $cleanTitle = trim($title);

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                "INSERT INTO post (author_id, post_type, title, content, visibility, status, created_at)
                 VALUES (?, ?, ?, ?, ?, 'VISIBLE', NOW())"
            )->execute([$authorId, $type, $cleanTitle !== '' ? $cleanTitle : null, $cleanContent, $vis]);
            $postId = (int) $this->pdo->lastInsertId();

            foreach ($attachments as $att) {
                $ft = $att['file_type'] === 'VIDEO' ? 'VIDEO' : 'IMAGE';
                $this->pdo->prepare('INSERT INTO post_attachment (post_id, file_type, file_url) VALUES (?, ?, ?)')
                    ->execute([$postId, $ft, $att['file_url']]);
            }

            $this->pdo->commit();
            return ['ok' => true, 'id' => $postId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function setPostStatusByOwner(int $postId, int $ownerId, string $status): array
    {
        if (!in_array($status, ['VISIBLE', 'HIDDEN', 'DELETED'], true)) {
            return ['ok' => false, 'error' => 'Trạng thái không hợp lệ.'];
        }
        $stmt = $this->pdo->prepare('SELECT author_id FROM post WHERE id = ? LIMIT 1');
        $stmt->execute([$postId]);
        $authorId = $stmt->fetchColumn();
        if ($authorId === false || (int) $authorId !== $ownerId) {
            return ['ok' => false, 'error' => 'Bạn không có quyền thay đổi bài viết này.'];
        }
        $this->pdo->prepare('UPDATE post SET status = ? WHERE id = ?')->execute([$status, $postId]);
        return ['ok' => true];
    }

    // =========================================================================
    // UC-55: LIKE & SAVE
    // =========================================================================

    public function toggleLike(int $postId, int $accountId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM post_like WHERE account_id = ? AND post_id = ? LIMIT 1');
        $stmt->execute([$accountId, $postId]);
        if ($stmt->fetchColumn() !== false) {
            $this->pdo->prepare('DELETE FROM post_like WHERE account_id = ? AND post_id = ?')->execute([$accountId, $postId]);
            return false;
        }
        $this->pdo->prepare('INSERT INTO post_like (account_id, post_id, created_at) VALUES (?, ?, NOW())')->execute([$accountId, $postId]);
        return true;
    }

    public function toggleSave(int $postId, int $accountId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM post_save WHERE account_id = ? AND post_id = ? LIMIT 1');
        $stmt->execute([$accountId, $postId]);
        if ($stmt->fetchColumn() !== false) {
            $this->pdo->prepare('DELETE FROM post_save WHERE account_id = ? AND post_id = ?')->execute([$accountId, $postId]);
            return false;
        }
        $this->pdo->prepare('INSERT INTO post_save (account_id, post_id, created_at) VALUES (?, ?, NOW())')->execute([$accountId, $postId]);
        return true;
    }

    // =========================================================================
    // UC-56: COMMENTS (STRICTLY MAX 2 LEVELS! CN-35)
    // =========================================================================

    /** @return array{ok: bool, error?: string, id?: int} */
    public function addComment(
        int $postId,
        int $authorId,
        string $content,
        ?int $parentCommentId = null,
        ?int $mentionedAccountId = null
    ): array {
        $clean = trim($content);
        if ($clean === '') {
            return ['ok' => false, 'error' => 'Nội dung bình luận không được để trống.'];
        }

        if ($parentCommentId !== null && $parentCommentId > 0) {
            $pStmt = $this->pdo->prepare('SELECT post_id, parent_comment_id FROM comment WHERE id = ? LIMIT 1');
            $pStmt->execute([$parentCommentId]);
            $parent = $pStmt->fetch();
            if ($parent === false || (int) $parent['post_id'] !== $postId) {
                return ['ok' => false, 'error' => 'Bình luận cha không hợp lệ.'];
            }
            // Enforce strict 2-level limit: cannot reply to a level-2 comment!
            if ($parent['parent_comment_id'] !== null) {
                return ['ok' => false, 'error' => 'Bình luận chỉ hỗ trợ tối đa 2 cấp.'];
            }
        } else {
            $parentCommentId = null;
        }

        $this->pdo->prepare(
            'INSERT INTO comment (post_id, author_id, parent_comment_id, mentioned_account_id, content, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        )->execute([$postId, $authorId, $parentCommentId, $mentionedAccountId, $clean]);
        return ['ok' => true, 'id' => (int) $this->pdo->lastInsertId()];
    }

    // =========================================================================
    // UC-57: FRIENDSHIPS (bidirectional uniqueness enforced by app + trigger)
    // =========================================================================

    /** @return array{ok: bool, error?: string, id?: int} */
    public function sendFriendRequest(int $requesterId, int $receiverId): array
    {
        if ($requesterId === $receiverId) {
            return ['ok' => false, 'error' => 'Không thể gửi lời mời kết bạn cho chính mình.'];
        }
        $existing = $this->repo->findFriendshipBetween($requesterId, $receiverId);
        if ($existing !== null) {
            if ($existing['status'] === 'ACCEPTED') {
                return ['ok' => false, 'error' => 'Hai bạn đã là bạn bè.'];
            }
            if ($existing['status'] === 'PENDING') {
                return ['ok' => false, 'error' => 'Đã tồn tại lời mời kết bạn giữa hai bạn.'];
            }
            // Re-send after cancelled
            $this->pdo->prepare("UPDATE friendship SET requester_id = ?, receiver_id = ?, status = 'PENDING', created_at = NOW() WHERE id = ?")
                ->execute([$requesterId, $receiverId, (int) $existing['id']]);
            return ['ok' => true, 'id' => (int) $existing['id']];
        }

        $this->pdo->prepare(
            "INSERT INTO friendship (requester_id, receiver_id, status, created_at) VALUES (?, ?, 'PENDING', NOW())"
        )->execute([$requesterId, $receiverId]);
        $id = (int) $this->pdo->lastInsertId();
        $this->notifications->send($receiverId, 'Bạn có một lời mời kết bạn mới.');
        return ['ok' => true, 'id' => $id];
    }

    /** @return array{ok: bool, error?: string} */
    public function respondFriendRequest(int $friendshipId, int $receiverId, bool $accept): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM friendship WHERE id = ? LIMIT 1');
        $stmt->execute([$friendshipId]);
        $f = $stmt->fetch();
        if ($f === false || (int) $f['receiver_id'] !== $receiverId || $f['status'] !== 'PENDING') {
            return ['ok' => false, 'error' => 'Lời mời kết bạn không hợp lệ.'];
        }
        $newStatus = $accept ? 'ACCEPTED' : 'CANCELLED';
        $this->pdo->prepare('UPDATE friendship SET status = ? WHERE id = ?')->execute([$newStatus, $friendshipId]);
        if ($accept) {
            $this->notifications->send((int) $f['requester_id'], 'Lời mời kết bạn của bạn đã được chấp nhận.');
        }
        return ['ok' => true];
    }

    // =========================================================================
    // UC-58: DIRECT & GROUP CHAT (NO friendship required! CN-36)
    // =========================================================================

    /** @return array{ok: bool, error?: string, id?: int} */
    public function getOrCreateDirectChat(int $userId, int $peerId): array
    {
        if ($userId === $peerId) {
            return ['ok' => false, 'error' => 'Không thể trò chuyện với chính mình.'];
        }
        $existing = $this->repo->findDirectConversation($userId, $peerId);
        if ($existing !== null) {
            return ['ok' => true, 'id' => $existing];
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("INSERT INTO conversation (conversation_type, name) VALUES ('DIRECT', NULL)")->execute();
            $cid = (int) $this->pdo->lastInsertId();
            $ins = $this->pdo->prepare("INSERT INTO conversation_member (conversation_id, account_id, member_role) VALUES (?, ?, 'MEMBER')");
            $ins->execute([$cid, $userId]);
            $ins->execute([$cid, $peerId]);
            $this->pdo->commit();
            return ['ok' => true, 'id' => $cid];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * @param int[] $memberIds
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function createGroupChat(int $leaderId, string $name, array $memberIds): array
    {
        $cleanName = trim($name);
        if ($cleanName === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập tên nhóm chat.'];
        }
        $ids = array_unique(array_filter(array_map('intval', $memberIds), static fn(int $x): bool => $x > 0 && $x !== $leaderId));
        if (empty($ids)) {
            return ['ok' => false, 'error' => 'Vui lòng chọn ít nhất 1 thành viên khác.'];
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("INSERT INTO conversation (conversation_type, name) VALUES ('GROUP', ?)")->execute([$cleanName]);
            $cid = (int) $this->pdo->lastInsertId();
            $this->pdo->prepare("INSERT INTO conversation_member (conversation_id, account_id, member_role) VALUES (?, ?, 'LEADER')")
                ->execute([$cid, $leaderId]);
            $ins = $this->pdo->prepare("INSERT INTO conversation_member (conversation_id, account_id, member_role) VALUES (?, ?, 'MEMBER')");
            foreach ($ids as $mid) {
                $ins->execute([$cid, $mid]);
            }
            $this->pdo->commit();
            return ['ok' => true, 'id' => $cid];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array{ok: bool, error?: string, id?: int} */
    public function sendMessage(
        int $convId,
        int $senderId,
        string $msgType,
        ?string $content,
        ?string $fileUrl = null,
        ?int $replyToId = null
    ): array {
        if (!$this->repo->isMemberOfConversation($convId, $senderId)) {
            return ['ok' => false, 'error' => 'Bạn không phải thành viên của cuộc trò chuyện này.'];
        }
        $type = in_array($msgType, ['TEXT', 'IMAGE', 'FILE'], true) ? $msgType : 'TEXT';
        $cleanContent = $content !== null ? trim($content) : null;
        if ($type === 'TEXT' && ($cleanContent === null || $cleanContent === '')) {
            return ['ok' => false, 'error' => 'Nội dung tin nhắn không được để trống.'];
        }

        $this->pdo->prepare(
            'INSERT INTO message (conversation_id, sender_id, reply_to_id, message_type, content, file_url, is_recalled, sent_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, NOW())'
        )->execute([$convId, $senderId, $replyToId ?: null, $type, $cleanContent, $fileUrl]);
        return ['ok' => true, 'id' => (int) $this->pdo->lastInsertId()];
    }

    /** @return array{ok: bool, error?: string} */
    public function recallMessage(int $messageId, int $senderId): array
    {
        $stmt = $this->pdo->prepare('SELECT sender_id FROM message WHERE id = ? LIMIT 1');
        $stmt->execute([$messageId]);
        $owner = $stmt->fetchColumn();
        if ($owner === false || (int) $owner !== $senderId) {
            return ['ok' => false, 'error' => 'Bạn chỉ có thể thu hồi tin nhắn của chính mình.'];
        }
        $this->pdo->prepare('UPDATE message SET is_recalled = 1 WHERE id = ?')->execute([$messageId]);
        return ['ok' => true];
    }

    /** @return array{ok: bool, error?: string} */
    public function leaveGroup(int $convId, int $accountId): array
    {
        $conv = $this->repo->findConversation($convId);
        if ($conv === null || $conv['conversation_type'] !== 'GROUP') {
            return ['ok' => false, 'error' => 'Chỉ có thể rời khỏi cuộc trò chuyện nhóm.'];
        }
        $this->pdo->prepare('DELETE FROM conversation_member WHERE conversation_id = ? AND account_id = ?')
            ->execute([$convId, $accountId]);
        return ['ok' => true];
    }
}
