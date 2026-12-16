<?php
$ketQua = $ketQua ?? ['success' => false, 'message' => 'Không có thông tin thanh toán.', 'paid' => false];
$don    = $donHang['donhang'] ?? null;
$maDon = $ketQua['ma_don'] ?? ($don['ma_don'] ?? '');
$thanhCong = !empty($ketQua['success']);
?>

<section class="section shop-page">
    <div class="container container-narrow">

        <div class="success-hero">
            <span class="success-icon">
                <i class="bi <?= $thanhCong ? 'bi-check2-all' : 'bi-exclamation-octagon' ?>"></i>
            </span>
            <h1><?= $thanhCong ? 'Thanh toán thành công!' : 'Thanh toán chưa hoàn tất' ?></h1>
            <p><?= htmlspecialchars((string) ($ketQua['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>

            <?php if ($maDon !== ''): ?>
                <div class="success-order-code">
                    <span>Mã đơn hàng</span>
                    <strong><?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            <?php endif; ?>

            <span class="status-badge status-<?= $thanhCong ? 'success' : 'warning' ?>">
                <i class="bi <?= $thanhCong ? 'bi-check-circle-fill' : 'bi-clock-history' ?>"></i>
                <?= $thanhCong ? 'Đã thanh toán' : 'Chưa thanh toán' ?>
            </span>
        </div>

        <div class="success-layout">
            <div class="checkout-card">
                <h3 class="checkout-card-title">
                    <i class="bi bi-credit-card-2-front"></i> Thông tin giao dịch
                </h3>

                <ul class="info-list">
                    <li>
                        <i class="bi bi-wallet2"></i>
                        <div>
                            <small>Phương thức</small>
                            <strong>Thanh toán VNPay Demo trên website</strong>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-cash-stack"></i>
                        <div>
                            <small>Số tiền giao dịch</small>
                            <strong><?= format_price($ketQua['amount'] ?? 0) ?></strong>
                        </div>
                    </li>
                    <?php if (!empty($ketQua['giao_dich'])): ?>
                        <li>
                            <i class="bi bi-hash"></i>
                            <div>
                                <small>Mã giao dịch VNPay</small>
                                <strong><?= htmlspecialchars((string) $ketQua['giao_dich'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($ketQua['ngan_hang'])): ?>
                        <li>
                            <i class="bi bi-bank"></i>
                            <div>
                                <small>Ngân hàng / ví thanh toán</small>
                                <strong><?= htmlspecialchars((string) $ketQua['ngan_hang'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="checkout-card">
                <h3 class="checkout-card-title">
                    <i class="bi bi-info-circle"></i> Trạng thái đơn hàng
                </h3>

                <ul class="info-list">
                    <li>
                        <i class="bi bi-bag-check"></i>
                        <div>
                            <small>Đơn hàng</small>
                            <strong><?= $maDon !== '' ? htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') : 'Không xác định' ?></strong>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-clipboard-check"></i>
                        <div>
                            <small>Trạng thái thanh toán</small>
                            <strong><?= !empty($ketQua['paid']) ? 'Đã thanh toán' : 'Chưa thanh toán' ?></strong>
                        </div>
                    </li>
                </ul>

                <p class="summary-note mt-3">
                    <i class="bi bi-shield-check"></i>
                    <?php if ($thanhCong): ?>
                        Đơn hàng đã được thanh toán thành công và quán đang chuẩn bị món cho bạn.
                    <?php else: ?>
                        Đơn hàng của bạn vẫn được lưu. Bạn có thể thử thanh toán lại hoặc chọn hình thức khác khi đặt đơn mới.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <div class="success-actions">
            <?php if (!$thanhCong && $maDon !== ''): ?>
                <a href="<?= BASE_URL ?>?action=vnpay-pay&ma_don=<?= urlencode($maDon) ?>" class="btn btn-brand btn-lg">
                    <i class="bi bi-arrow-repeat"></i> Thanh toán lại
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>?action=order-detail&ma_don=<?= urlencode($maDon) ?>" class="btn btn-ghost btn-lg">
                <i class="bi bi-receipt"></i> Xem chi tiết đơn hàng
            </a>
            <a href="<?= BASE_URL ?>" class="btn btn-ghost btn-lg">
                <i class="bi bi-house-door"></i> Về trang chủ
            </a>
        </div>

    </div>
</section>
