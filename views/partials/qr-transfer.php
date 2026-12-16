<?php
/**
 * PARTIAL: MA QR CHUYEN KHOAN ( VietQR )
 * - Dung chung cho trang dat hang thanh cong / chi tiet don hang
 * - Bien truyen vao: $maDon (string), $tong (number)
 * - Tam hinh QR bao gom QR offline (qrcode.min.js) neu khong load duoc anh VietQR
 */

$qrMaDon = (string) ($maDon ?? '');
$qrTong  = (int) round((float) ($tong ?? 0));

if ($qrMaDon === '' || $qrTong <= 0) {
    return;
}

$qrUrl = sprintf(
    'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
    rawurlencode(BANK_CODE),
    rawurlencode(BANK_ACCOUNT),
    $qrTong,
    rawurlencode($qrMaDon),
    rawurlencode(BANK_ACCOUNT_NAME)
);

$qrText = sprintf(
    "Chuyen khoan %s\nTai khoan: %s\nChu tai khoan: %s\nSo tien: %s VND\nNoi dung: %s",
    BANK_NAME !== '' ? BANK_NAME : 'Ngan hang',
    BANK_ACCOUNT,
    BANK_ACCOUNT_NAME,
    number_format($qrTong, 0, '', ''),
    $qrMaDon
);
$qrId = 'qr' . substr(md5($qrMaDon), 0, 8);
?>

<script src="<?= BASE_URL ?>assets/js/qrcode.min.js"></script>

<div class="qr-layout qr-embed">
    <!-- ================= MA QR ================= -->
    <div class="qr-image-box">
        <img id="<?= $qrId ?>img"
             src="<?= htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8') ?>"
             alt="Mã QR chuyển khoản"
             width="200" height="200"
             onerror="this.style.display='none';document.getElementById('<?= $qrId ?>off').hidden=false;new QRCode(document.getElementById('<?= $qrId ?>off'),{text:document.getElementById('<?= $qrId ?>pay').textContent,width:200,height:200,colorDark:'#111111',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M});">
        <div id="<?= $qrId ?>off" class="qr-offline" hidden></div>
        <span class="qr-caption"><i class="bi bi-phone"></i> Quét mã bằng app ngân hàng</span>
    </div>

    <!-- ================= THONG TIN CHUYEN KHOAN ================= -->
    <ul class="info-list qr-info">
        <li>
            <i class="bi bi-bank"></i>
            <div>
                <small>Ngân hàng</small>
                <strong>
                    <?= htmlspecialchars(BANK_NAME !== '' ? BANK_NAME : BANK_CODE, ENT_QUOTES, 'UTF-8') ?>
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
                    <?= format_price($qrTong) ?>
                    <button type="button" class="btn-copy" data-copy="<?= $qrTong ?>" title="Sao chép"><i class="bi bi-clipboard"></i></button>
                </strong>
            </div>
        </li>
        <li>
            <i class="bi bi-pencil-square"></i>
            <div>
                <small>Nội dung chuyển khoản <span class="text-danger">*</span></small>
                <strong>
                    <?= htmlspecialchars($qrMaDon, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-copy" data-copy="<?= htmlspecialchars($qrMaDon, ENT_QUOTES, 'UTF-8') ?>" title="Sao chép"><i class="bi bi-clipboard"></i></button>
                </strong>
            </div>
        </li>
    </ul>

    <span id="<?= $qrId ?>pay" hidden><?= htmlspecialchars($qrText, ENT_QUOTES, 'UTF-8') ?></span>
</div>

<p class="qr-warning">
    <i class="bi bi-exclamation-triangle-fill"></i>
    Chuyển đúng <b><?= htmlspecialchars($qrMaDon, ENT_QUOTES, 'UTF-8') ?></b> ở nội dung chuyển khoản để cửa hàng xác nhận nhanh.
</p>

<a href="<?= BASE_URL ?>?action=payment-qr&ma=<?= urlencode($qrMaDon) ?>" class="btn btn-ghost">
    <i class="bi bi-qr-code"></i> Xem trang QR đầy đủ
</a>

<script>
(function () {
    document.querySelectorAll('.qr-embed .btn-copy').forEach(function (btn) {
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
