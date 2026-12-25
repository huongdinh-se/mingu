<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\CommunityRepository;
use App\Services\CommunityService;
use RuntimeException;

final class StudentCommunityController extends Controller
{
    public function feed(): void
    {
        $userId = (int) Auth::id();
        $postType = trim((string) ($_GET['type'] ?? ''));
        $onlySaved = ($_GET['saved'] ?? '') === '1';

        $repo = new CommunityRepository();
        $this->render('student/community', [
            'pageTitle'    => 'Cộng đồng sinh viên – Mingu',
            'posts'        => $repo->listFeed($userId, $postType, $onlySaved),
            'postType'     => $postType,
            'onlySaved'    => $onlySaved,
            'userId'       => $userId,
        ], 'app');
    }

    public function createPost(): void
    {
        $attachments = [];
        if (isset($_FILES['attachment']) && is_array($_FILES['attachment']) && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $ext = strtolower(pathinfo((string) ($_FILES['attachment']['name'] ?? ''), PATHINFO_EXTENSION));
                $isVideo = in_array($ext, ['mp4', 'webm'], true);
                $url = Uploader::store(
                    $_FILES['attachment'],
                    'community',
                    $isVideo ? Uploader::VIDEO_TYPES : Uploader::IMAGE_TYPES,
                    (int) app_config('upload.max_bytes', 5242880)
                );
                $attachments[] = ['file_type' => $isVideo ? 'VIDEO' : 'IMAGE', 'file_url' => $url];
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/sinh-vien/cong-dong');
                return;
            }
        }

        $res = (new CommunityService())->createPost(
            (int) Auth::id(),
            (string) ($_POST['post_type'] ?? 'OTHER'),
            (string) ($_POST['title'] ?? ''),
            (string) ($_POST['content'] ?? ''),
            (string) ($_POST['visibility'] ?? 'PUBLIC'),
            $attachments
        );
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã đăng bài viết mới.' : ($res['error'] ?? 'Lỗi đăng bài.'));
        $this->redirect('/sinh-vien/cong-dong');
    }

    public function setPostStatus(string $id): void
    {
        $status = (string) ($_POST['status'] ?? '');
        $res = (new CommunityService())->setPostStatusByOwner((int) $id, (int) Auth::id(), $status);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã cập nhật trạng thái bài viết.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/cong-dong');
    }

    public function toggleLike(string $id): void
    {
        (new CommunityService())->toggleLike((int) $id, (int) Auth::id());
        $this->redirect('/sinh-vien/cong-dong');
    }

    public function toggleSave(string $id): void
    {
        (new CommunityService())->toggleSave((int) $id, (int) Auth::id());
        $this->redirect('/sinh-vien/cong-dong');
    }

    public function addComment(string $id): void
    {
        $parentId = !empty($_POST['parent_comment_id']) ? (int) $_POST['parent_comment_id'] : null;
        $mentionId = !empty($_POST['mentioned_account_id']) ? (int) $_POST['mentioned_account_id'] : null;
        $res = (new CommunityService())->addComment((int) $id, (int) Auth::id(), (string) ($_POST['content'] ?? ''), $parentId, $mentionId);
        if (!$res['ok']) {
            self::flash('danger', $res['error'] ?? 'Không thể bình luận.');
        }
        $this->redirect('/sinh-vien/cong-dong');
    }

    public function chat(): void
    {
        $userId = (int) Auth::id();
        $activeConvId = (int) ($_GET['c'] ?? 0);
        $repo = new CommunityRepository();

        $conversations = $repo->listConversations($userId);
        if ($activeConvId === 0 && !empty($conversations)) {
            $activeConvId = (int) $conversations[0]['id'];
        }

        $activeConv = null;
        $messages = [];
        $members = [];
        if ($activeConvId > 0 && $repo->isMemberOfConversation($activeConvId, $userId)) {
            $activeConv = $repo->findConversation($activeConvId);
            $messages = $repo->listMessages($activeConvId);
            $members = $repo->listConversationMembers($activeConvId);
        }

        $this->render('student/chat', [
            'pageTitle'     => 'Bạn bè & Trò chuyện – Mingu',
            'userId'        => $userId,
            'friends'       => $repo->listFriends($userId),
            'incomingReqs'  => $repo->listPendingIncomingRequests($userId),
            'otherStudents' => $repo->listOtherStudents($userId),
            'conversations' => $conversations,
            'activeConv'    => $activeConv,
            'messages'      => $messages,
            'members'       => $members,
        ], 'app');
    }

    public function sendFriendRequest(): void
    {
        $res = (new CommunityService())->sendFriendRequest((int) Auth::id(), (int) ($_POST['receiver_id'] ?? 0));
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi lời mời kết bạn.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/tro-chuyen');
    }

    public function respondFriendRequest(string $id): void
    {
        $accept = ($_POST['decision'] ?? '') === 'accept';
        $res = (new CommunityService())->respondFriendRequest((int) $id, (int) Auth::id(), $accept);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($accept ? 'Đã chấp nhận kết bạn.' : 'Đã từ chối lời mời.') : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/tro-chuyen');
    }

    public function startDirectChat(): void
    {
        $res = (new CommunityService())->getOrCreateDirectChat((int) Auth::id(), (int) ($_POST['peer_id'] ?? 0));
        if (!$res['ok']) {
            self::flash('danger', $res['error'] ?? 'Lỗi mở hội thoại.');
            $this->redirect('/sinh-vien/tro-chuyen');
            return;
        }
        $this->redirect('/sinh-vien/tro-chuyen?c=' . (int) $res['id']);
    }

    public function createGroup(): void
    {
        $memberIds = isset($_POST['member_ids']) && is_array($_POST['member_ids']) ? $_POST['member_ids'] : [];
        $res = (new CommunityService())->createGroupChat((int) Auth::id(), (string) ($_POST['name'] ?? ''), $memberIds);
        if (!$res['ok']) {
            self::flash('danger', $res['error'] ?? 'Không thể tạo nhóm.');
            $this->redirect('/sinh-vien/tro-chuyen');
            return;
        }
        $this->redirect('/sinh-vien/tro-chuyen?c=' . (int) $res['id']);
    }

    public function sendMessage(string $id): void
    {
        $convId = (int) $id;
        $msgType = 'TEXT';
        $fileUrl = null;
        if (isset($_FILES['file']) && is_array($_FILES['file']) && (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $ext = strtolower(pathinfo((string) ($_FILES['file']['name'] ?? ''), PATHINFO_EXTENSION));
                $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
                $msgType = $isImg ? 'IMAGE' : 'FILE';
                $fileUrl = Uploader::store($_FILES['file'], 'chat', $isImg ? Uploader::IMAGE_TYPES : Uploader::DOC_TYPES, (int) app_config('upload.max_bytes', 5242880));
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/sinh-vien/tro-chuyen?c=' . $convId);
                return;
            }
        }
        $replyTo = !empty($_POST['reply_to_id']) ? (int) $_POST['reply_to_id'] : null;
        $res = (new CommunityService())->sendMessage($convId, (int) Auth::id(), $msgType, (string) ($_POST['content'] ?? ''), $fileUrl, $replyTo);
        if (!$res['ok']) {
            self::flash('danger', $res['error'] ?? 'Không thể gửi tin nhắn.');
        }
        $this->redirect('/sinh-vien/tro-chuyen?c=' . $convId);
    }

    public function recallMessage(string $id): void
    {
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $res = (new CommunityService())->recallMessage((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã thu hồi tin nhắn.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/tro-chuyen' . ($convId > 0 ? '?c=' . $convId : ''));
    }

    public function leaveGroup(string $id): void
    {
        $res = (new CommunityService())->leaveGroup((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã rời khỏi nhóm chat.' : ($res['error'] ?? 'Lỗi.'));
        $this->redirect('/sinh-vien/tro-chuyen');
    }
}
