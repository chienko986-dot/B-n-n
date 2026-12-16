<?php

// VNPay tro ve trang thanh toan qua file nay (khong co query string)
// de VNPay them vnp_* bang "?" van khong lam loi route action=vnpay-return
$_GET['action'] = 'vnpay-return';

require __DIR__ . '/index.php';
