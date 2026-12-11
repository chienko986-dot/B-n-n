(function () {
    'use strict';

    var POLL_MS = 5000;
    var RELOAD_DELAY_MS = 1800;

    var badges = Array.prototype.slice.call(document.querySelectorAll('[data-order-ma]'));
    var base = window.APP_BASE_URL || '/';
    var timer = null;
    var inFlight = false;

    // ---------- Toast ----------
    var toast = null;
    var toastTimer = null;

    function showToast(message, isAlert) {
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'order-toast';
            document.body.appendChild(toast);
        }

        toast.innerHTML = '<i class="bi ' + (isAlert ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill') + '"></i><span></span>';
        toast.querySelector('span').textContent = message;
        toast.classList.add('is-visible');

        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.classList.remove('is-visible');
        }, 3600);
    }

    if (!badges.length) {
        return;
    }

    function collectMa() {
        var seen = {};
        var list = [];

        badges.forEach(function (el) {
            var ma = el.getAttribute('data-order-ma');
            if (ma && !seen[ma]) {
                seen[ma] = true;
                list.push(ma);
            }
        });

        return list;
    }

    function allTerminal(state) {
        return Object.keys(state).length > 0 && Object.keys(state).every(function (ma) {
            return state[ma].trang_thai === 'hoan_thanh' || state[ma].trang_thai === 'huy';
        });
    }

    function applyBadge(el, data) {
        var isPayment = el.getAttribute('data-order-kind') === 'payment';
        var changedPaid = (el.getAttribute('data-order-tt') || '0') !== data.da_tt;
        var oldLabel = (el.getAttribute('data-order-label') || '').trim();
        var changedLabel = oldLabel !== '' && oldLabel !== data.label;

        // Badge trang thai THANH TOAN: doi theo da_tt + trang_thai don
        if (isPayment) {
            var paid = data.da_tt === '1';
            var payLabel = paid
                ? 'Đã thanh toán'
                : (data.trang_thai === 'cho_xac_nhan' ? 'Chờ xác nhận thanh toán' : 'Chưa thanh toán');
            var payIcon = paid ? 'bi-check-circle-fill' : 'bi-hourglass-split';

            if (!changedPaid && oldLabel === payLabel) {
                return { paid: false, reloaded: false };
            }

            el.className = 'status-badge status-' + (paid ? 'success' : 'warning');
            el.innerHTML = '<i class="bi ' + payIcon + '"></i> ' + payLabel;
            el.setAttribute('data-order-tt', data.da_tt);
            el.setAttribute('data-order-label', payLabel);

            if (changedPaid && paid) {
                showToast('Đơn hàng ' + data.ma_don + ' đã được xác nhận thanh toán — Đặt hàng thành công!', false);

                if (el.getAttribute('data-order-reload') === '1') {
                    setTimeout(function () {
                        window.location.reload();
                    }, RELOAD_DELAY_MS);

                    return { paid: true, reloaded: true };
                }

                return { paid: true, reloaded: false };
            }

            return { paid: false, reloaded: false };
        }

        el.className = 'status-badge status-' + data.tone;
        el.innerHTML = '<i class="bi ' + data.icon + '"></i> ' + data.label;
        el.setAttribute('data-order-tt', data.da_tt);
        el.setAttribute('data-order-label', data.label);

        if (changedPaid && data.da_tt === '1') {
            var wantReload = el.getAttribute('data-order-reload') === '1';

            showToast('Đơn hàng ' + data.ma_don + ' đã được xác nhận thanh toán — Đặt hàng thành công!', false);

            if (wantReload) {
                setTimeout(function () {
                    window.location.reload();
                }, RELOAD_DELAY_MS);

                return { paid: true, reloaded: true };
            }

            return { paid: true, reloaded: false };
        }

        if (changedLabel) {
            showToast('Đơn hàng ' + data.ma_don + ': ' + data.label, data.trang_thai === 'huy');
        }

        return { paid: false, reloaded: false };
    }

    function poll() {
        if (inFlight || document.hidden) {
            return;
        }

        var maList = collectMa();
        if (!maList.length) {
            return;
        }

        inFlight = true;

        fetch(base + '?action=order-status&ma=' + encodeURIComponent(maList.join(',')), {
            headers: { 'X-Requested-With': 'xmlhttprequest' },
            credentials: 'same-origin'
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                inFlight = false;

                if (!data || !data.ok || !Array.isArray(data.orders)) {
                    return;
                }

                var state = {};
                var anyReloaded = false;

                data.orders.forEach(function (order) {
                    state[order.ma_don] = order;
                });

                badges.forEach(function (el) {
                    var order = state[el.getAttribute('data-order-ma')];
                    if (!order) {
                        return;
                    }

                    var result = applyBadge(el, order);
                    if (result.reloaded) {
                        anyReloaded = true;
                    }
                });

                if (anyReloaded) {
                    clearInterval(timer);
                    timer = null;
                    return;
                }

                if (allTerminal(state)) {
                    clearInterval(timer);
                    timer = null;
                }
            })
            .catch(function () {
                inFlight = false;
            });
    }

    timer = setInterval(poll, POLL_MS);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            poll();
        }
    });

    setTimeout(poll, 1200);
})();
