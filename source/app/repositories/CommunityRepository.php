<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class CommunityRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Feed visibility rules:
     * - DELETED posts are never shown.
     * - HIDDEN posts are shown ONLY to their author.
     * - FRIENDS posts are shown to author and ACCEPTED friends.
     * - PUBLIC VISIBLE posts are shown to all logged-in students.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listFeed(int $viewerId, string $postType = '', bool $onlySaved = false): array
    {
        $params = [$viewerId, $viewerId, $viewerId, $viewerId, $viewerId];
        $extra = '';
        if ($postType !== '') {
            $extra .= ' AND p.post_type = ?';
            $params[] = $postType;
        }
        if ($onlySaved) {
            $extra .= ' AND ps.account_id IS NOT NULL';
        }

        $sql = "SELECT p.*, a.full_name AS author_name, a.avatar_url AS author_avatar,
                       (SELECT COUNT(*) FROM post_like pl2 WHERE pl2.post_id = p.id) AS like_count,
                       (SELECT COUNT(*) FROM comment c2 WHERE c2.post_id = p.id) AS comment_count,
                       CASE WHEN pl.account_id IS NOT NULL THEN 1 ELSE 0 END AS is_liked,
                       CASE WHEN ps.account_id IS NOT NULL THEN 1 ELSE 0 END AS is_saved
                FROM post p
                INNER JOIN account a ON a.id = p.author_id
                LEFT JOIN post_like pl ON pl.post_id = p.id AND pl.account_id = ?
                LEFT JOIN post_save ps ON ps.post_id = p.id AND ps.account_id = ?
                WHERE p.status <> 'DELETED'
                  AND (
                      p.author_id = ?
                      OR (
                          p.status = 'VISIBLE'
                          AND (
                              p.visibility = 'PUBLIC'
                              OR EXISTS (
                                  SELECT 1 FROM friendship f
                                  WHERE f.status = 'ACCEPTED'
                                    AND ((f.requester_id = ? AND f.receiver_id = p.author_id)
                                      OR (f.receiver_id = ? AND f.requester_id = p.author_id))
                              )
                          )
                      )
                  )
                  {$extra}
                ORDER BY p.created_at DESC, p.id DESC
                LIMIT 50";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $posts = $stmt->fetchAll();

        foreach ($posts as &$post) {
            $pid = (int) $post['id'];
            $post['attachments'] = $this->listAttachments($pid);
            $post['comments'] = $this->listCommentsTree($pid);
        }
        return $posts;
    }

    /** @return array<int, array<string, mixed>> */
    public function listAttachments(int $postId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM post_attachment WHERE post_id = ? ORDER BY id ASC');
        $stmt->execute([$postId]);
        return $stmt->fetchAll();
    }

    /**
     * Load comments structured into max 2 levels (level 1 + replies).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listCommentsTree(int $postId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.*, a.full_name AS author_name, m.full_name AS mentioned_name
             FROM comment c
             INNER JOIN account a ON a.id = c.author_id
             LEFT JOIN account m ON m.id = c.mentioned_account_id
             WHERE c.post_id = ?
             ORDER BY c.created_at ASC, c.id ASC'
        );
        $stmt->execute([$postId]);
        $all = $stmt->fetchAll();

        $top = [];
        $replies = [];
        foreach ($all as $c) {
            if ($c['parent_comment_id'] === null) {
                $c['replies'] = [];
                $top[(int) $c['id']] = $c;
            } else {
                $replies[] = $c;
            }
        }
        foreach ($replies as $r) {
            $pid = (int) $r['parent_comment_id'];
            if (isset($top[$pid])) {
                $top[$pid]['replies'][] = $r;
            }
        }
        return array_values($top);
    }

    /** @return array<string, mixed>|null */
    public function findFriendshipBetween(int $u1, int $u2): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM friendship
             WHERE (requester_id = ? AND receiver_id = ?) OR (requester_id = ? AND receiver_id = ?)
             LIMIT 1'
        );
        $stmt->execute([$u1, $u2, $u2, $u1]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listFriends(int $accountId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT f.id AS friendship_id, a.id, a.full_name, a.vku_email
             FROM friendship f
             INNER JOIN account a ON a.id = CASE WHEN f.requester_id = ? THEN f.receiver_id ELSE f.requester_id END
             WHERE f.status = 'ACCEPTED' AND (f.requester_id = ? OR f.receiver_id = ?)
             ORDER BY a.full_name ASC"
        );
        $stmt->execute([$accountId, $accountId, $accountId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listPendingIncomingRequests(int $accountId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT f.id AS friendship_id, f.created_at, a.id, a.full_name, a.vku_email
             FROM friendship f
             INNER JOIN account a ON a.id = f.requester_id
             WHERE f.receiver_id = ? AND f.status = 'PENDING'
             ORDER BY f.created_at DESC"
        );
        $stmt->execute([$accountId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listOtherStudents(int $excludeId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.id, a.full_name, a.vku_email
             FROM student s
             INNER JOIN account a ON a.id = s.id
             WHERE a.id <> ? AND a.status = 'ACTIVE'
             ORDER BY a.full_name ASC"
        );
        $stmt->execute([$excludeId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listConversations(int $accountId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, cm.member_role,
                    (SELECT a2.full_name FROM conversation_member cm2
                     INNER JOIN account a2 ON a2.id = cm2.account_id
                     WHERE cm2.conversation_id = c.id AND cm2.account_id <> ?
                     LIMIT 1) AS peer_name,
                    (SELECT m.content FROM message m WHERE m.conversation_id = c.id ORDER BY m.sent_at DESC, m.id DESC LIMIT 1) AS last_message,
                    (SELECT m.is_recalled FROM message m WHERE m.conversation_id = c.id ORDER BY m.sent_at DESC, m.id DESC LIMIT 1) AS last_recalled,
                    (SELECT m.sent_at FROM message m WHERE m.conversation_id = c.id ORDER BY m.sent_at DESC, m.id DESC LIMIT 1) AS last_sent_at
             FROM conversation c
             INNER JOIN conversation_member cm ON cm.conversation_id = c.id
             WHERE cm.account_id = ?
             ORDER BY COALESCE(last_sent_at, '1970-01-01') DESC, c.id DESC"
        );
        $stmt->execute([$accountId, $accountId]);
        return $stmt->fetchAll();
    }

    public function isMemberOfConversation(int $convId, int $accountId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM conversation_member WHERE conversation_id = ? AND account_id = ? LIMIT 1');
        $stmt->execute([$convId, $accountId]);
        return $stmt->fetchColumn() !== false;
    }

    /** @return array<string, mixed>|null */
    public function findConversation(int $convId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM conversation WHERE id = ? LIMIT 1');
        $stmt->execute([$convId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listConversationMembers(int $convId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT cm.*, a.full_name, a.vku_email
             FROM conversation_member cm
             INNER JOIN account a ON a.id = cm.account_id
             WHERE cm.conversation_id = ?
             ORDER BY FIELD(cm.member_role, "LEADER", "MEMBER"), a.full_name ASC'
        );
        $stmt->execute([$convId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listMessages(int $convId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, a.full_name AS sender_name,
                    rm.content AS reply_content, rm.is_recalled AS reply_recalled, ra.full_name AS reply_sender_name
             FROM message m
             INNER JOIN account a ON a.id = m.sender_id
             LEFT JOIN message rm ON rm.id = m.reply_to_id
             LEFT JOIN account ra ON ra.id = rm.sender_id
             WHERE m.conversation_id = ?
             ORDER BY m.sent_at ASC, m.id ASC
             LIMIT 200'
        );
        $stmt->execute([$convId]);
        return $stmt->fetchAll();
    }

    public function findDirectConversation(int $u1, int $u2): ?int
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.id FROM conversation c
             INNER JOIN conversation_member m1 ON m1.conversation_id = c.id AND m1.account_id = ?
             INNER JOIN conversation_member m2 ON m2.conversation_id = c.id AND m2.account_id = ?
             WHERE c.conversation_type = 'DIRECT'
             LIMIT 1"
        );
        $stmt->execute([$u1, $u2]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (int) $val : null;
    }
}
