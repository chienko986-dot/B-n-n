<?php
/**
 * VIEW: LICH SU DON HANG CUA KHACH HANG
 * - Danh sach don da dat (ma don, ngay, tong tien, trang thai)
 * - Nut xem chi tiet tung don
 *
 * Du lieu: $dsDon = OrderModel::getByUser($userId)
 */

$flash = get_flash();

$phuongThucNhan = [
    'tien_mat'      => ['COD', 'bi-cash-coin'],
    'chuyen_khoan'  => ['Chuyển khoản', 'bi-bank'],
    'vnpay'         => ['VNPay', 'bi-credit-card-2-front'],
];
?>

<section class="section shop-page">
    <div class="container container-narrow">

        <div class="shop-head">
            <div>
                <span class="eyebrow">Tài khoản</span>
                <h2 class="section-title">Đơn hàng của tôi</h2>
            </div>
            <a href="<?= BASE_URL ?>?action=account" class="section-link">
                <i class="bi bi-person-circle"></i> Tài khoản
            </a>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> shop-alert" role="alert">
                <i class="bi <?= $flash['type'] === 'error' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?>"></i>
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (empty($dsDon)): ?>
            <div class="cart-empty">
                <span class="cart-empty-icon"><i class="bi bi-receipt"></i></span>
                <h3>Chưa có đơn hàng nào</h3>
                <p>Bạn chưa đặt đơn nào. Vào thực đơn và chọn ngon món mình thích nhé!</p>
                <a href="<?= BASE_URL ?>#thuc-don" class="btn btn-brand btn-lg">
                    <i class="bi bi-bowl-hot"></i> Đặt món ngay
                </a>
            </div>

        <?php else: ?>
            <div class="order-history">
                <?php foreach ($dsDon as $don):
                    $tong   = (float) $don['tong_tien'] + (float) $don['phi_giao_hang'];

                    // Trang thai hien thi (nguon duy nhat: order_status_display - trung voi API poll)
                    $daThanhToanList = (($don['trang_thai_tt'] ?? '') === 'da_tt');
                    $status = order_status_display(
                        $don['trang_thai'],
                        (string) ($don['phuong_thuc'] ?? ''),
                        $daThanhToanList
                    );
                ?>
                    <article class="order-card">
                        <div class="order-card-head">
                            <div>
                                <strong class="order-code">
                                    <i class="bi bi-receipt-cutoff"></i>
                                    <?= htmlspecialchars($don['ma_don'], ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                                <span class="order-date">
                                    <i class="bi bi-calendar3"></i>
                                    <?= date('d/m/Y H:i', strtotime($don['ngay_dat'])) ?>
                                </span>
                            </div>
                            <span class="status-badge status-<?= $status[2] ?>"
                                  data-order-ma="<?= htmlspecialchars($don['ma_don'], ENT_QUOTES, 'UTF-8') ?>"
                                  data-order-tt="<?= $daThanhToanList ? '1' : '0' ?>"
                                  data-order-label="<?= htmlspecialchars($status[0], ENT_QUOTES, 'UTF-8') ?>">
                                <i class="bi <?= $status[1] ?>"></i> <?= $status[0] ?>
                            </span>
                        </div>

                        <div class="order-card-body">
                            <div class="order-meta">
                                <span><i class="bi bi-bag"></i> <?= (int) $don['so_mon'] ?> món / <?= (int) $don['so_luong_tong'] ?> phần</span>
                                <?php if (!empty($don['phuong_thuc'])):
                                    $pt = $phuongThucNhan[$don['phuong_thuc']] ?? $phuongThucNhan['tien_mat'];
                                ?>
                                    <span>
                                        <i class="bi <?= $pt[1] ?>"></i>
                                        <?= $pt[0] ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="order-total">
                                <span>Tổng thanh toán</span>
                                <strong><?= format_price($tong) ?></strong>
                            </div>
                        </div>

                        <div class="order-card-foot">
                            <a href="<?= BASE_URL ?>?action=order-detail&id=<?= (int) $don['id'] ?>" class="btn btn-brand btn-sm">
                                <i class="bi bi-eye"></i> Xem chi tiết
                            </a>
                            <?php if (($don['trang_thai'] ?? '') === 'cho_xac_nhan'): ?>
                                <form method="post" action="<?= BASE_URL ?>?action=order-cancel" class="d-inline"
                                      onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">
                                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= (int) $don['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> Hủy đơn</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($don['trang_thai'] === 'hoan_thanh'): ?>
                                <span class="order-done-note"><i class="bi bi-check-circle"></i> Cảm ơn bạn đã ủng hộ!</span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>
