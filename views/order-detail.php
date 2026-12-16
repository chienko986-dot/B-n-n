<?php
$don     = $donHang['donhang'] ?? null;
$chiTiet = $donHang['chi_tiet'] ?? [];
$flash   = get_flash();
$maDon   = $maDon ?? (string) ($don['ma_don'] ?? '');

$thanhToan = [
    'tien_mat'     => ['Thanh toán khi nhận hàng (COD)', 'bi-truck'],
    'chuyen_khoan' => ['Chuyển khoản ngân hàng', 'bi-bank'],
    'vnpay'        => ['Thanh toán online qua VNPay', 'bi-credit-card-2-front'],
];

$phuongThuc = $don ? ($thanhToan[$don['phuong_thuc'] ?? ''] ?? $thanhToan['tien_mat']) : null;
$tong       = $don ? (float) $don['tong_thanh_toan'] : 0;

// Trang thai thanh toan (2 alias khac nhau giua findByMaDon / getById)
$daThanhToan = $don && (($don['trang_thai_thanh_toan'] ?? $don['trang_thai_tt'] ?? '') === 'da_tt');

// Trang thai hien thi (nguon duy nhat: order_status_display - trung voi API poll)
$status = $don
    ? order_status_display($don['trang_thai'], $don['phuong_thuc'] ?? '', $daThanhToan)
    : null;

// Don chuyen khoan dang cho admin xac nhan tien (va don van o buoc dau)
$choXacNhanThanhToan = $don
    && order_awaiting_payment_confirm($don['trang_thai'], $don['phuong_thuc'] ?? '', $daThanhToan);
?>
<section class="section shop-page">
    <div class="container container-narrow">

        <div class="shop-head">
            <div>
                <span class="eyebrow">Tra cứu đơn hàng</span>
                <h2 class="section-title">Chi tiết đơn hàng</h2>
            </div>
            <a href="<?= BASE_URL ?>" class="section-link">
                <i class="bi bi-arrow-left"></i> Về trang chủ
            </a>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> shop-alert" role="alert">
                <i class="bi <?= $flash['type'] === 'error' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?>"></i>
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form class="checkout-card order-lookup" method="get" action="<?= BASE_URL ?>">
            <h3 class="checkout-card-title">
                <i class="bi bi-search"></i> Nhập mã đơn hàng
            </h3>
            <div class="order-lookup-form">
                <input type="hidden" name="action" value="order-detail">
                <input type="text" class="form-control" name="ma_don" required maxlength="30"
                       placeholder="Ví dụ: DH261117A3F9C2"
                       value="<?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>"
                       aria-label="Mã đơn hàng">
                <button type="submit" class="btn btn-brand">
                    <i class="bi bi-search"></i> Tra cứu
                </button>
            </div>
        </form>

        <?php if (!$don): ?>
            <div class="cart-empty">
                <span class="cart-empty-icon"><i class="bi bi-receipt"></i></span>
                <h3><?= $maDon !== '' ? 'Không tìm thấy đơn hàng' : 'Bạn chưa có đơn hàng nào để xem' ?></h3>
                <p>
                    <?php if ($maDon !== ''): ?>
                        Không có đơn hàng nào với mã
                        <strong><?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></strong>.
                        Vui lòng kiểm tra lại mã đơn hàng và thử lại.
                    <?php else: ?>
                        Nhập mã đơn hàng đã nhận được sau khi đặt hàng để xem chi tiết, trạng thái và các món đã đặt.
                    <?php endif; ?>
                </p>
                <a href="<?= BASE_URL ?>#thuc-don" class="btn btn-brand btn-lg">
                    <i class="bi bi-bowl-hot"></i> Đặt món ngay
                </a>
            </div>
        <?php else: ?>
            <div class="success-hero">
                <span class="success-icon"><i class="bi bi-receipt"></i></span>
                <h1>Chi tiết đơn hàng</h1>
                <p>Đơn hàng được đặt lúc <?= date('d/m/Y H:i', strtotime($don['ngay_dat'])) ?>.</p>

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
                <?php if (($don['trang_thai'] ?? '') === 'cho_xac_nhan'
                    && !empty($_SESSION['user']['id'])
                    && (int) $_SESSION['user']['id'] === (int) ($don['nguoidung_id'] ?? 0)): ?>
                    <form method="post" action="<?= BASE_URL ?>?action=order-cancel" class="mt-3"
                          onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id" value="<?= (int) $don['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Hủy đơn hàng</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="success-layout">
                <div class="checkout-card">
                    <h3 class="checkout-card-title">
                        <i class="bi bi-person-lines-fill"></i> Thông tin giao hàng
                    </h3>

                    <ul class="info-list">
                        <li>
                            <i class="bi bi-person-fill"></i>
                            <div>
                                <small>Họ và tên</small>
                                <strong><?= htmlspecialchars($don['ho_ten'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-telephone-fill"></i>
                            <div>
                                <small>Số điện thoại</small>
                                <strong><?= htmlspecialchars($don['so_dien_thoai'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-envelope-fill"></i>
                            <div>
                                <small>Email</small>
                                <strong><?= htmlspecialchars($don['email'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-geo-alt-fill"></i>
                            <div>
                                <small>Địa chỉ giao hàng</small>
                                <strong><?= htmlspecialchars($don['dia_chi_giao'], ENT_QUOTES, 'UTF-8') ?></strong>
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
                            <i class="bi <?= $phuongThuc[1] ?>"></i>
                            <div>
                                <small>Hình thức thanh toán</small>
                                <strong>
                                    <?= htmlspecialchars($phuongThuc[0], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($daThanhToan): ?>
                                        <span class="status-badge status-success">Đã thanh toán</span>
                                    <?php elseif ($choXacNhanThanhToan): ?>
                                        <span class="status-badge status-warning">Chờ xác nhận thanh toán</span>
                                    <?php else: ?>
                                        <span class="status-badge status-warning">Chưa thanh toán</span>
                                    <?php endif; ?>
                                </strong>
                            </div>
                        </li>
                        <?php if (($don['phuong_thuc'] ?? '') === 'vnpay'): ?>
                            <li>
                                <i class="bi bi-hash"></i>
                                <div>
                                    <small>Mã giao dịch VNPay</small>
                                    <strong>
                                        <?= !empty($don['ma_giao_dich'])
                                            ? htmlspecialchars((string) $don['ma_giao_dich'], ENT_QUOTES, 'UTF-8')
                                            : 'Chưa có' ?>
                                    </strong>
                                </div>
                            </li>
                        <?php endif; ?>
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

                <div class="checkout-card">
                    <h3 class="checkout-card-title">
                        <i class="bi bi-bag-check-fill"></i> Các món đã đặt
                    </h3>

                    <ul class="order-lines order-lines-detail">
                        <?php foreach ($chiTiet as $mon): ?>
                            <li class="order-line">
                                <span class="order-line-thumb">
                                    <?php if (!empty($mon['hinh_anh'])): ?>
                                        <img src="<?= BASE_URL . htmlspecialchars($mon['hinh_anh'], ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars($mon['ten_mon'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?php else: ?>
                                        <i class="bi bi-bowl"></i>
                                    <?php endif; ?>
                                </span>
                                <span class="order-line-qty"><?= (int) $mon['so_luong'] ?>×</span>
                                <span class="order-line-name">
                                    <?= htmlspecialchars($mon['ten_mon'], ENT_QUOTES, 'UTF-8') ?>
                                    <small><?= format_price($mon['don_gia']) ?> / phần</small>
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
                </div>
            </div>

            <?php if ($choXacNhanThanhToan): ?>
                <div class="checkout-card">
                    <h3 class="checkout-card-title">
                        <i class="bi bi-qr-code"></i> Quét mã QR để chuyển khoản
                    </h3>
                    <?php require PATH_VIEW . 'partials/qr-transfer.php'; ?>
                </div>
            <?php endif; ?>

            <div class="success-actions">
                <?php if (($don['phuong_thuc'] ?? '') === 'vnpay' && !$daThanhToan): ?>
                    <a href="<?= BASE_URL ?>?action=vnpay-pay&ma_don=<?= urlencode($don['ma_don']) ?>" class="btn btn-brand btn-lg">
                        <i class="bi bi-arrow-repeat"></i> Thanh toán lại qua VNPay
                    </a>
                <?php endif; ?>
                <?php if ($choXacNhanThanhToan): ?>
                    <a href="<?= BASE_URL ?>?action=payment-qr&ma=<?= urlencode($don['ma_don']) ?>" class="btn btn-brand btn-lg">
                        <i class="bi bi-qr-code"></i> Xem mã QR chuyển khoản
                    </a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>#thuc-don" class="btn btn-brand btn-lg">
                    <i class="bi bi-bowl-hot"></i> Tiếp tục mua hàng
                </a>
                <a href="<?= BASE_URL ?>" class="btn btn-ghost btn-lg">
                    <i class="bi bi-house-door"></i> Về trang chủ
                </a>
            </div>
        <?php endif; ?>

    </div>
</section>
