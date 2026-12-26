<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\MarketService;
/** @var array<int, array<string, mixed>> $products */
/** @var array<int, array<string, mixed>> $myProducts */
/** @var int $cartCount */
/** @var int $userId */
/** @var array<string, string> $filters */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <div class="small text-muted mb-1">Sinh viên / Mua bán</div>
        <h1 class="h4 fw-bold mb-1">Mua bán sinh viên VKU</h1>
        <p class="text-secondary small mb-0">Thanh toán bằng ví sinh viên với cơ chế giữ tiền trung gian (Escrow).</p>
    </div>
    <div class="mingu-tabs">
        <a href="/sinh-vien/mua-ban" class="mingu-tab active">Tất cả mặt hàng</a>
        <a href="/sinh-vien/mua-ban/gio-hang" class="mingu-tab">Giỏ hàng &amp; Đơn mua (<?= (int) $cartCount ?>)</a>
        <a href="/sinh-vien/mua-ban/don-ban" class="mingu-tab">Đơn bán</a>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="/sinh-vien/mua-ban" class="mingu-tab <?= ($filters['category'] ?? '') === '' ? 'active' : '' ?>" style="background:<?= ($filters['category'] ?? '') === '' ? '#18181B' : '#F4F4F5' ?>;">Tất cả</a>
    <?php foreach (MarketService::CATEGORIES as $c): ?>
        <?php $isAct = ($filters['category'] ?? '') === $c; ?>
        <a href="/sinh-vien/mua-ban?category=<?= e($c) ?>" class="mingu-tab <?= $isAct ? 'active' : '' ?>" style="background:<?= $isAct ? '#18181B' : '#F4F4F5' ?>;"><?= e(Labels::get('product_category', $c)) ?></a>
    <?php endforeach; ?>
</div>

<form method="get" action="/sinh-vien/mua-ban" class="row g-2 mb-4">
    <div class="col-md-5"><input type="text" name="q" class="form-control rounded-pill" placeholder="Tìm sản phẩm..." value="<?= e($filters['q'] ?? '') ?>"></div>
    <div class="col-md-3">
        <select name="category" class="form-select rounded-pill">
            <option value="">Tất cả danh mục</option>
            <?php foreach (MarketService::CATEGORIES as $c): ?><option value="<?= e($c) ?>" <?= ($filters['category'] ?? '') === $c ? 'selected' : '' ?>><?= e(Labels::get('product_category', $c)) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="condition" class="form-select rounded-pill">
            <option value="">Tình trạng</option>
            <?php foreach (MarketService::CONDITIONS as $cd): ?><option value="<?= e($cd) ?>" <?= ($filters['condition'] ?? '') === $cd ? 'selected' : '' ?>><?= e(Labels::get('product_condition', $cd)) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><button type="submit" class="btn mingu-btn-dark mingu-btn-pill w-100">Lọc</button></div>
</form>

<div class="row g-4 mb-5">
    <div class="col-lg-8">
        <div class="row g-3">
            <?php if (empty($products)): ?>
                <div class="col-12"><div class="mingu-card text-center text-muted py-4">Không tìm thấy sản phẩm nào.</div></div>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                    <div class="col-md-6">
                        <div class="mingu-card h-100 d-flex flex-column">
                            <?php if (!empty($p['image_url'])): ?>
                                <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" class="rounded-3 mb-2 border w-100" style="height:150px;object-fit:cover;">
                            <?php endif; ?>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="mingu-badge badge-soft-neutral"><?= e(Labels::get('product_category', $p['category'])) ?></span>
                                <span class="mingu-badge <?= e(Labels::badgeClass($p['status'])) ?>"><?= e(Labels::get('product_status', $p['status'])) ?></span>
                            </div>
                            <h6 class="fw-bold mb-1"><?= e($p['name']) ?></h6>
                            <div class="h5 fw-bold text-primary mb-1"><?= e(format_vnd($p['price'])) ?></div>
                            <div class="small text-muted mb-2">
                                Người bán: <?= e($p['seller_name']) ?> • <?= e(Labels::get('product_condition', $p['condition'])) ?> • Còn <?= (int) $p['quantity'] ?>
                            </div>
                            <div class="small text-secondary mb-3"><?= e($p['description']) ?></div>
                            <div class="mt-auto">
                                <?php if ((int) $p['seller_id'] === $userId): ?>
                                    <span class="small text-muted">Sản phẩm của bạn</span>
                                <?php elseif ($p['status'] === 'IN_STOCK' && (int) $p['quantity'] > 0): ?>
                                    <form action="/sinh-vien/mua-ban/gio-hang/them" method="post" class="d-flex gap-2">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                        <input type="number" name="quantity" min="1" max="<?= (int) $p['quantity'] ?>" value="1" class="form-control form-control-sm" style="width:70px;">
                                        <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill flex-grow-1">Thêm vào giỏ</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-4">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Đăng bán sản phẩm</h5>
            <form action="/sinh-vien/mua-ban/san-pham" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="mb-2"><input type="text" name="name" class="form-control form-control-sm rounded-3" placeholder="Tên sản phẩm *" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <select name="category" class="form-select form-select-sm rounded-3">
                            <?php foreach (MarketService::CATEGORIES as $c): ?><option value="<?= e($c) ?>"><?= e(Labels::get('product_category', $c)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="condition" class="form-select form-select-sm rounded-3">
                            <?php foreach (MarketService::CONDITIONS as $cd): ?><option value="<?= e($cd) ?>"><?= e(Labels::get('product_condition', $cd)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><input type="number" name="price" min="0" step="1000" class="form-control form-control-sm rounded-3" placeholder="Giá bán (đ) *" required></div>
                    <div class="col-6"><input type="number" name="quantity" min="1" value="1" class="form-control form-control-sm rounded-3" placeholder="Số lượng *" required></div>
                </div>
                <div class="mb-2"><input type="text" name="delivery_method" class="form-control form-control-sm rounded-3" value="Giao trực tiếp" placeholder="Cách giao hàng"></div>
                <div class="mb-2"><input type="text" name="pickup_address" class="form-control form-control-sm rounded-3" placeholder="Địa chỉ nhận hàng"></div>
                <div class="mb-2"><textarea name="description" rows="2" class="form-control form-control-sm rounded-3" placeholder="Mô tả *" required></textarea></div>
                <div class="mb-2"><label class="form-label small fw-semibold mb-1">Ảnh sản phẩm</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3"></div>
                <div class="mb-3"><input type="url" name="image_url" class="form-control form-control-sm rounded-3" placeholder="Hoặc dán URL ảnh sản phẩm"></div>
                <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-sm w-100">Đăng sản phẩm</button>
            </form>
        </div>

        <div class="mingu-card">
            <h6 class="fw-bold mb-2">Sản phẩm của tôi (<?= count($myProducts) ?>)</h6>
            <?php if (empty($myProducts)): ?>
                <div class="small text-muted">Chưa đăng sản phẩm nào.</div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($myProducts as $mp): ?>
                        <div class="d-flex justify-content-between align-items-center small border rounded-3 p-2 bg-light">
                            <div><strong><?= e($mp['name']) ?></strong><div class="text-muted"><?= e(format_vnd($mp['price'])) ?> • SL: <?= (int) $mp['quantity'] ?></div></div>
                            <form action="/sinh-vien/mua-ban/san-pham/<?= (int) $mp['id'] ?>/an-hien" method="post">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-2"><?= $mp['status'] === 'HIDDEN' ? 'Hiện' : 'Ẩn' ?></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
