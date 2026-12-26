<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\CommunityService;
/** @var array<int, array<string, mixed>> $posts */
/** @var string $postType */
/** @var bool $onlySaved */
/** @var int $userId */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <div class="small text-muted mb-1">Sinh viên / Cộng đồng</div>
        <h1 class="h4 fw-bold mb-1">Cộng đồng sinh viên VKU</h1>
        <p class="text-secondary small mb-0">Đăng bài, tương tác, lưu bài và bình luận tối đa 2 cấp.</p>
    </div>
    <div class="mingu-tabs">
        <a href="/sinh-vien/cong-dong" class="mingu-tab <?= !$onlySaved ? 'active' : '' ?>">Bảng tin</a>
        <a href="/sinh-vien/cong-dong?saved=1" class="mingu-tab <?= $onlySaved ? 'active' : '' ?>">Đã lưu</a>
        <a href="/sinh-vien/tro-chuyen" class="mingu-tab">Trò chuyện &amp; Bạn bè</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="mingu-card mb-4">
            <h5 class="fw-bold mb-3">Đăng bài viết mới</h5>
            <form action="/sinh-vien/cong-dong/bai-viet" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="row g-2 mb-2">
                    <div class="col-sm-4">
                        <select name="post_type" class="form-select form-select-sm rounded-3">
                            <?php foreach (CommunityService::POST_TYPES as $t): ?>
                                <option value="<?= e($t) ?>"><?= e(Labels::get('post_type', $t)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <select name="visibility" class="form-select form-select-sm rounded-3">
                            <option value="PUBLIC">Công khai</option>
                            <option value="FRIENDS">Bạn bè</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" class="form-control form-control-sm rounded-3">
                    </div>
                </div>
                <div class="mb-2"><input type="text" name="title" class="form-control form-control-sm rounded-3" placeholder="Tiêu đề bài viết (tùy chọn)"></div>
                <div class="mb-2"><input type="url" name="attachment_url" class="form-control form-control-sm rounded-3" placeholder="Hoặc dán URL ảnh/video để tải về lưu trữ nội bộ (tùy chọn)"></div>
                <div class="mb-3"><textarea name="content" rows="3" class="form-control form-control-sm rounded-3" placeholder="Bạn muốn chia sẻ điều gì hôm nay?" required></textarea></div>
                <div class="d-flex justify-content-end"><button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-4">Đăng bài</button></div>
            </form>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="/sinh-vien/cong-dong" class="btn btn-sm <?= !$onlySaved && $postType === '' ? 'mingu-btn-dark' : 'mingu-btn-outline' ?> rounded-pill">Tất cả</a>
            <a href="/sinh-vien/cong-dong?saved=1" class="btn btn-sm <?= $onlySaved ? 'mingu-btn-dark' : 'mingu-btn-outline' ?> rounded-pill"><i class="bi bi-bookmark me-1"></i>Đã lưu</a>
            <?php foreach (CommunityService::POST_TYPES as $t): ?>
                <a href="/sinh-vien/cong-dong?type=<?= e($t) ?>" class="btn btn-sm <?= $postType === $t ? 'mingu-btn-dark' : 'mingu-btn-outline' ?> rounded-pill"><?= e(Labels::get('post_type', $t)) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($posts)): ?>
            <div class="mingu-card text-center text-muted py-4">Chưa có bài viết nào hiển thị.</div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($posts as $p): ?>
                    <article class="mingu-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-bold"><?= e($p['author_name']) ?></div>
                                <div class="small text-muted">
                                    <?= e(format_datetime($p['created_at'])) ?> •
                                    <?= e(Labels::get('post_type', $p['post_type'])) ?> •
                                    <?= e(Labels::get('post_visibility', $p['visibility'])) ?>
                                    <?php if ($p['status'] === 'HIDDEN'): ?>
                                        <span class="mingu-badge badge-soft-warning ms-1">Đã ẩn (chỉ bạn thấy)</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ((int) $p['author_id'] === $userId): ?>
                                <div class="d-flex gap-1">
                                    <form action="/sinh-vien/cong-dong/bai-viet/<?= (int) $p['id'] ?>/trang-thai" method="post" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="status" value="<?= $p['status'] === 'HIDDEN' ? 'VISIBLE' : 'HIDDEN' ?>">
                                        <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-2"><?= $p['status'] === 'HIDDEN' ? 'Hiện' : 'Ẩn' ?></button>
                                    </form>
                                    <form action="/sinh-vien/cong-dong/bai-viet/<?= (int) $p['id'] ?>/trang-thai" method="post" class="d-inline">
                                        <?= Csrf::field() ?><input type="hidden" name="status" value="DELETED">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" data-confirm="Xóa bài viết này?">Xóa</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($p['title'])): ?><h6 class="fw-bold mb-1"><?= e($p['title']) ?></h6><?php endif; ?>
                        <p class="mb-2"><?= nl2br(e($p['content'])) ?></p>

                        <?php foreach ($p['attachments'] as $att): ?>
                            <?php if ($att['file_type'] === 'IMAGE'): ?>
                                <img src="<?= e($att['file_url']) ?>" alt="Đính kèm" class="img-fluid rounded-3 border mb-2" style="max-height:360px;">
                            <?php else: ?>
                                <video src="<?= e($att['file_url']) ?>" controls class="w-100 rounded-3 border mb-2" style="max-height:360px;"></video>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <div class="d-flex gap-3 align-items-center border-top border-bottom py-2 my-2 small">
                            <form action="/sinh-vien/cong-dong/bai-viet/<?= (int) $p['id'] ?>/thich" method="post" class="d-inline">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent <?= $p['is_liked'] ? 'text-danger fw-bold' : 'text-secondary' ?>">
                                    <i class="bi <?= $p['is_liked'] ? 'bi-heart-fill' : 'bi-heart' ?> me-1"></i>Thả tim (<?= (int) $p['like_count'] ?>)
                                </button>
                            </form>
                            <form action="/sinh-vien/cong-dong/bai-viet/<?= (int) $p['id'] ?>/luu" method="post" class="d-inline">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent <?= $p['is_saved'] ? 'text-primary fw-bold' : 'text-secondary' ?>">
                                    <i class="bi <?= $p['is_saved'] ? 'bi-bookmark-fill' : 'bi-bookmark' ?> me-1"></i><?= $p['is_saved'] ? 'Đã lưu' : 'Lưu bài' ?>
                                </button>
                            </form>
                            <span class="text-secondary"><i class="bi bi-chat me-1"></i>Bình luận (<?= (int) $p['comment_count'] ?>)</span>
                        </div>

                        <!-- Comments (max 2 levels) -->
                        <div class="d-flex flex-column gap-2 mb-2">
                            <?php foreach ($p['comments'] as $c): ?>
                                <div class="bg-light rounded-3 px-3 py-2 small">
                                    <strong><?= e($c['author_name']) ?>:</strong> <?= e($c['content']) ?>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= e(format_datetime($c['created_at'])) ?></div>
                                    <?php if (!empty($c['replies'])): ?>
                                        <div class="ms-3 mt-2 d-flex flex-column gap-1 border-start ps-2">
                                            <?php foreach ($c['replies'] as $rp): ?>
                                                <div>
                                                    <strong><?= e($rp['author_name']) ?>:</strong>
                                                    <?php if (!empty($rp['mentioned_name'])): ?><span class="text-primary">@<?= e($rp['mentioned_name']) ?></span> <?php endif; ?>
                                                    <?= e($rp['content']) ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <form action="/sinh-vien/cong-dong/bai-viet/<?= (int) $p['id'] ?>/binh-luan" method="post" class="d-flex gap-1 mt-2">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="parent_comment_id" value="<?= (int) $c['id'] ?>">
                                        <input type="hidden" name="mentioned_account_id" value="<?= (int) $c['author_id'] ?>">
                                        <input type="text" name="content" class="form-control form-control-sm rounded-pill" placeholder="Trả lời <?= e($c['author_name']) ?>..." required>
                                        <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-2">Gửi</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <form action="/sinh-vien/cong-dong/bai-viet/<?= (int) $p['id'] ?>/binh-luan" method="post" class="d-flex gap-2">
                            <?= Csrf::field() ?>
                            <input type="text" name="content" class="form-control form-control-sm rounded-pill" placeholder="Viết bình luận..." required>
                            <button type="submit" class="btn btn-sm mingu-btn-dark rounded-pill px-3">Gửi</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="mingu-card">
            <h5 class="fw-bold mb-2">Mẹo tương tác</h5>
            <ul class="small text-secondary ps-3 mb-0">
                <li>Bài viết bị ẩn chỉ hiển thị với chính tác giả.</li>
                <li>Bình luận hỗ trợ tối đa <strong>2 cấp</strong> (có gắn thẻ người được phản hồi).</li>
                <li>Trò chuyện cá nhân và nhóm <strong>không yêu cầu</strong> phải là bạn bè.</li>
            </ul>
        </div>
    </div>
</div>
