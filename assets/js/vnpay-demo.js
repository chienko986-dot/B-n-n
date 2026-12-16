(function () {
    'use strict';

    var form = document.getElementById('vnpayDemoForm');
    if (!form) {
        return;
    }

    var methodInput = document.getElementById('vnpayMethod');
    var outcomeInput = document.getElementById('vnpayOutcome');
    var bankInput = document.getElementById('vnpayBankName');

    // 1. Countdown timer (15:00)
    var countdownEl = document.getElementById('vnpayCountdown');
    var minEl = document.getElementById('vnpayMin');
    var secEl = document.getElementById('vnpaySec');
    if (countdownEl && minEl && secEl) {
        var remaining = parseInt(countdownEl.getAttribute('data-seconds') || '900', 10);
        if (isNaN(remaining) || remaining <= 0) {
            remaining = 900;
        }
        var renderTimer = function () {
            var m = Math.floor(remaining / 60);
            var s = remaining % 60;
            minEl.textContent = m < 10 ? '0' + m : String(m);
            secEl.textContent = s < 10 ? '0' + s : String(s);
        };
        renderTimer();
        setInterval(function () {
            if (remaining > 0) {
                remaining -= 1;
                renderTimer();
            }
        }, 1000);
    }

    // 2. Accordion method switching
    var accItems = document.querySelectorAll('.vnpay-acc-item');
    accItems.forEach(function (item) {
        var head = item.querySelector('.vnpay-acc-head');
        if (!head) {
            return;
        }
        head.addEventListener('click', function () {
            accItems.forEach(function (other) {
                other.classList.remove('active');
            });
            item.classList.add('active');
            if (methodInput) {
                methodInput.value = item.getAttribute('data-method') || 'qr';
            }
            if (bankInput) {
                bankInput.value = item.getAttribute('data-bank') || 'VNPAY-QR';
            }
        });
    });

    // 3. Submit buttons with data-outcome
    document.querySelectorAll('[data-outcome]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (outcomeInput) {
                outcomeInput.value = button.getAttribute('data-outcome') || 'paid';
            }
            var forcedMethod = button.getAttribute('data-set-method');
            var forcedBank = button.getAttribute('data-set-bank');
            if (forcedMethod && methodInput) {
                methodInput.value = forcedMethod;
            }
            if (forcedBank && bankInput) {
                bankInput.value = forcedBank;
            }
        });
    });

    // Helper to show/hide error
    function showError(el, msg) {
        if (!el) return;
        if (msg) {
            el.textContent = msg;
            el.classList.remove('vnpay-hidden');
        } else {
            el.textContent = '';
            el.classList.add('vnpay-hidden');
        }
    }

    // 4. Domestic bank flow: Grid -> Card -> OTP -> Submit
    var stepGrid = document.getElementById('vnpayBankStepGrid');
    var stepCard = document.getElementById('vnpayBankStepCard');
    var stepOtp = document.getElementById('vnpayBankStepOtp');
    var chosenBankLabel = document.getElementById('vnpayChosenBankLabel');
    var otpBankLabel = document.getElementById('vnpayOtpBankLabel');
    var selectedBankName = 'Ngân hàng NCB';

    function showBankStep(step) {
        [stepGrid, stepCard, stepOtp].forEach(function (el) {
            if (el) el.classList.add('vnpay-hidden');
        });
        if (step) step.classList.remove('vnpay-hidden');
    }

    document.querySelectorAll('.vnpay-bank-card').forEach(function (btn) {
        btn.addEventListener('click', function () {
            selectedBankName = btn.getAttribute('data-bank-name') || 'Ngân hàng NCB';
            if (chosenBankLabel) chosenBankLabel.textContent = selectedBankName;
            if (otpBankLabel) otpBankLabel.textContent = selectedBankName;
            if (bankInput) bankInput.value = selectedBankName;
            if (methodInput) methodInput.value = 'bank';
            showBankStep(stepCard);
        });
    });

    var changeBankBtn = document.getElementById('vnpayChangeBankBtn');
    if (changeBankBtn) {
        changeBankBtn.addEventListener('click', function () {
            showBankStep(stepGrid);
        });
    }

    var cardNum = document.getElementById('vnpayCardNumber');
    var cardHolder = document.getElementById('vnpayCardHolder');
    var cardDate = document.getElementById('vnpayCardDate');
    var cardErr = document.getElementById('vnpayCardError');

    var fillTestCard = document.getElementById('vnpayFillTestCard');
    if (fillTestCard) {
        fillTestCard.addEventListener('click', function () {
            if (cardNum) cardNum.value = '9704198526191432198';
            if (cardHolder) cardHolder.value = 'NGUYEN VAN A';
            if (cardDate) cardDate.value = '07/15';
            showError(cardErr, '');
        });
    }

    var toOtpBtn = document.getElementById('vnpayToOtpBtn');
    if (toOtpBtn) {
        toOtpBtn.addEventListener('click', function () {
            var numVal = (cardNum ? cardNum.value : '').replace(/\s+/g, '');
            var holderVal = (cardHolder ? cardHolder.value : '').trim();
            var dateVal = (cardDate ? cardDate.value : '').trim();

            if (numVal.length < 12) {
                showError(cardErr, 'Vui lòng nhập số thẻ hợp lệ (hoặc bấm "Điền thẻ test NCB").');
                return;
            }
            if (holderVal.length < 3) {
                showError(cardErr, 'Vui lòng nhập tên chủ thẻ không dấu.');
                return;
            }
            if (!/^\d{2}\/\d{2}$/.test(dateVal)) {
                showError(cardErr, 'Ngày phát hành theo định dạng MM/YY (ví dụ 07/15).');
                return;
            }
            showError(cardErr, '');
            showBankStep(stepOtp);
        });
    }

    var backToCardBtn = document.getElementById('vnpayBackToCardBtn');
    if (backToCardBtn) {
        backToCardBtn.addEventListener('click', function () {
            showBankStep(stepCard);
        });
    }

    var otpInput = document.getElementById('vnpayOtpInput');
    var otpErr = document.getElementById('vnpayOtpError');
    var fillOtpBtn = document.getElementById('vnpayFillOtpBtn');
    if (fillOtpBtn) {
        fillOtpBtn.addEventListener('click', function () {
            if (otpInput) otpInput.value = '123456';
            showError(otpErr, '');
        });
    }

    var confirmOtpBtn = document.getElementById('vnpayConfirmOtpBtn');
    if (confirmOtpBtn) {
        confirmOtpBtn.addEventListener('click', function () {
            var otp = (otpInput ? otpInput.value : '').trim();
            if (otp.length < 4) {
                showError(otpErr, 'Vui lòng nhập mã OTP (mẫu: 123456).');
                return;
            }
            showError(otpErr, '');
            if (methodInput) methodInput.value = 'bank';
            if (bankInput) bankInput.value = selectedBankName;
            if (outcomeInput) outcomeInput.value = 'paid';
            form.submit();
        });
    }

    // 5. International card flow
    var intlNum = document.getElementById('vnpayIntlNumber');
    var intlHolder = document.getElementById('vnpayIntlHolder');
    var intlExp = document.getElementById('vnpayIntlExp');
    var intlCvv = document.getElementById('vnpayIntlCvv');
    var intlErr = document.getElementById('vnpayIntlError');

    var fillTestIntl = document.getElementById('vnpayFillTestIntl');
    if (fillTestIntl) {
        fillTestIntl.addEventListener('click', function () {
            if (intlNum) intlNum.value = '4000000000000001';
            if (intlHolder) intlHolder.value = 'NGUYEN VAN A';
            if (intlExp) intlExp.value = '12/28';
            if (intlCvv) intlCvv.value = '123';
            showError(intlErr, '');
        });
    }

    var payIntlBtn = document.getElementById('vnpayPayIntlBtn');
    if (payIntlBtn) {
        payIntlBtn.addEventListener('click', function () {
            var numVal = (intlNum ? intlNum.value : '').replace(/\s+/g, '');
            var holderVal = (intlHolder ? intlHolder.value : '').trim();
            var expVal = (intlExp ? intlExp.value : '').trim();
            var cvvVal = (intlCvv ? intlCvv.value : '').trim();

            if (numVal.length < 12 || holderVal.length < 3 || !/^\d{2}\/\d{2}$/.test(expVal) || cvvVal.length < 3) {
                showError(intlErr, 'Vui lòng nhập đầy đủ thông tin thẻ quốc tế (hoặc bấm "Điền thẻ test Visa").');
                return;
            }
            showError(intlErr, '');
            if (methodInput) methodInput.value = 'atm';
            if (bankInput) bankInput.value = 'Thẻ quốc tế (VISA)';
            if (outcomeInput) outcomeInput.value = 'paid';
            form.submit();
        });
    }

    // 6. VNPAY Wallet flow
    var walletPhone = document.getElementById('vnpayWalletPhone');
    var walletErr = document.getElementById('vnpayWalletError');
    var fillWallet = document.getElementById('vnpayFillWallet');
    if (fillWallet) {
        fillWallet.addEventListener('click', function () {
            if (walletPhone) walletPhone.value = '0987654321';
            showError(walletErr, '');
        });
    }

    var payWalletBtn = document.getElementById('vnpayPayWalletBtn');
    if (payWalletBtn) {
        payWalletBtn.addEventListener('click', function () {
            var phone = (walletPhone ? walletPhone.value : '').trim();
            if (!/^0\d{9,10}$/.test(phone)) {
                showError(walletErr, 'Vui lòng nhập số điện thoại Ví VNPAY hợp lệ (10-11 số).');
                return;
            }
            showError(walletErr, '');
            if (methodInput) methodInput.value = 'qr';
            if (bankInput) bankInput.value = 'Ví điện tử VNPAY';
            if (outcomeInput) outcomeInput.value = 'paid';
            form.submit();
        });
    }

    // 7. QR code generation
    var qrElement = document.getElementById('vnpayQrDemo');
    if (qrElement && typeof QRCode !== 'undefined') {
        new QRCode(qrElement, {
            text: qrElement.getAttribute('data-qr') || 'VNPAYQR DEMO',
            width: 200,
            height: 200,
            colorDark: '#005baa',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });
    }
})();
