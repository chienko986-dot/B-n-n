<?php
$formatPrice = fn($price) => number_format($price, 0, ',', '.') . 'đ';

$categories = $categories ?? [];
$dishes = $dishes ?? [];

$categoryCounts = array_count_values(array_column($dishes, 'category'));

$flash = get_flash();

$steps = [
    ['icon' => 'bi-hand-index-thumb', 'title' => 'Chọn món yêu thích', 'desc' => 'Lướt thực đơn, thêm món vào giỏ chỉ với một chạm.'],
    ['icon' => 'bi-credit-card-2-front', 'title' => 'Thanh toán dễ dàng', 'desc' => 'Thanh toán khi nhận hàng hoặc chuyển khoản, ví điện tử.'],
    ['icon' => 'bi-scooter', 'title' => 'Nhận món tận cửa', 'desc' => 'Tài xế giao trong 20 phút, món nóng hổi, chuẩn vị.'],
];
?>

<?php if ($flash): ?>
    <div class="container" style="margin-top: 1rem;">
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> shop-alert" role="alert">
            <i class="bi <?= $flash['type'] === 'error' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?>"></i>
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    </div>
<?php endif; ?>

<section class="hero-wrap">
    <div class="container">
        <div class="hero">
            <div class="hero-copy">
                <span class="hero-badge">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Giao nhanh trong 20 phút
                </span>
                <h1 class="hero-title">
                    Món ngon <span>chuẩn vị</span><br>
                    giao tận cửa nhà
                </h1>
                <p class="hero-desc">
                    Hàng trăm món ăn từ những căn bếp tận tâm, sẵn sàng phục vụ bạn
                    mỗi ngày. Đặt món dễ dàng, giao nhanh, ăn là mê.
                </p>

                <div class="hero-actions">
                    <a href="#thuc-don" class="btn btn-brand btn-lg">
                        Đặt món ngay <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="#thuc-don" class="btn btn-ghost btn-lg">
                        <i class="bi bi-play-circle"></i> Xem thực đơn
                    </a>
                </div>

                <div class="hero-stats">
                    <div>
                        <strong>500+</strong>
                        <span>Món ngon</span>
                    </div>
                    <div>
                        <strong>4.9/5</strong>
                        <span>Khách hài lòng</span>
                    </div>
                    <div>
                        <strong>20 phút</strong>
                        <span>Giao tận nơi</span>
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <span class="hero-blob"></span>
                <span class="hero-blob hero-blob-2"></span>
                <span class="hero-spark spark-1"><i class="bi bi-stars"></i></span>
                <span class="hero-spark spark-2"><i class="bi bi-heart-fill"></i></span>
                <span class="hero-spark spark-3"><i class="bi bi-stars"></i></span>
                <span class="hero-sticker sticker-1">Freeship<b>99K+</b></span>
                <span class="hero-sticker sticker-2">Ngon<b>hết sảy</b></span>
                <span class="plate-ring"></span>
                <div class="plate">
                    <img src="<?= BASE_URL ?>assets/images/hero-bowl.jpg" alt="Món ngon nổi bật của AnLaMe" loading="eager"
                        onerror="this.style.display='none'">
                </div>
                <div class="float-card float-rating">
                    <span class="float-icon float-icon-star"><i class="bi bi-star-fill"></i></span>
                    <div>
                        <strong>4.9</strong>
                        <small>12.000+ đánh giá</small>
                    </div>
                </div>
                <div class="float-card float-ship">
                    <span class="float-icon float-icon-truck"><i class="bi bi-scooter"></i></span>
                    <div>
                        <strong>20 phút</strong>
                        <small>Giao hàng siêu tốc</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="feature-strip-wrap">
    <div class="container">
        <div class="feature-strip">
            <div class="feature-item">
                <span class="feature-icon"><i class="bi bi-truck"></i></span>
                <div>
                    <h6>Miễn phí giao hàng</h6>
                    <p>Cho đơn từ 99.000đ</p>
                </div>
            </div>
            <div class="feature-item">
                <span class="feature-icon"><i class="bi bi-clock-history"></i></span>
                <div>
                    <h6>Giao nhanh 20 phút</h6>
                    <p>Cam kết đúng giờ</p>
                </div>
            </div>
            <div class="feature-item">
                <span class="feature-icon"><i class="bi bi-shield-check"></i></span>
                <div>
                    <h6>An toàn vệ sinh</h6>
                    <p>Bếp đạt chuẩn 5 sao</p>
                </div>
            </div>
            <div class="feature-item">
                <span class="feature-icon"><i class="bi bi-headset"></i></span>
                <div>
                    <h6>Hỗ trợ 24/7</h6>
                    <p>Luôn sẵn sàng giúp bạn</p>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="marquee-wrap" aria-hidden="true">
    <div class="marquee">
        <div class="marquee-track">
            <div class="marquee-group">
                <span>Món ngon mỗi ngày</span><i class="bi bi-stars"></i>
                <span>Giao nhanh 20 phút</span><i class="bi bi-stars"></i>
                <span>Ăn là mê</span><i class="bi bi-stars"></i>
                <span>Ưu đãi mỗi ngày</span><i class="bi bi-stars"></i>
            </div>
            <div class="marquee-group">
                <span>Món ngon mỗi ngày</span><i class="bi bi-stars"></i>
                <span>Giao nhanh 20 phút</span><i class="bi bi-stars"></i>
                <span>Ăn là mê</span><i class="bi bi-stars"></i>
                <span>Ưu đãi mỗi ngày</span><i class="bi bi-stars"></i>
            </div>
        </div>
    </div>
</div>

<section class="section" id="danh-muc">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Danh mục</span>
                <h2 class="section-title">Bạn đang thèm món gì?</h2>
            </div>
            <a href="#thuc-don" class="section-link">Xem tất cả <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="cat-grid">
            <?php foreach ($categories as $category): ?>
                <a href="#thuc-don" class="cat-card" data-filter="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <span class="cat-icon <?= htmlspecialchars($category['tone'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi <?= htmlspecialchars($category['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></span>
                    <strong><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= $categoryCounts[$category['name']] ?? 0 ?> món</small>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-muted" id="thuc-don">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Thực đơn hôm nay</span>
                <h2 class="section-title">Món ngon được yêu thích nhất</h2>
            </div>
            <a href="#danh-muc" class="section-link">Xem danh mục <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="menu-toolbar">
            <div class="menu-toolbar-main">
                <div class="menu-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="menuSearch" placeholder="Tìm món theo tên, mô tả..." aria-label="Tìm món ăn" autocomplete="off">
                    <button class="menu-search-clear" id="menuSearchClear" type="button" aria-label="Xóa tìm kiếm">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                <label class="menu-sort">
                    <i class="bi bi-sliders"></i>
                    <select id="menuSort" aria-label="Sắp xếp món ăn">
                        <option value="default">Mặc định</option>
                        <option value="price-asc">Giá thấp đến cao</option>
                        <option value="price-desc">Giá cao đến thấp</option>
                        <option value="sold">Bán chạy nhất</option>
                        <option value="rating">Đánh giá cao nhất</option>
                    </select>
                </label>
            </div>

            <div class="menu-toolbar-bottom">
                <div class="filter-chips" role="group" aria-label="Lọc theo danh mục">
                    <button class="chip is-active" type="button" data-filter="all">Tất cả</button>
                    <?php foreach ($categories as $category): ?>
                        <button class="chip" type="button" data-filter="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <p class="menu-result" id="menuResult" aria-live="polite"><?= count($dishes) ?> món ăn</p>
            </div>
        </div>

        <div class="dish-grid" id="dishGrid">
            <?php foreach ($dishes as $dish): ?>
                <article class="dish-card reveal"
                    data-id="<?= (int) $dish['id'] ?>"
                    data-href="<?= BASE_URL ?>?action=dish&id=<?= (int) $dish['id'] ?>"
                    data-category="<?= htmlspecialchars($dish['category'], ENT_QUOTES, 'UTF-8') ?>"
                    data-price="<?= $dish['price'] ?>"
                    data-old-price="<?= $dish['old_price'] ?>"
                    data-sold="<?= $dish['sold'] ?>"
                    data-rating="<?= $dish['rating'] ?>"
                    data-search="<?= htmlspecialchars($dish['name'] . ' ' . $dish['desc'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="dish-thumb <?= htmlspecialchars($dish['tone'], ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi <?= htmlspecialchars($dish['icon'], ENT_QUOTES, 'UTF-8') ?> dish-fallback"></i>
                        <img src="<?= htmlspecialchars($dish['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($dish['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy"
                            onerror="this.style.display='none'">
                        <span class="dish-tag"><?= htmlspecialchars($dish['tag'], ENT_QUOTES, 'UTF-8') ?></span>
                        <button class="dish-fav" type="button" aria-label="Yêu thích">
                            <i class="bi bi-heart"></i>
                        </button>
                    </div>
                    <div class="dish-body">
                        <span class="dish-category"><?= htmlspecialchars($dish['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        <h3 class="dish-name">
                            <a href="<?= BASE_URL ?>?action=dish&id=<?= (int) $dish['id'] ?>"><?= htmlspecialchars($dish['name'], ENT_QUOTES, 'UTF-8') ?></a>
                        </h3>
                        <p class="dish-desc"><?= htmlspecialchars($dish['desc'], ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="dish-meta">
                            <span><i class="bi bi-star-fill"></i> <?= htmlspecialchars($dish['rating'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span><i class="bi bi-bag-check"></i> <?= (int) $dish['sold'] ?> đã bán</span>
                        </div>
                        <div class="dish-footer">
                            <div class="dish-price">
                                <strong><?= $formatPrice($dish['price']) ?></strong>
                                <?php if ($dish['old_price'] > 0): ?>
                                    <del><?= $formatPrice($dish['old_price']) ?></del>
                                <?php endif; ?>
                            </div>
                            <button class="btn btn-add" type="button"
                                data-id="<?= (int) $dish['id'] ?>"
                                data-dish="<?= htmlspecialchars($dish['name'], ENT_QUOTES, 'UTF-8') ?>"
                                data-price="<?= (int) $dish['price'] ?>"
                                data-image="<?= htmlspecialchars($dish['image'], ENT_QUOTES, 'UTF-8') ?>"
                                title="Thêm vào giỏ hàng"
                                aria-label="Thêm <?= htmlspecialchars($dish['name'], ENT_QUOTES, 'UTF-8') ?> vào giỏ hàng">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="menu-empty" id="menuEmpty" hidden>
            <i class="bi bi-search"></i>
            <h3>Không tìm thấy món phù hợp</h3>
            <p>Thử từ khóa khác hoặc bỏ bộ lọc để xem toàn bộ thực đơn nhé.</p>
            <button class="btn btn-brand" type="button" id="menuReset">Xóa bộ lọc</button>
        </div>
    </div>
</section>

<section class="section" id="khuyen-mai">
    <div class="container">
        <div class="promo">
            <div class="promo-copy">
                <span class="promo-badge"><i class="bi bi-ticket-perforated-fill"></i> Ưu đãi hôm nay</span>
                <h2>Giảm 30% cho đơn đầu tiên</h2>
                <p>Nhập mã <b>ANLAME30</b> khi thanh toán để nhận ưu đãi. Áp dụng cho đơn từ 99.000đ.</p>
                <div class="promo-actions">
                    <a href="#thuc-don" class="btn btn-light btn-lg">Đặt món ngay</a>
                    <span class="promo-code">ANLAME30</span>
                </div>
            </div>
            <div class="promo-art">
                <span class="promo-ring"></span>
                <img src="<?= BASE_URL ?>assets/images/promo.jpg" alt="Ưu đãi món ngon AnLaMe" loading="lazy"
                    onerror="this.style.display='none'">
                <span class="promo-sticker">-30%</span>
            </div>
        </div>
    </div>
</section>

<section class="section section-muted">
    <div class="container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">Đơn giản &amp; nhanh chóng</span>
                <h2 class="section-title">Đặt món chỉ với 3 bước</h2>
            </div>
        </div>

        <div class="step-grid">
            <?php foreach ($steps as $index => $step): ?>
                <div class="step-card reveal">
                    <span class="step-number">0<?= $index + 1 ?></span>
                    <span class="step-icon"><i class="bi <?= $step['icon'] ?>"></i></span>
                    <h3><?= $step['title'] ?></h3>
                    <p><?= $step['desc'] ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container">
        <div class="cta">
            <div>
                <h2>Đói bụng rồi? AnLaMe lo!</h2>
                <p>Đặt món ngay để nhận ưu đãi và trải nghiệm giao hàng siêu tốc.</p>
            </div>
            <a href="#thuc-don" class="btn btn-brand btn-lg">Đặt món ngay <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</section>
