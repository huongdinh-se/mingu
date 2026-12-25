<?php
declare(strict_types=1);
/** @var string $content */
/** @var string $pageTitle */
/** @var array<int, array{type: string, message: string}> $flash */
$pageTitle = $pageTitle ?? 'Mingu – Dịch vụ Sinh viên VKU';
$flash = $flash ?? [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="/library/images/mingu_icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="mingu-body mingu-public-body">
    <div class="mingu-frame">
        <header class="mingu-header">
            <div class="mingu-header-left">
                <a href="/" class="mingu-brand-group text-decoration-none">
                    <img src="/library/images/mingu_vku_icon.png" alt="VKU" class="mingu-vku-logo">
                    <span class="mingu-divider"></span>
                    <img src="/library/images/mingu_logo.png" alt="Mingu" class="mingu-logo">
                </a>
                <span class="mingu-divider d-none d-sm-inline-block"></span>
                <a href="/gioi-thieu" class="mingu-header-link d-none d-sm-inline-block">Giới thiệu</a>
            </div>
            <div class="mingu-header-right">
                <a href="/dang-nhap" class="btn mingu-btn-dark mingu-btn-pill">
                    Đăng nhập <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </header>

        <main class="mingu-public-main">
            <?php require APP_ROOT . '/app/views/components/alerts.php'; ?>
            <?= $content ?>
        </main>

        <footer class="mingu-footer">
            <div class="mingu-footer-left">
                <img src="/library/images/mingu_vku_icon.png" alt="VKU" class="mingu-footer-logo">
                <span class="mingu-divider"></span>
                <span class="mingu-footer-text">Trường Đại học Công nghệ Thông tin và Truyền thông Việt - Hàn (trực thuộc Đại học Đà Nẵng)</span>
            </div>
            <div class="mingu-footer-right">
                <a href="https://www.facebook.com/vku.udn.vn/" target="_blank" rel="noopener noreferrer" aria-label="Facebook VKU" class="mingu-social-icon">
                    <i class="bi bi-facebook"></i>
                </a>
                <a href="https://vku.udn.vn/" target="_blank" rel="noopener noreferrer" aria-label="Website VKU" class="mingu-social-icon">
                    <i class="bi bi-globe"></i>
                </a>
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/app.js"></script>
</body>
</html>
