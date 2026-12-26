<?php
declare(strict_types=1);
use App\Core\Csrf;
/** @var int $userId */
/** @var array<int, array<string, mixed>> $friends */
/** @var array<int, array<string, mixed>> $incomingReqs */
/** @var array<int, array<string, mixed>> $otherStudents */
/** @var array<int, array<string, mixed>> $conversations */
/** @var array<string, mixed>|null $activeConv */
/** @var array<int, array<string, mixed>> $messages */
/** @var array<int, array<string, mixed>> $members */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <div class="small text-muted mb-1"><a href="/sinh-vien/cong-dong" class="text-decoration-none text-muted">Cộng đồng</a> / Bạn bè &amp; Trò chuyện</div>
        <h1 class="h4 fw-bold mb-1">Bạn bè &amp; Trò chuyện</h1>
        <p class="text-secondary small mb-0">Nhắn tin cá nhân hoặc nhóm không yêu cầu phải là bạn bè.</p>
    </div>
    <div class="mingu-tabs">
        <a href="/sinh-vien/cong-dong" class="mingu-tab">Bảng tin</a>
        <a href="/sinh-vien/cong-dong?saved=1" class="mingu-tab">Đã lưu</a>
        <a href="/sinh-vien/tro-chuyen" class="mingu-tab active">Trò chuyện &amp; Bạn bè</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="mingu-card">
            <h6 class="fw-bold mb-2">Hội thoại của tôi (<?= count($conversations) ?>)</h6>
            <?php if (empty($conversations)): ?>
                <p class="small text-muted mb-0">Chưa có cuộc trò chuyện nào.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-1">
                    <?php foreach ($conversations as $c): ?>
                        <?php $title = $c['conversation_type'] === 'GROUP' ? ($c['name'] ?: 'Nhóm chat') : ($c['peer_name'] ?: 'Hội thoại cá nhân'); ?>
                        <a href="/sinh-vien/tro-chuyen?c=<?= (int) $c['id'] ?>"
                           class="p-2 rounded-3 text-decoration-none <?= ($activeConv && (int) $activeConv['id'] === (int) $c['id']) ? 'bg-dark text-white' : 'bg-light text-dark' ?>">
                            <div class="fw-semibold small d-flex justify-content-between">
                                <span><?= $c['conversation_type'] === 'GROUP' ? '<i class="bi bi-people me-1"></i>' : '' ?><?= e($title) ?></span>
                            </div>
                            <div class="small text-truncate opacity-75">
                                <?= $c['last_recalled'] ? 'Tin nhắn đã thu hồi' : e($c['last_message'] ?: 'Chưa có tin nhắn') ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="mingu-card">
            <h6 class="fw-bold mb-2">Tạo chat cá nhân / nhóm</h6>
            <form action="/sinh-vien/tro-chuyen/ca-nhan" method="post" class="d-flex gap-1 mb-3">
                <?= Csrf::field() ?>
                <select name="peer_id" class="form-select form-select-sm rounded-3" required>
                    <option value="">-- Chat cá nhân với --</option>
                    <?php foreach ($otherStudents as $st): ?>
                        <option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm mingu-btn-dark rounded-pill px-2 text-nowrap">Mở</button>
            </form>
            <form action="/sinh-vien/tro-chuyen/nhom" method="post">
                <?= Csrf::field() ?>
                <input type="text" name="name" class="form-control form-control-sm rounded-3 mb-2" placeholder="Tên nhóm chat *" required>
                <div class="mb-2 d-flex flex-column gap-1" style="max-height:110px;overflow-y:auto;">
                    <?php foreach ($otherStudents as $st): ?>
                        <label class="form-check small"><input class="form-check-input" type="checkbox" name="member_ids[]" value="<?= (int) $st['id'] ?>"> <?= e($st['full_name']) ?></label>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill w-100">Tạo nhóm chat</button>
            </form>
        </div>

        <div class="mingu-card">
            <h6 class="fw-bold mb-2">Kết bạn (<?= count($friends) ?> bạn)</h6>
            <form action="/sinh-vien/ban-be/gui" method="post" class="d-flex gap-1 mb-3">
                <?= Csrf::field() ?>
                <select name="receiver_id" class="form-select form-select-sm rounded-3" required>
                    <option value="">-- Gửi lời mời --</option>
                    <?php foreach ($otherStudents as $st): ?>
                        <option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-2">Gửi</button>
            </form>
            <?php if (!empty($incomingReqs)): ?>
                <div class="small fw-semibold mb-1">Lời mời đang chờ:</div>
                <?php foreach ($incomingReqs as $ir): ?>
                    <div class="d-flex justify-content-between align-items-center small bg-light p-2 rounded-2 mb-1">
                        <span><?= e($ir['full_name']) ?></span>
                        <div class="d-flex gap-1">
                            <form action="/sinh-vien/ban-be/<?= (int) $ir['friendship_id'] ?>/phan-hoi" method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="decision" value="accept"><button class="btn btn-sm btn-success py-0 px-2">Nhận</button></form>
                            <form action="/sinh-vien/ban-be/<?= (int) $ir['friendship_id'] ?>/phan-hoi" method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="decision" value="reject"><button class="btn btn-sm btn-outline-danger py-0 px-2">Từ chối</button></form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="mingu-card d-flex flex-column" style="min-height:520px;">
            <?php if ($activeConv === null): ?>
                <div class="my-auto text-center text-muted">Chọn một hội thoại hoặc tạo chat mới ở cột bên trái.</div>
            <?php else: ?>
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-0">
                            <?= e($activeConv['conversation_type'] === 'GROUP' ? ($activeConv['name'] ?: 'Nhóm chat') : 'Hội thoại cá nhân') ?>
                        </h5>
                        <div class="small text-muted"><?= count($members) ?> thành viên</div>
                    </div>
                    <?php if ($activeConv['conversation_type'] === 'GROUP'): ?>
                        <form action="/sinh-vien/tro-chuyen/<?= (int) $activeConv['id'] ?>/roi-nhom" method="post">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-confirm="Rời khỏi nhóm chat này?">Rời nhóm</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="flex-grow-1 overflow-auto d-flex flex-column gap-2 mb-3" style="max-height:380px;">
                    <?php if (empty($messages)): ?>
                        <div class="text-center text-muted small py-4">Hãy gửi tin nhắn đầu tiên!</div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <?php $mine = (int) $m['sender_id'] === $userId; ?>
                            <div class="d-flex flex-column <?= $mine ? 'align-items-end' : 'align-items-start' ?>">
                                <div class="small text-muted mb-1"><?= e($m['sender_name']) ?> • <?= e(format_datetime($m['sent_at'])) ?></div>
                                <div class="rounded-3 px-3 py-2 <?= $mine ? 'bg-dark text-white' : 'bg-light border' ?>" style="max-width:80%;">
                                    <?php if ($m['is_recalled']): ?>
                                        <em class="opacity-75"><i class="bi bi-slash-circle me-1"></i>Tin nhắn đã thu hồi</em>
                                    <?php else: ?>
                                        <?php if (!empty($m['reply_to_id'])): ?>
                                            <div class="small opacity-75 border-start border-2 ps-2 mb-1">
                                                Trả lời <?= e($m['reply_sender_name']) ?>: <?= $m['reply_recalled'] ? 'Tin đã thu hồi' : e($m['reply_content']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($m['content'])): ?><div><?= nl2br(e($m['content'])) ?></div><?php endif; ?>
                                        <?php if (!empty($m['file_url'])): ?>
                                            <?php if ($m['message_type'] === 'IMAGE'): ?>
                                                <img src="<?= e($m['file_url']) ?>" alt="Ảnh" class="img-fluid rounded-2 mt-1" style="max-height:220px;">
                                            <?php else: ?>
                                                <a href="<?= e($m['file_url']) ?>" target="_blank" rel="noopener" class="small <?= $mine ? 'text-info' : '' ?>">Tải tệp đính kèm</a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($mine && !$m['is_recalled']): ?>
                                    <form action="/sinh-vien/tro-chuyen/tin-nhan/<?= (int) $m['id'] ?>/thu-hoi" method="post" class="mt-1">
                                        <?= Csrf::field() ?><input type="hidden" name="conversation_id" value="<?= (int) $activeConv['id'] ?>">
                                        <button type="submit" class="btn btn-link btn-sm p-0 text-muted small">Thu hồi</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <form action="/sinh-vien/tro-chuyen/<?= (int) $activeConv['id'] ?>/gui" method="post" enctype="multipart/form-data" class="border-top pt-2 d-flex gap-2 align-items-center">
                    <?= Csrf::field() ?>
                    <input type="text" name="content" class="form-control form-control-sm rounded-pill" placeholder="Nhập tin nhắn...">
                    <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx" class="form-control form-control-sm" style="max-width:170px;">
                    <button type="submit" class="btn btn-sm mingu-btn-navy rounded-pill px-3">Gửi</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
