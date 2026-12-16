<?php
$don = $donHang['donhang'] ?? [];
$chiTiet = $donHang['chi_tiet'] ?? [];
$tong = (float) ($don['tong_thanh_toan'] ?? 0);
$maDon = (string) ($don['ma_don'] ?? '');
$maGiaoDich = (string) ($giaoDich['ma_giao_dich'] ?? '');
$qrText = 'VNPAYQR|' . $maGiaoDich . '|' . $maDon . '|' . (int) $tong;
$flash = get_flash();

$banks = [
    ['code' => 'NCB', 'name' => 'Ngân hàng NCB', 'color' => '#005baa'],
    ['code' => 'VCB', 'name' => 'Vietcombank', 'color' => '#00703c'],
    ['code' => 'BIDV', 'name' => 'BIDV', 'color' => '#00529c'],
    ['code' => 'VTB', 'name' => 'VietinBank', 'color' => '#005aab'],
    ['code' => 'AGR', 'name' => 'Agribank', 'color' => '#ae1c24'],
    ['code' => 'TCB', 'name' => 'Techcombank', 'color' => '#e31837'],
    ['code' => 'MB', 'name' => 'MB Bank', 'color' => '#141ed2'],
    ['code' => 'ACB', 'name' => 'ACB', 'color' => '#0066b3'],
    ['code' => 'VPB', 'name' => 'VPBank', 'color' => '#00884f'],
    ['code' => 'STB', 'name' => 'Sacombank', 'color' => '#0054a6'],
    ['code' => 'TPB', 'name' => 'TPBank', 'color' => '#5f259f'],
    ['code' => 'EIB', 'name' => 'Eximbank', 'color' => '#0066b2'],
];
?>

<section class="vnpay-demo-page">
    <div class="container">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> vnpay-flash">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="vnpay-shell">
            <header class="vnpay-header">
                <div class="vnpay-brand">
                    <div class="vnpay-wordmark" aria-label="VNPAY">
                        <span class="vnpay-vn">VN</span><span class="vnpay-pay">PAY</span>
                    </div>
                    <div class="vnpay-brand-sub">
                        <strong>Cổng thanh toán VNPAY</strong>
                        <small>Môi trường Demo (không trừ tiền thật)</small>
                    </div>
                </div>

                <div class="vnpay-timer-box" aria-live="polite">
                    <span>Giao dịch hết hạn sau</span>
                    <div class="vnpay-countdown" id="vnpayCountdown" data-seconds="<?= (int) (defined('VNP_EXPIRE_MINUTES') ? VNP_EXPIRE_MINUTES : 15) * 60 ?>">
                        <span id="vnpayMin">15</span>:<span id="vnpaySec">00</span>
                    </div>
                </div>
            </header>

            <div class="vnpay-layout">
                <aside class="vnpay-summary">
                    <h2>Thông tin đơn hàng</h2>

                    <div class="vnpay-amount-box">
                        <span>Số tiền thanh toán</span>
                        <strong><?= format_price($tong) ?></strong>
                    </div>

                    <dl class="vnpay-order-dl">
                        <div>
                            <dt>Giá trị đơn hàng</dt>
                            <dd><?= format_price($tong) ?></dd>
                        </div>
                        <div>
                            <dt>Phí giao dịch</dt>
                            <dd>0₫</dd>
                        </div>
                        <div>
                            <dt>Mã đơn hàng</dt>
                            <dd><?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt>Mã giao dịch</dt>
                            <dd><?= htmlspecialchars($maGiaoDich, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt>Nhà cung cấp</dt>
                            <dd>FoodShop - Bán Đồ Ăn</dd>
                        </div>
                        <div>
                            <dt>Nội dung thanh toán</dt>
                            <dd>Thanh toan don hang <?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    </dl>

                    <?php if (!empty($chiTiet)): ?>
                        <div class="vnpay-products">
                            <small class="vnpay-products-title">Chi tiết món ăn</small>
                            <?php foreach ($chiTiet as $mon): ?>
                                <div>
                                    <span><?= (int) $mon['so_luong'] ?>× <?= htmlspecialchars((string) $mon['ten_mon'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <strong><?= format_price((float) $mon['thanh_tien']) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </aside>

                <main class="vnpay-methods">
                    <h1>Chọn phương thức thanh toán</h1>

                    <form id="vnpayDemoForm" method="post" action="<?= BASE_URL ?>?action=vnpay-process">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="ma_don" value="<?= htmlspecialchars($maDon, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="method" id="vnpayMethod" value="qr">
                        <input type="hidden" name="outcome" id="vnpayOutcome" value="paid">
                        <input type="hidden" name="bank_name" id="vnpayBankName" value="VNPAY-QR">

                        <div class="vnpay-accordion">
                            <!-- 1. VNPAY-QR -->
                            <div class="vnpay-acc-item active" data-acc="qr" data-method="qr" data-bank="VNPAY-QR">
                                <button type="button" class="vnpay-acc-head">
                                    <div class="vnpay-acc-title">
                                        <strong>Ứng dụng thanh toán hỗ trợ VNPAY-QR</strong>
                                        <small>Quét mã QR bằng ứng dụng Ngân hàng hoặc Ví VNPAY</small>
                                    </div>
                                    <span class="vnpay-acc-badge">VNPAY<span class="qr-red">QR</span></span>
                                </button>
                                <div class="vnpay-acc-body">
                                    <div class="qr-demo-wrap">
                                        <div class="vnpay-qr-frame">
                                            <div class="vnpay-qr-brand">VNPAY<span>QR</span></div>
                                            <div id="vnpayQrDemo" class="vnpay-qr" data-qr="<?= htmlspecialchars($qrText, ENT_QUOTES, 'UTF-8') ?>"></div>
                                            <div class="vnpay-qr-amount"><?= format_price($tong) ?></div>
                                        </div>
                                        <div class="qr-demo-copy">
                                            <h3>Quét mã qua ứng dụng Ngân hàng / Ví điện tử</h3>
                                            <ol>
                                                <li>Mở ứng dụng ngân hàng (VCB, BIDV, MB, Techcombank...) hoặc Ví VNPAY.</li>
                                                <li>Chọn tính năng quét mã <strong>VNPAY-QR</strong>.</li>
                                                <li>Trong chế độ Demo, nhấn nút bên dưới để xác nhận thanh toán thành công.</li>
                                            </ol>
                                            <div class="vnpay-qr-banks">
                                                <span>VCB</span><span>BIDV</span><span>VietinBank</span><span>MB</span><span>Techcombank</span><span>ACB</span>
                                            </div>
                                            <button type="submit" class="vnpay-btn-primary mt-3" data-outcome="paid" data-set-method="qr" data-set-bank="VNPAY-QR">
                                                <i class="bi bi-check-circle-fill"></i> Xác nhận đã quét QR (Thanh toán)
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Thẻ nội địa và tài khoản ngân hàng -->
                            <div class="vnpay-acc-item" data-acc="bank" data-method="bank" data-bank="Ngân hàng nội địa">
                                <button type="button" class="vnpay-acc-head">
                                    <div class="vnpay-acc-title">
                                        <strong>Thẻ nội địa và tài khoản ngân hàng</strong>
                                        <small>Hỗ trợ hơn 40 ngân hàng nội địa tại Việt Nam</small>
                                    </div>
                                    <span class="vnpay-acc-icon"><i class="bi bi-bank"></i></span>
                                </button>
                                <div class="vnpay-acc-body">
                                    <!-- Step 1: Chọn ngân hàng -->
                                    <div id="vnpayBankStepGrid">
                                        <p class="vnpay-step-label">Chọn ngân hàng thanh toán:</p>
                                        <div class="vnpay-bank-grid">
                                            <?php foreach ($banks as $bank): ?>
                                                <button type="button" class="vnpay-bank-card" data-bank-code="<?= htmlspecialchars($bank['code'], ENT_QUOTES, 'UTF-8') ?>" data-bank-name="<?= htmlspecialchars($bank['name'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <span class="vnpay-bank-dot" style="background: <?= htmlspecialchars($bank['color'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($bank['code'], ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                    <small><?= htmlspecialchars($bank['name'], ENT_QUOTES, 'UTF-8') ?></small>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <!-- Step 2: Nhập thông tin thẻ ATM -->
                                    <div id="vnpayBankStepCard" class="vnpay-hidden">
                                        <div class="vnpay-selected-bank">
                                            <span>Ngân hàng đã chọn: <strong id="vnpayChosenBankLabel">NCB</strong></span>
                                            <button type="button" class="vnpay-link-btn" id="vnpayChangeBankBtn">Đổi ngân hàng</button>
                                        </div>

                                        <div class="vnpay-card-form">
                                            <div class="vnpay-field">
                                                <label for="vnpayCardNumber">Số thẻ</label>
                                                <input type="text" id="vnpayCardNumber" placeholder="9704 1985 2619 1432 198" autocomplete="off">
                                            </div>
                                            <div class="vnpay-field-row">
                                                <div class="vnpay-field">
                                                    <label for="vnpayCardHolder">Tên chủ thẻ (không dấu)</label>
                                                    <input type="text" id="vnpayCardHolder" placeholder="NGUYEN VAN A" autocomplete="off">
                                                </div>
                                                <div class="vnpay-field">
                                                    <label for="vnpayCardDate">Ngày phát hành</label>
                                                    <input type="text" id="vnpayCardDate" placeholder="07/15" autocomplete="off">
                                                </div>
                                            </div>
                                            <div class="vnpay-card-error vnpay-hidden" id="vnpayCardError"></div>
                                            <div class="vnpay-form-bar">
                                                <button type="button" class="vnpay-btn-ghost" id="vnpayFillTestCard">
                                                    <i class="bi bi-magic"></i> Điền thẻ test NCB
                                                </button>
                                                <button type="button" class="vnpay-btn-primary" id="vnpayToOtpBtn">
                                                    Tiếp tục <i class="bi bi-arrow-right"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Step 3: Nhập mã OTP -->
                                    <div id="vnpayBankStepOtp" class="vnpay-hidden">
                                        <div class="vnpay-otp-box">
                                            <p>Vui lòng nhập mã xác thực <strong>OTP</strong> được gửi về số điện thoại đăng ký thẻ <strong id="vnpayOtpBankLabel">NCB</strong>.</p>
                                            <div class="vnpay-field">
                                                <label for="vnpayOtpInput">Mã OTP</label>
                                                <input type="text" id="vnpayOtpInput" placeholder="Nhập 123456" maxlength="6" autocomplete="off">
                                            </div>
                                            <div class="vnpay-card-error vnpay-hidden" id="vnpayOtpError"></div>
                                            <div class="vnpay-form-bar">
                                                <button type="button" class="vnpay-btn-ghost" id="vnpayBackToCardBtn">Quay lại</button>
                                                <button type="button" class="vnpay-btn-ghost" id="vnpayFillOtpBtn">Lấy OTP mẫu (123456)</button>
                                                <button type="button" class="vnpay-btn-primary" id="vnpayConfirmOtpBtn">
                                                    <i class="bi bi-shield-lock-fill"></i> Xác thực &amp; Thanh toán
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Thẻ thanh toán quốc tế -->
                            <div class="vnpay-acc-item" data-acc="intl" data-method="atm" data-bank="Thẻ quốc tế (VISA/Mastercard)">
                                <button type="button" class="vnpay-acc-head">
                                    <div class="vnpay-acc-title">
                                        <strong>Thẻ thanh toán quốc tế</strong>
                                        <small>Visa, Mastercard, JCB</small>
                                    </div>
                                    <span class="vnpay-acc-cards">
                                        <span class="card-pill visa">VISA</span>
                                        <span class="card-pill mc">MC</span>
                                        <span class="card-pill jcb">JCB</span>
                                    </span>
                                </button>
                                <div class="vnpay-acc-body">
                                    <div class="vnpay-card-form">
                                        <div class="vnpay-field">
                                            <label for="vnpayIntlNumber">Số thẻ quốc tế</label>
                                            <input type="text" id="vnpayIntlNumber" placeholder="4000 0000 0000 0001" autocomplete="off">
                                        </div>
                                        <div class="vnpay-field-row">
                                            <div class="vnpay-field">
                                                <label for="vnpayIntlHolder">Tên chủ thẻ</label>
                                                <input type="text" id="vnpayIntlHolder" placeholder="NGUYEN VAN A" autocomplete="off">
                                            </div>
                                            <div class="vnpay-field">
                                                <label for="vnpayIntlExp">Hết hạn (MM/YY)</label>
                                                <input type="text" id="vnpayIntlExp" placeholder="12/28" autocomplete="off">
                                            </div>
                                            <div class="vnpay-field">
                                                <label for="vnpayIntlCvv">CVV</label>
                                                <input type="password" id="vnpayIntlCvv" placeholder="123" maxlength="4" autocomplete="off">
                                            </div>
                                        </div>
                                        <div class="vnpay-card-error vnpay-hidden" id="vnpayIntlError"></div>
                                        <div class="vnpay-form-bar">
                                            <button type="button" class="vnpay-btn-ghost" id="vnpayFillTestIntl">
                                                <i class="bi bi-magic"></i> Điền thẻ test Visa
                                            </button>
                                            <button type="button" class="vnpay-btn-primary" id="vnpayPayIntlBtn">
                                                <i class="bi bi-check-circle-fill"></i> Thanh toán
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Ví điện tử VNPAY -->
                            <div class="vnpay-acc-item" data-acc="wallet" data-method="qr" data-bank="Ví điện tử VNPAY">
                                <button type="button" class="vnpay-acc-head">
                                    <div class="vnpay-acc-title">
                                        <strong>Ví điện tử VNPAY</strong>
                                        <small>Thanh toán nhanh qua số điện thoại Ví VNPAY</small>
                                    </div>
                                    <span class="vnpay-acc-icon"><i class="bi bi-wallet2"></i></span>
                                </button>
                                <div class="vnpay-acc-body">
                                    <div class="vnpay-card-form">
                                        <div class="vnpay-field">
                                            <label for="vnpayWalletPhone">Số điện thoại Ví VNPAY</label>
                                            <input type="text" id="vnpayWalletPhone" placeholder="0987654321" autocomplete="off">
                                        </div>
                                        <div class="vnpay-card-error vnpay-hidden" id="vnpayWalletError"></div>
                                        <div class="vnpay-form-bar">
                                            <button type="button" class="vnpay-btn-ghost" id="vnpayFillWallet">
                                                <i class="bi bi-magic"></i> Điền SĐT mẫu
                                            </button>
                                            <button type="button" class="vnpay-btn-primary" id="vnpayPayWalletBtn">
                                                <i class="bi bi-check-circle-fill"></i> Thanh toán qua Ví VNPAY
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="vnpay-footer-actions">
                            <button type="submit" class="vnpay-pay-cancel" data-outcome="cancelled">
                                <i class="bi bi-x-lg"></i> Hủy thanh toán
                            </button>
                            <button type="submit" class="vnpay-pay-fail" data-outcome="failed">
                                <i class="bi bi-exclamation-triangle"></i> Mô phỏng giao dịch thất bại
                            </button>
                        </div>
                    </form>
                </main>
            </div>
        </div>
    </div>
</section>
