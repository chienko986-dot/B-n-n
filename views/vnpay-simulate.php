<?php
/**
 * VIEW: Cong thanh toan VNPay MO PHONG - render standalone (khong header/footer site).
 * Giong giao dien cong VNPay that: chon ngan hang -> nhap the -> OTP -> ket qua.
 *
 * Du lieu tu PaymentController::vnpaySimulate():
 *   $maDon, $don, $tongThanhToan, $buoc, $sim, $nganHangs, $urlSim, $urlTraVe
 */

$flash = get_flash();

$stepIndex = match ($buoc) {
    '1'           => 1,
    '2'           => 2,
    '3'           => 3,
    'thanh-cong'  => 4,
    default       => 0,
};

$tenNganHang = $nganHangs[$sim['ngan_hang'] ?? '']['ten'] ?? '';
$soTheMask   = '';
if (($sim['so_the'] ?? '') !== '') {
    $soTheMask = '•••• •••• •••• ' . substr($sim['so_the'], -4);
}
$otpConLai = max(0, (int) ($sim['otp_het_han'] ?? 0) - time());
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán qua VNPay</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/vnpay-sim.css">
</head>

<body class="vnp-body">

    <header class="vnp-topbar">
        <div class="vnp-logo"><span class="vn">VN</span><span class="pay">Pay</span></div>
        <div class="vnp-secure">
            <i class="bi bi-shield-lock-fill"></i><span>Kết nối bảo mật SSL</span>
        </div>
    </header>

    <div class="vnp-notice">
        <i class="bi bi-info-circle-fill"></i>
        <b>Bản mô phỏng:</b> cổng thanh toán giả lập, không có giao dịch thật.
    </div>

    <?php if ($flash): ?>
        <div class="vnp-alert vnp-alert--<?= $flash['type'] === 'error' ? 'error' : 'success' ?>">
            <i class="bi <?= $flash['type'] === 'error' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?>"></i>
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (($sim['thong_bao'] ?? '') !== '' && in_array($buoc, ['1', '2', '3'], true)): ?>
        <div class="vnp-alert vnp-alert--error">
            <i class="bi bi-exclamation-circle-fill"></i>
            <?= htmlspecialchars($sim['thong_bao'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <main class="vnp-main">

        <div class="vnp-order-card">
            <div class="vnp-merchant">
                <span class="vnp-merchant-badge">ALM</span>
                <div>
                    <div class="vnp-merchant-name">AnLaMe</div>
                    <div class="vnp-merchant-sub">Nhà cung cấp dịch vụ</div>
                </div>
            </div>
            <div class="vnp-order-row">
                <span>Mã đơn hàng</span>
                <strong><?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <div class="vnp-order-row">
                <span>Nội dung</span>
                <strong>Thanh toan don hang <?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <div class="vnp-order-row">
                <span>Số tiền</span>
                <strong class="vnp-amount"><?= format_price($tongThanhToan) ?></strong>
            </div>
        </div>

        <?php if ($stepIndex >= 1 && $stepIndex <= 3): ?>
            <div class="vnp-steps">
                <div class="vnp-step <?= $stepIndex === 1 ? 'is-active' : ($stepIndex > 1 ? 'is-done' : '') ?>">
                    <span class="vnp-step-dot"><?= $stepIndex > 1 ? '<i class="bi bi-check-lg"></i>' : '1' ?></span>
                    Chọn ngân hàng
                </div>
                <div class="vnp-step <?= $stepIndex === 2 ? 'is-active' : ($stepIndex > 2 ? 'is-done' : '') ?>">
                    <span class="vnp-step-dot"><?= $stepIndex > 2 ? '<i class="bi bi-check-lg"></i>' : '2' ?></span>
                    Nhập thẻ
                </div>
                <div class="vnp-step <?= $stepIndex === 3 ? 'is-active' : '' ?>">
                    <span class="vnp-step-dot">3</span>
                    Xác thực OTP
                </div>
            </div>
        <?php endif; ?>

        <?php // ================= BUOC 1: CHON NGAN HANG ================= ?>
        <?php if ($buoc === '1'): ?>
            <div class="vnp-panel">
                <h1 class="vnp-panel-title">Chọn ngân hàng</h1>
                <p class="vnp-panel-sub">Chọn ngân hàng phát hành thẻ để tiếp tục thanh toán.</p>

                <div class="vnp-tabs">
                    <span class="vnp-tab is-active"><i class="bi bi-credit-card"></i> Thẻ ATM/Thẻ nội địa</span>
                    <span class="vnp-tab is-disabled" title="Mô phỏng chưa hỗ trợ"><i class="bi bi-credit-card-2-front"></i> Thẻ quốc tế</span>
                    <span class="vnp-tab is-disabled" title="Mô phỏng chưa hỗ trợ"><i class="bi bi-qr-code"></i> QR Code</span>
                </div>

                <form method="post" action="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="ma_don" value="<?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="hanh_dong" value="chon_ngan_hang">

                    <div class="vnp-bank-grid">
                        <?php foreach ($nganHangs as $maNganHang => $info): ?>
                            <label class="vnp-bank-item">
                                <input type="radio" name="ngan_hang" value="<?= htmlspecialchars($maNganHang, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= ($sim['ngan_hang'] ?? '') === $maNganHang ? 'checked' : '' ?>>
                                <span class="vnp-bank-logo" style="background: <?= htmlspecialchars($info['mau'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($maNganHang, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="vnp-bank-name"><?= htmlspecialchars($info['ten'], ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="vnp-actions">
                        <button type="submit" class="vnp-btn vnp-btn--primary">
                            Tiếp tục <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </form>

                <div class="vnp-cancel-row">
                    <a href="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>&amp;buoc=huy" class="vnp-btn vnp-btn--danger-ghost">
                        Huỷ giao dịch
                    </a>
                </div>
            </div>

        <?php // ================= BUOC 2: NHAP THE ================= ?>
        <?php elseif ($buoc === '2'): ?>
            <div class="vnp-panel">
                <h1 class="vnp-panel-title">Thông tin thẻ</h1>
                <p class="vnp-panel-sub">
                    <i class="bi bi-bank"></i> <?= htmlspecialchars($tenNganHang, ENT_QUOTES, 'UTF-8') ?>
                    (<?= htmlspecialchars($sim['ngan_hang'] ?? '', ENT_QUOTES, 'UTF-8') ?>)
                </p>

                <form method="post" action="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>" id="vnpCardForm">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="ma_don" value="<?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="hanh_dong" value="nhap_the">

                    <div class="vnp-field">
                        <label for="vnpCardNum">Số thẻ</label>
                        <input class="vnp-input" type="text" id="vnpCardNum" name="so_the"
                            inputmode="numeric" autocomplete="cc-number"
                            placeholder="1234 5678 9012 3456" maxlength="23" required
                            value="<?= htmlspecialchars($sim['so_the'] !== '' ? preg_replace('/(\d{4})(?=\d)/', '$1 ', $sim['so_the']) : '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="vnp-row">
                        <div class="vnp-field">
                            <label for="vnpCardName">Tên chủ thẻ</label>
                            <input class="vnp-input" type="text" id="vnpCardName" name="ten_chu_the"
                                autocomplete="cc-name" placeholder="NGUYEN VAN A" required>
                        </div>
                        <div class="vnp-field" style="max-width: 130px;">
                            <label for="vnpCardExp">Hiệu lực</label>
                            <input class="vnp-input" type="text" id="vnpCardExp" name="het_han"
                                inputmode="numeric" autocomplete="cc-exp" placeholder="MM/YY" maxlength="5" required>
                        </div>
                        <div class="vnp-field" style="max-width: 100px;">
                            <label for="vnpCardCvv">CVV</label>
                            <input class="vnp-input" type="password" id="vnpCardCvv" name="cvv"
                                inputmode="numeric" autocomplete="cc-csc" placeholder="•••" maxlength="4" required>
                        </div>
                    </div>

                    <details class="vnp-test-cards">
                        <summary><i class="bi bi-lightning-charge-fill"></i> Thẻ thử nghiệm (mô phỏng)</summary>
                        <ul class="vnp-test-list">
                            <li>
                                <div>
                                    <span class="vnp-test-num">4512 3456 7890 1234</span>
                                    <span class="vnp-test-desc">Giao dịch bình thường -> OTP thành công</span>
                                </div>
                                <button type="button" class="vnp-test-fill" data-card="4512345678901234">Dùng thẻ này</button>
                            </li>
                            <li>
                                <div>
                                    <span class="vnp-test-num">5200 0000 0000 0005</span>
                                    <span class="vnp-test-desc">Không đủ số dư (mã 51)</span>
                                </div>
                                <button type="button" class="vnp-test-fill" data-card="5200000000000005">Dùng thẻ này</button>
                            </li>
                            <li>
                                <div>
                                    <span class="vnp-test-num">4000 0000 0000 0002</span>
                                    <span class="vnp-test-desc">Thẻ bị khóa (mã 12)</span>
                                </div>
                                <button type="button" class="vnp-test-fill" data-card="4000000000000002">Dùng thẻ này</button>
                            </li>
                            <li>
                                <div>
                                    <span class="vnp-test-num">4111 1111 1111 1111</span>
                                    <span class="vnp-test-desc">Nghi ngờ gian lận (mã 07)</span>
                                </div>
                                <button type="button" class="vnp-test-fill" data-card="4111111111111111">Dùng thẻ này</button>
                            </li>
                            <li>
                                <div>
                                    <span class="vnp-test-num">4000 0000 0000 0069</span>
                                    <span class="vnp-test-desc">Hết hạn chờ thanh toán (mã 10)</span>
                                </div>
                                <button type="button" class="vnp-test-fill" data-card="4000000000000069">Dùng thẻ này</button>
                            </li>
                        </ul>
                    </details>

                    <div class="vnp-actions">
                        <a href="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>&amp;buoc=1" class="vnp-btn vnp-btn--ghost">
                            <i class="bi bi-arrow-left"></i> Quay lại
                        </a>
                        <button type="submit" class="vnp-btn vnp-btn--primary">
                            Tiếp tục <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </form>

                <div class="vnp-cancel-row">
                    <a href="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>&amp;buoc=huy" class="vnp-btn vnp-btn--danger-ghost">
                        Huỷ giao dịch
                    </a>
                </div>
            </div>

        <?php // ================= BUOC 3: OTP ================= ?>
        <?php elseif ($buoc === '3'): ?>
            <div class="vnp-panel">
                <h1 class="vnp-panel-title">Xác thực OTP</h1>
                <p class="vnp-panel-sub">
                    <i class="bi bi-credit-card-2-front"></i> <?= htmlspecialchars($soTheMask, ENT_QUOTES, 'UTF-8') ?>
                    &middot; <i class="bi bi-bank"></i> <?= htmlspecialchars($tenNganHang, ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="vnp-sms">
                    <span class="vnp-sms-icon"><i class="bi bi-chat-dots-fill"></i></span>
                    <div class="vnp-sms-body">
                        <strong>Tin nhắn từ <?= htmlspecialchars($tenNganHang !== '' ? $tenNganHang : 'ngân hàng', ENT_QUOTES, 'UTF-8') ?></strong>
                        <p>
                            <span class="vnp-otp-code" id="vnpOtpCode"><?= htmlspecialchars($sim['ma_otp'], ENT_QUOTES, 'UTF-8') ?></span>
                            la ma OTP giao dich thanh toan <?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>.
                            Ma co hieu luc 2 phut. KHONG chia se ma nay voi ai.
                        </p>
                    </div>
                </div>

                <form method="post" action="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="ma_don" value="<?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="hanh_dong" value="xac_nhan_otp">

                    <div class="vnp-field">
                        <label for="vnpOtpInput">Nhập mã OTP</label>
                        <input class="vnp-input vnp-otp-input" type="text" id="vnpOtpInput" name="ma_otp"
                            inputmode="numeric" autocomplete="one-time-code"
                            placeholder="······" maxlength="6" pattern="\d{6}" required autofocus>
                    </div>

                    <div class="vnp-countdown" id="vnpCountdown">
                        Mã có hiệu lực trong <b id="vnpCountdownNum"><?= sprintf('%02d:%02d', intdiv($otpConLai, 60), $otpConLai % 60) ?></b>
                    </div>

                    <div class="vnp-actions">
                        <a href="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>&amp;buoc=2" class="vnp-btn vnp-btn--ghost">
                            <i class="bi bi-arrow-left"></i> Quay lại
                        </a>
                        <button type="submit" class="vnp-btn vnp-btn--primary">
                            Xác nhận <i class="bi bi-shield-check"></i>
                        </button>
                    </div>
                </form>

                <div class="vnp-cancel-row">
                    <a href="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>&amp;buoc=huy" class="vnp-btn vnp-btn--danger-ghost">
                        Huỷ giao dịch
                    </a>
                </div>
            </div>

        <?php // ================= TRANG THANH CONG ================= ?>
        <?php elseif ($buoc === 'thanh-cong'): ?>
            <div class="vnp-result">
                <div class="vnp-result-icon is-ok"><i class="bi bi-check-circle-fill"></i></div>
                <h1>Giao dịch thành công</h1>
                <p class="vnp-result-msg">Bạn đã thanh toán thành công</p>
                <div class="vnp-result-amount"><?= format_price($tongThanhToan) ?></div>
                <p class="vnp-result-msg">
                    Đơn hàng <b><?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></b>
                </p>
                <p class="vnp-redirect-hint" id="vnpRedirectHint">Đang quay về cửa hàng...</p>
                <div class="vnp-actions">
                    <a href="<?= htmlspecialchars($urlTraVe, ENT_QUOTES, 'UTF-8') ?>" class="vnp-btn vnp-btn--primary" id="vnpRedirectBtn">
                        Quay về cửa hàng ngay <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

        <?php // ================= TRANG LOI ================= ?>
        <?php elseif ($buoc === 'loi'): ?>
            <div class="vnp-result">
                <div class="vnp-result-icon is-fail"><i class="bi bi-x-circle-fill"></i></div>
                <h1>Giao dịch không thành công</h1>
                <p class="vnp-result-msg"><?= htmlspecialchars(VnpayModel::responseMessage($sim['ma_ket_qua'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="vnp-result-code">Mã lỗi: <?= htmlspecialchars($sim['ma_ket_qua'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                <div class="vnp-actions">
                    <a href="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>&amp;buoc=tra-ve" class="vnp-btn vnp-btn--ghost">
                        Quay về cửa hàng
                    </a>
                    <form method="post" action="<?= htmlspecialchars($urlSim, ENT_QUOTES, 'UTF-8') ?>" style="flex: 1; min-width: 140px;">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="ma_don" value="<?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="hanh_dong" value="thu_lai">
                        <button type="submit" class="vnp-btn vnp-btn--primary" style="width: 100%;">
                            <i class="bi bi-arrow-repeat"></i> Thử lại
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <footer class="vnp-footer">
        <div><i class="bi bi-lock-fill"></i> Giao dịch được bảo mật bởi <b>VNPay</b> (bản mô phỏng)</div>
        <div>Copyright &copy; <?= date('Y') ?> VNPAY - Môi trường mô phỏng, không giao dịch thật</div>
    </footer>

    <script>
    (function () {
        // ---- So the: chi giu so + format 4 so/lo ----
        var cardInput = document.getElementById('vnpCardNum');
        if (cardInput) {
            cardInput.addEventListener('input', function () {
                var digits = this.value.replace(/\D/g, '').slice(0, 19);
                this.value = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
            });
        }

        // ---- Ten chu the: in hoa ----
        var nameInput = document.getElementById('vnpCardName');
        if (nameInput) {
            nameInput.addEventListener('input', function () {
                this.value = this.value.toUpperCase();
            });
        }

        // ---- Hieu luc MM/YY ----
        var expInput = document.getElementById('vnpCardExp');
        if (expInput) {
            expInput.addEventListener('input', function () {
                var v = this.value.replace(/\D/g, '').slice(0, 4);
                this.value = v.length > 2 ? v.slice(0, 2) + '/' + v.slice(2) : v;
            });
        }

        // ---- CVV: chi so ----
        var cvvInput = document.getElementById('vnpCardCvv');
        if (cvvInput) {
            cvvInput.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 4);
            });
        }

        // ---- Nut dung the thu nghiem ----
        document.querySelectorAll('.vnp-test-fill').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var raw = this.getAttribute('data-card') || '';
                if (cardInput) {
                    cardInput.value = raw.replace(/(\d{4})(?=\d)/g, '$1 ');
                    cardInput.focus();
                }
                if (nameInput && !nameInput.value) { nameInput.value = 'NGUYEN VAN A'; }
                if (expInput && !expInput.value) { expInput.value = '12/28'; }
                if (cvvInput && !cvvInput.value) { cvvInput.value = '123'; }
            });
        });

        // ---- OTP: chi so, 6 so ----
        var otpInput = document.getElementById('vnpOtpInput');
        if (otpInput) {
            otpInput.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 6);
            });
        }

        // ---- Dem nguoc OTP ----
        var numEl = document.getElementById('vnpCountdownNum');
        if (numEl) {
            var total = <?= max(0, (int) $otpConLai) ?>;
            var tick = function () {
                if (total <= 0) {
                    numEl.parentElement.innerHTML = 'Mã OTP đã hết hạn, vui lòng thử lại';
                    numEl.parentElement.classList.add('is-expired');
                    return;
                }
                var m = Math.floor(total / 60);
                var s = total % 60;
                numEl.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
                total--;
                setTimeout(tick, 1000);
            };
            tick();
        }

        // ---- Trang thanh cong: tu dong quay ve cua hang ----
        var redirectBtn = document.getElementById('vnpRedirectBtn');
        if (redirectBtn) {
            var url = redirectBtn.getAttribute('href');
            setTimeout(function () { window.location.href = url; }, 1500);
        }
    })();
    </script>

</body>

</html>
