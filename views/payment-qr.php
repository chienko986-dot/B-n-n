<?php
/**
 * VIEW: THANH TOAN QR (CHUYEN KHOAN NGAN HANG)
 * - Hien ma QR VietQR (anh) + QR offline (JS) neu khong co internet
 * - Thong tin tai khoan nhan tien, so tien, noi dung chuyen khoan (ma don)
 * - Nut "Toi da chuyen khoan" (bao cua hang xac nhan)
 *
 * Du lieu tu CheckoutController::paymentQr():
 *   $don, $maDon, $tong, $qrUrl, $qrText
 */

$flash       = get_flash();
$daThanhToan = ($don['trang_thai_thanh_toan'] ?? '') === 'da_tt';

// Nhan trang thai TIEN: chi con "Chờ xác nhận thanh toán" khi don van o buoc dau
$choXacNhanThanhToan = order_awaiting_payment_confirm(
    (string) ($don['trang_thai'] ?? ''),
    (string) ($don['phuong_thuc'] ?? 'chuyen_khoan'),
    $daThanhToan
);
$nhanTien = $daThanhToan
    ? 'Đã thanh toán'
    : ($choXacNhanThanhToan ? 'Chờ xác nhận thanh toán' : 'Chưa thanh toán');
?>

<script src="<?= BASE_URL ?>assets/js/qrcode.min.js"></script>

<section class="section shop-page">
    <div class="container container-narrow">

        <!-- ================= THONG BAO FLASH ================= -->
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> shop-alert" role="alert">
                <i class="bi <?= $flash['type'] === 'error' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?>"></i>
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="checkout-card qr-card">

            <h3 class="checkout-card-title">
                <i class="bi bi-qr-code"></i> Thanh toán chuyển khoản
            </h3>

            <?php if (!empty($thieuNganHang)): ?>
                <div class="alert alert-warning shop-alert" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    Cửa hàng chưa cấu hình tài khoản nhận tiền trong file <b>.env</b>
                    (BANK_CODE / BANK_ACCOUNT). Vui lòng liên hệ cửa hàng để được hướng dẫn chuyển khoản.
                </div>
            <?php endif; ?>

            <!-- ================= THONG TIN DON ================= -->
            <div class="qr-order-top">
                <div>
                    <small>Mã đơn hàng</small>
                    <strong><?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="qr-amount-box">
                    <small>Số tiền cần chuyển</small>
                    <strong class="qr-amount"><?= format_price($tong) ?></strong>
                </div>
            </div>

            <!-- Badge trang thai THANH TOAN (khong phai trang thai don hang) -->
            <span class="status-badge status-<?= $daThanhToan ? 'success' : 'warning' ?>"
                  data-order-ma="<?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>"
                  data-order-kind="payment"
                  data-order-tt="<?= $daThanhToan ? '1' : '0' ?>"
                  data-order-label="<?= htmlspecialchars($nhanTien, ENT_QUOTES, 'UTF-8') ?>"
                  data-order-reload="1"
                  style="margin-bottom: 1rem;">
                <i class="bi <?= $daThanhToan ? 'bi-check-circle-fill' : 'bi-hourglass-split' ?>"></i>
                <?= htmlspecialchars($nhanTien, ENT_QUOTES, 'UTF-8') ?>
            </span>

            <?php if ($daThanhToan): ?>

                <!-- ================= DA THANH TOAN ================= -->
                <div class="qr-paid">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>
                        <strong>Đã thanh toán</strong>
                        <p>Đơn hàng của bạn đã được xác nhận thanh toán. Cảm ơn bạn!</p>
                    </div>
                </div>

            <?php else: ?>

                <div class="qr-layout">

                    <!-- ================= MA QR ================= -->
                    <div class="qr-image-box">
                        <img id="qrVietQR"
                             src="<?= htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8') ?>"
                             alt="Mã QR chuyển khoản"
                             width="232" height="232"
                             onerror="this.style.display='none';document.getElementById('qrOffline').hidden=false;new QRCode(document.getElementById('qrOffline'),{text:document.getElementById('qrPayload').textContent,width:232,height:232,colorDark:'#111111',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M});">
                        <div id="qrOffline" class="qr-offline" hidden></div>
                        <span class="qr-caption"><i class="bi bi-phone"></i> Quét mã bằng app ngân hàng</span>
                    </div>

                    <!-- ================= THONG TIN CHUYEN KHOAN ================= -->
                    <ul class="info-list qr-info">
                        <li>
                            <i class="bi bi-bank"></i>
                            <div>
                                <small>Ngân hàng</small>
                                <strong>
                                    <?= htmlspecialchars(BANK_NAME, ENT_QUOTES, 'UTF-8') ?>
                                    <button type="button" class="btn-copy" data-copy="<?= htmlspecialchars(BANK_CODE, ENT_QUOTES, 'UTF-8') ?>" title="Sao chép"><i class="bi bi-clipboard"></i></button>
                                </strong>
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-credit-card"></i>
                            <div>
                                <small>Số tài khoản</small>
                                <strong>
                                    <?= htmlspecialchars(BANK_ACCOUNT, ENT_QUOTES, 'UTF-8') ?>
                                    <button type="button" class="btn-copy" data-copy="<?= htmlspecialchars(BANK_ACCOUNT, ENT_QUOTES, 'UTF-8') ?>" title="Sao chép"><i class="bi bi-clipboard"></i></button>
                                </strong>
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-person"></i>
                            <div>
                                <small>Chủ tài khoản</small>
                                <strong>
                                    <?= htmlspecialchars(BANK_ACCOUNT_NAME, ENT_QUOTES, 'UTF-8') ?>
                                    <button type="button" class="btn-copy" data-copy="<?= htmlspecialchars(BANK_ACCOUNT_NAME, ENT_QUOTES, 'UTF-8') ?>" title="Sao chép"><i class="bi bi-clipboard"></i></button>
                                </strong>
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-cash-stack"></i>
                            <div>
                                <small>Số tiền</small>
                                <strong>
                                    <?= format_price($tong) ?>
                                    <button type="button" class="btn-copy" data-copy="<?= (int) $tong ?>" title="Sao chép"><i class="bi bi-clipboard"></i></button>
                                </strong>
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-pencil-square"></i>
                            <div>
                                <small>Nội dung chuyển khoản <span class="text-danger">*</span></small>
                                <strong>
                                    <?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>
                                    <button type="button" class="btn-copy" data-copy="<?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>" title="Sao chép"><i class="bi bi-clipboard"></i></button>
                                </strong>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Noi dung QR offline (dung khi khong load duoc anh VietQR) -->
                <span id="qrPayload" hidden><?= htmlspecialchars($qrText, ENT_QUOTES, 'UTF-8') ?></span>

                <!-- ================= HUONG DAN ================= -->
                <ol class="qr-steps">
                    <li>Mở ứng dụng ngân hàng hoặc ví điện tử, chọn <b>Quét mã QR</b>.</li>
                    <li>Quét mã bên trên (hoặc chuyển đúng thông tin tài khoản ở bên phải).</li>
                    <li>Kiểm tra <b>nội dung chuyển khoản</b> trùng mã đơn, rồi xác nhận chuyển tiền.</li>
                    <li>Quay lại trang này và bấm <b>Tôi đã chuyển khoản</b>.</li>
                </ol>

                <p class="qr-warning">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    Chuyển đúng <b><?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></b> ở nội dung chuyển khoản để cửa hàng xác nhận tự động và giao hàng nhanh.
                </p>

                <!-- ================= NUT BAO DA CHUYEN KHOAN ================= -->
                <?php if (!empty($don['bao_chuyen_khoan'])): ?>
                    <div class="alert alert-success shop-alert mb-0" role="status">
                        <i class="bi bi-check2-circle"></i>
                        <b>Đã báo chuyển khoản.</b> Cửa hàng đang đối soát sao kê và sẽ xác nhận trong ít phút.
                    </div>
                <?php else: ?>
                    <form method="post" action="<?= BASE_URL ?>?action=payment-qr&ma=<?= urlencode($maDon) ?>" class="qr-actions">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-brand btn-lg">
                            <i class="bi bi-check2-circle"></i> Tôi đã chuyển khoản
                        </button>
                    </form>
                <?php endif; ?>

            <?php endif; ?>

            <!-- ================= CAC NUT HANH DONG ================= -->
            <div class="success-actions qr-foot">
                <a href="<?= BASE_URL ?>?action=order-detail&id=<?= (int) $don['id'] ?>" class="btn btn-ghost">
                    <i class="bi bi-receipt"></i> Xem chi tiết đơn
                </a>
                <a href="<?= BASE_URL ?>?action=orders" class="btn btn-ghost">
                    <i class="bi bi-list-check"></i> Đơn hàng của tôi
                </a>
                <a href="<?= BASE_URL ?>" class="btn btn-ghost">
                    <i class="bi bi-house-door"></i> Về trang chủ
                </a>
            </div>

        </div>
    </div>
</section>

<script>
(function () {
    // Nut sao chep thong tin chuyen khoan
    document.querySelectorAll('.btn-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy') || '';
            function done() {
                var icon = btn.querySelector('i');
                icon.className = 'bi bi-check-lg';
                setTimeout(function () { icon.className = 'bi bi-clipboard'; }, 1500);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                var ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            }
        });
    });
})();
</script>
