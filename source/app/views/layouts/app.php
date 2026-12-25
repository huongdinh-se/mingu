<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Labels;

/** @var string $content */
/** @var string $pageTitle */
/** @var array<string, mixed>|null $currentUser */
/** @var array<int, array{type: string, message: string}> $flash */
$pageTitle = $pageTitle ?? 'Mingu – Dịch vụ Sinh viên VKU';
$flash = $flash ?? [];
$role = (string) ($currentUser['role'] ?? 'STUDENT');
$managedField = (string) ($currentUser['managed_field'] ?? '');
$roleLabel = match ($role) {
    'STUDENT' => 'Sinh viên',
    'MANAGER' => 'Khu vực quản lý',
    'ADMIN'   => 'Quản trị hệ thống',
    default   => 'Mingu',
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="/library/images/mingu_icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="mingu-body">
    <div class="mingu-frame">
        <header class="mingu-header">
            <div class="mingu-header-left">
                <button type="button" class="mingu-hamburger d-lg-none" id="sidebarToggle" aria-label="Mở menu">
                    <i class="bi bi-list"></i>
                </button>
                <a href="/" class="mingu-brand-group text-decoration-none">
                    <img src="/library/images/mingu_vku_icon.png" alt="VKU" class="mingu-vku-logo">
                    <span class="mingu-divider"></span>
                    <img src="/library/images/mingu_logo.png" alt="Mingu" class="mingu-logo">
                </a>
                <span class="mingu-divider d-none d-md-inline-block"></span>
                <span class="mingu-role-label d-none d-md-inline-block"><?= e($roleLabel) ?></span>
            </div>

            <?php if ($role === 'STUDENT'): ?>
                <form class="mingu-header-search d-none d-lg-flex" action="/sinh-vien/thu-tuc" method="get">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" placeholder="Tìm kiếm thủ tục, sự kiện, sách..." aria-label="Tìm kiếm">
                </form>
            <?php endif; ?>

            <div class="mingu-header-right">
                <a href="<?= $role === 'STUDENT' ? '/sinh-vien/thong-bao' : ($role === 'MANAGER' ? '/quan-ly/thong-bao' : '/quan-tri/thong-bao') ?>"
                   class="mingu-icon-btn" aria-label="Thông báo">
                    <i class="bi bi-bell"></i>
                </a>
                <div class="dropdown">
                    <button class="mingu-user-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if (!empty($currentUser['avatar_url'])): ?>
                            <img src="<?= e($currentUser['avatar_url']) ?>" alt="Avatar" class="mingu-avatar-img">
                        <?php else: ?>
                            <span class="mingu-avatar-placeholder"><i class="bi bi-person"></i></span>
                        <?php endif; ?>
                        <span class="d-none d-sm-inline"><?= e($currentUser['full_name'] ?? 'Tài khoản') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li><h6 class="dropdown-header"><?= e($currentUser['vku_email'] ?? '') ?></h6></li>
                        <?php if ($managedField !== ''): ?>
                            <li><span class="dropdown-item-text small text-muted">Lĩnh vực: <?= e(Labels::get('managed_field', $managedField)) ?></span></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="/dang-xuat" method="post" class="px-2">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                    <i class="bi bi-box-arrow-right me-1"></i>Đăng xuất
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <div class="mingu-shell">
            <aside class="mingu-sidebar" id="minguSidebar">
                <nav class="mingu-nav">
                    <?php if ($role === 'STUDENT'): ?>
                        <a href="/sinh-vien/tong-quan" class="mingu-nav-item <?= is_active_nav('/sinh-vien/tong-quan') ? 'active' : '' ?>"><i class="bi bi-house"></i><span>Tổng quan</span></a>
                        <a href="/sinh-vien/ho-so" class="mingu-nav-item <?= is_active_nav('/sinh-vien/ho-so') ? 'active' : '' ?>"><i class="bi bi-person-circle"></i><span>Hồ sơ cá nhân</span></a>
                        <a href="/sinh-vien/thu-tuc" class="mingu-nav-item <?= is_active_nav('/sinh-vien/thu-tuc') ? 'active' : '' ?>"><i class="bi bi-file-earmark-text"></i><span>Thủ tục</span></a>
                        <a href="/sinh-vien/su-kien" class="mingu-nav-item <?= is_active_nav('/sinh-vien/su-kien') ? 'active' : '' ?>"><i class="bi bi-calendar-event"></i><span>Sự kiện</span></a>
                        <a href="/sinh-vien/thu-vien" class="mingu-nav-item <?= is_active_nav('/sinh-vien/thu-vien') ? 'active' : '' ?>"><i class="bi bi-book"></i><span>Thư viện</span></a>
                        <a href="/sinh-vien/ky-tuc-xa" class="mingu-nav-item <?= is_active_nav('/sinh-vien/ky-tuc-xa') ? 'active' : '' ?>"><i class="bi bi-building"></i><span>Ký túc xá</span></a>
                        <a href="/sinh-vien/cong-dong" class="mingu-nav-item <?= is_active_nav('/sinh-vien/cong-dong') ? 'active' : '' ?>"><i class="bi bi-people"></i><span>Cộng đồng</span></a>
                        <a href="/sinh-vien/mua-ban" class="mingu-nav-item <?= is_active_nav('/sinh-vien/mua-ban') ? 'active' : '' ?>"><i class="bi bi-cart3"></i><span>Mua bán</span></a>
                        <a href="/sinh-vien/vi" class="mingu-nav-item <?= is_active_nav('/sinh-vien/vi') || is_active_nav('/sinh-vien/hoa-don') ? 'active' : '' ?>"><i class="bi bi-wallet2"></i><span>Tài chính</span></a>
                        <a href="/sinh-vien/bao-cao" class="mingu-nav-item <?= is_active_nav('/sinh-vien/bao-cao') ? 'active' : '' ?>"><i class="bi bi-flag"></i><span>Báo cáo</span></a>
                    <?php elseif ($role === 'MANAGER'): ?>
                        <a href="/quan-ly/tong-quan" class="mingu-nav-item <?= is_active_nav('/quan-ly/tong-quan') ? 'active' : '' ?>"><i class="bi bi-house"></i><span>Tổng quan</span></a>
                        <a href="/quan-ly/viec-chung" class="mingu-nav-item <?= is_active_nav('/quan-ly/viec-chung') ? 'active' : '' ?>"><i class="bi bi-briefcase"></i><span>Công việc</span></a>
                        <a href="/quan-ly/ho-so" class="mingu-nav-item <?= is_active_nav('/quan-ly/ho-so') ? 'active' : '' ?>"><i class="bi bi-person-circle"></i><span>Hồ sơ cá nhân</span></a>
                        <?php if ($managedField === 'PROCEDURE'): ?>
                            <a href="/quan-ly/thu-tuc" class="mingu-nav-item <?= is_active_nav('/quan-ly/thu-tuc') ? 'active' : '' ?>"><i class="bi bi-file-earmark-text"></i><span>Thủ tục &amp; Biểu mẫu</span></a>
                        <?php elseif ($managedField === 'EVENT'): ?>
                            <a href="/quan-ly/su-kien" class="mingu-nav-item <?= is_active_nav('/quan-ly/su-kien') ? 'active' : '' ?>"><i class="bi bi-calendar-event"></i><span>Quản lý sự kiện</span></a>
                        <?php elseif ($managedField === 'LIBRARY'): ?>
                            <a href="/quan-ly/thu-vien" class="mingu-nav-item <?= is_active_nav('/quan-ly/thu-vien') ? 'active' : '' ?>"><i class="bi bi-book"></i><span>Quản lý thư viện</span></a>
                        <?php elseif ($managedField === 'DORM'): ?>
                            <a href="/quan-ly/ky-tuc-xa" class="mingu-nav-item <?= is_active_nav('/quan-ly/ky-tuc-xa') ? 'active' : '' ?>"><i class="bi bi-building"></i><span>Quản lý ký túc xá</span></a>
                        <?php elseif ($managedField === 'MARKET'): ?>
                            <a href="/quan-ly/tranh-chap" class="mingu-nav-item <?= is_active_nav('/quan-ly/tranh-chap') ? 'active' : '' ?>"><i class="bi bi-arrow-left-right"></i><span>Giải quyết tranh chấp</span></a>
                        <?php elseif ($managedField === 'FINANCE'): ?>
                            <a href="/quan-ly/tai-chinh" class="mingu-nav-item <?= is_active_nav('/quan-ly/tai-chinh') ? 'active' : '' ?>"><i class="bi bi-cash-coin"></i><span>Quản lý tài chính</span></a>
                        <?php endif; ?>
                        <a href="/quan-ly/thong-bao" class="mingu-nav-item <?= is_active_nav('/quan-ly/thong-bao') ? 'active' : '' ?>"><i class="bi bi-bell"></i><span>Thông báo</span></a>
                    <?php elseif ($role === 'ADMIN'): ?>
                        <a href="/quan-tri/tong-quan" class="mingu-nav-item <?= is_active_nav('/quan-tri/tong-quan') ? 'active' : '' ?>"><i class="bi bi-house"></i><span>Tổng quan</span></a>
                        <a href="/quan-tri/tai-khoan" class="mingu-nav-item <?= is_active_nav('/quan-tri/tai-khoan') ? 'active' : '' ?>"><i class="bi bi-person-gear"></i><span>Tài khoản</span></a>
                        <a href="/quan-tri/hoc-vu" class="mingu-nav-item <?= is_active_nav('/quan-tri/hoc-vu') ? 'active' : '' ?>"><i class="bi bi-journal-text"></i><span>Dữ liệu học vụ</span></a>
                        <a href="/quan-tri/thu-hoi-viec" class="mingu-nav-item <?= is_active_nav('/quan-tri/thu-hoi-viec') ? 'active' : '' ?>"><i class="bi bi-arrow-counterclockwise"></i><span>Thu hồi việc</span></a>
                        <a href="/quan-tri/bao-cao" class="mingu-nav-item <?= is_active_nav('/quan-tri/bao-cao') ? 'active' : '' ?>"><i class="bi bi-flag"></i><span>Báo cáo</span></a>
                        <a href="/quan-tri/thong-bao" class="mingu-nav-item <?= is_active_nav('/quan-tri/thong-bao') ? 'active' : '' ?>"><i class="bi bi-bell"></i><span>Thông báo</span></a>
                        <a href="/quan-tri/ho-so" class="mingu-nav-item <?= is_active_nav('/quan-tri/ho-so') ? 'active' : '' ?>"><i class="bi bi-person-circle"></i><span>Hồ sơ cá nhân</span></a>
                    <?php endif; ?>
                </nav>
            </aside>
            <div class="mingu-sidebar-backdrop" id="sidebarBackdrop"></div>

            <main class="mingu-main">
                <?php require APP_ROOT . '/app/views/components/alerts.php'; ?>
                <?= $content ?>
            </main>
        </div>

        <footer class="mingu-footer">
            <div class="mingu-footer-left">
                <img src="/library/images/mingu_vku_icon.png" alt="VKU" class="mingu-footer-logo">
                <span class="mingu-divider"></span>
                <span class="mingu-footer-text">Trường Đại học Công nghệ Thông tin và Truyền thông Việt - Hàn (trực thuộc Đại học Đà Nẵng)</span>
            </div>
            <div class="mingu-footer-right">
                <a href="https://www.facebook.com/vku.udn.vn/" target="_blank" rel="noopener noreferrer" aria-label="Facebook VKU" class="mingu-social-icon"><i class="bi bi-facebook"></i></a>
                <a href="https://vku.udn.vn/" target="_blank" rel="noopener noreferrer" aria-label="Website VKU" class="mingu-social-icon"><i class="bi bi-globe"></i></a>
            </div>
        </footer>
    </div>

    <?php if ($currentUser !== null): ?>
        <?php require APP_ROOT . '/app/views/components/ai_drawer.php'; ?>
    <?php endif; ?>

    <?php require APP_ROOT . '/app/views/components/confirm_modal.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/app.js"></script>
    <?php if ($currentUser !== null): ?>
        <script src="/assets/js/ai-chat.js"></script>
    <?php endif; ?>
</body>
</html>
