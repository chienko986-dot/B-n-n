<?php
/**
 * VIEW: TRANG DAT HANG THANH CONG
 * - Thong bao thanh cong + ma don hang
 * - Thong tin khach hang
 * - Cac mon da dat, so luong, gia
 * - Tong thanh toan
 * - Nut quay ve trang chu va tiep tuc mua hang
 *
 * Du lieu tu controller: $donHang = ['donhang' => ..., 'chi_tiet' => [...]]
 */

$don     = $donHang['donhang'];
$chiTiet = $donHang['chi_tiet'];
$tong    = (float) $don['tong_thanh_toan'];

// Phuong thuc thanh toan (tu bang THANHTOAN, join trong findByMaDon)
$phuongThuc    = (string) ($don['phuong_thuc'] ?? 'tien_mat');

$daThanhToan = ($don['trang_thai_thanh_toan'] ?? '') === 'da_tt';

// Trang thai don hang (nguon duy nhat: order_status_display - trung voi API poll)
$status = order_status_display($don['trang_thai'], $phuongThuc, $daThanhToan);

// Chuyen khoan: chi coi la "dat hang thanh cong" khi admin da xac nhan nhan tien
// va don van o buoc dau (neu admin da day trang thai don thi hien trang thai that)
$choXacNhanThanhToan = order_awaiting_payment_confirm($don['trang_thai'], $phuongThuc, $daThanhToan);
?>

<section class="section shop-page">
    <div class="container container-narrow">

        <!-- ================= BANNER THANH CONG ================= -->
        <div class="success-hero">
            <?php if ($choXacNhanThanhToan): ?>
                <span class="success-icon"><i class="bi bi-hourglass-split"></i></span>
                <h1>Đơn hàng chờ xác nhận thanh toán!</h1>
                <p>
                    Đơn đã được ghi nhận. Bạn chuyển khoản theo mã QR bên dưới,
                    cửa hàng xác nhận đã nhận tiền thì đơn hàng mới được xác nhận và bắt đầu chuẩn bị món.
                </p>
            <?php else: ?>
                <span class="success-icon"><i class="bi bi-check2-all"></i></span>
                <h1>Đặt hàng thành công!</h1>
                <p>Cảm ơn bạn đã tin tưởng AnLaMe. Đơn hàng của bạn đã được tiếp nhận và đang được chuẩn bị.</p>
            <?php endif; ?>

            <div class="success-order-code">
                <span>Mã đơn hàng</span>
                <strong><?= htmlspecialchars($don['ma_don'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>

                <span class="status-badge status-<?= $status[2] ?>"
                      data-order-ma="<?= htmlspecialchars($don['ma_don'], ENT_QUOTES, 'UTF-8') ?>"
                      data-order-tt="<?= $daThanhToan ? '1' : '0' ?>"
                      data-order-label="<?= htmlspecialchars($status[0], ENT_QUOTES, 'UTF-8') ?>"
                      data-order-reload="1">
                    <i class="bi <?= $status[1] ?>"></i> <?= $status[0] ?>
                </span>
        </div>

        <div class="success-layout">

            <!-- ================= THONG TIN KHACH HANG ================= -->
            <div class="checkout-card">
                <h3 class="checkout-card-title">
                    <i class="bi bi-person-lines-fill"></i> Thông tin giao hàng
                </h3>

                <ul class="info-list">
                    <li>
                        <i class="bi bi-person-fill"></i>
                        <div>
                            <small>Họ và tên</small>
                            <strong><?= htmlspecialchars($don['ho_ten'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-telephone-fill"></i>
                        <div>
                            <small>Số điện thoại</small>
                            <strong><?= htmlspecialchars($don['so_dien_thoai'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </li>
                    <?php if (!empty($don['email'])): ?>
                        <li>
                            <i class="bi bi-envelope-fill"></i>
                            <div>
                                <small>Email</small>
                                <strong><?= htmlspecialchars($don['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </li>
                    <?php endif; ?>
                    <li>
                        <i class="bi bi-geo-alt-fill"></i>
                        <div>
                            <small>Địa chỉ giao hàng</small>
                            <strong><?= htmlspecialchars($don['dia_chi_giao'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-calendar-event"></i>
                        <div>
                            <small>Thời gian đặt</small>
                            <strong><?= date('d/m/Y H:i', strtotime($don['ngay_dat'])) ?></strong>
                        </div>
                    </li>
                    <li>
                        <?php
                        $iconThanhToan = match ($phuongThuc) {
                            'vnpay'        => 'bi-credit-card-2-front',
                            'chuyen_khoan' => 'bi-bank',
                            default        => 'bi-cash-coin',
                        };
                        $tenThanhToan = match ($phuongThuc) {
                            'vnpay'        => 'Thanh toán online qua VNPay',
                            'chuyen_khoan' => 'Chuyển khoản ngân hàng (QR)',
                            default        => 'Thanh toán khi nhận hàng (COD)',
                        };
                        ?>
                        <i class="bi <?= $iconThanhToan ?>"></i>
                        <div>
                            <small>Hình thức thanh toán</small>
                            <strong><?= $tenThanhToan ?></strong>
                        </div>
                    </li>
                    <?php if (!empty($don['ghi_chu'])): ?>
                        <li>
                            <i class="bi bi-sticky"></i>
                            <div>
                                <small>Ghi chú</small>
                                <strong><?= htmlspecialchars($don['ghi_chu'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- ================= CAC MON DA DAT ================= -->
            <div class="checkout-card">
                <h3 class="checkout-card-title">
                    <i class="bi bi-bag-check-fill"></i> Các món đã đặt
                </h3>

                <ul class="order-lines">
                    <?php foreach ($chiTiet as $mon): ?>
                        <li class="order-line">
                            <span class="order-line-qty"><?= (int) $mon['so_luong'] ?>×</span>
                            <span class="order-line-name">
                                <?= htmlspecialchars($mon['ten_mon'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($mon['size_ten']) || !empty($mon['topping_list']) || !empty($mon['ghi_chu'])): ?>
                                    <small class="order-line-opts">
                                        <?php if (!empty($mon['size_ten'])): ?>
                                            <i class="bi bi-rulers"></i> <?= htmlspecialchars($mon['size_ten'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                        <?php if (!empty($mon['topping_list'])): ?>
                                            <i class="bi bi-plus-circle"></i> <?= htmlspecialchars($mon['topping_list'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                        <?php if (!empty($mon['ghi_chu'])): ?>
                                            <i class="bi bi-sticky"></i> <?= htmlspecialchars($mon['ghi_chu'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                    </small>
                                <?php endif; ?>
                                <small><?= format_price($mon['don_gia']) ?></small>
                            </span>
                            <span class="order-line-total"><?= format_price($mon['thanh_tien']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <ul class="summary-list">
                    <li>
                        <span>Tổng tiền hàng</span>
                        <strong><?= format_price($don['tong_tien']) ?></strong>
                    </li>
                    <li>
                        <span>Phí vận chuyển</span>
                        <strong>
                            <?= (float) $don['phi_giao_hang'] > 0 ? format_price($don['phi_giao_hang']) : 'Miễn phí' ?>
                        </strong>
                    </li>
                </ul>

                <div class="summary-total">
                    <span>Tổng thanh toán</span>
                    <strong><?= format_price($tong) ?></strong>
                </div>

                <?php if ($phuongThuc === 'vnpay'): ?>
                    <p class="summary-note">
                        <i class="bi <?= $daThanhToan ? 'bi-credit-card-2-front' : 'bi-exclamation-circle' ?>"></i>
                        <?php if ($daThanhToan): ?>
                            Đã thanh toán online qua VNPay
                            <?php if (!empty($don['ma_giao_dich'])): ?>
                                · Mã giao dịch <?= htmlspecialchars((string) $don['ma_giao_dich'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        <?php else: ?>
                            Bạn chưa hoàn tất thanh toán online.
                            <a href="<?= BASE_URL ?>?action=vnpay-pay&ma_don=<?= urlencode($don['ma_don']) ?>" class="fw-bold">Thanh toán lại</a>.
                        <?php endif; ?>
                    </p>
                <?php elseif ($phuongThuc === 'chuyen_khoan'): ?>
                    <p class="summary-note">
                        <i class="bi bi-bank"></i>
                        <?php if ($choXacNhanThanhToan): ?>
                            Quét mã QR bên dưới để chuyển khoản. Cửa hàng xác nhận đã nhận tiền thì đơn mới được xác nhận.
                        <?php else: ?>
                            Đã được xác nhận chuyển khoản. Cảm ơn bạn!
                        <?php endif; ?>
                    </p>

                    <?php if ($choXacNhanThanhToan): ?>
                        <?php require PATH_VIEW . 'partials/qr-transfer.php'; ?>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="summary-note">
                        <i class="bi bi-cash-coin"></i>
                        Thanh toán khi nhận hàng.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- ================= CAC NUT HANH DONG ================= -->
        <div class="success-actions">
            <a href="<?= BASE_URL ?>?action=order-detail&ma_don=<?= urlencode($don['ma_don']) ?>" class="btn btn-ghost btn-lg">
                <i class="bi bi-receipt"></i> Xem chi tiết đơn hàng
            </a>
            <a href="<?= BASE_URL ?>" class="btn btn-brand btn-lg">
                <i class="bi bi-house-door"></i> Về trang chủ
            </a>
            <a href="<?= BASE_URL ?>#thuc-don" class="btn btn-ghost btn-lg">
                <i class="bi bi-bowl-hot"></i> Tiếp tục mua hàng
            </a>
        </div>

    </div>
</section>
