<?php

// VNPay gui IPN (server-to-server) qua file nay — khong co query string
// de VNPay them vnp_* bang "?" van khong lam loi route action=vnpay-ipn
$_GET['action'] = 'vnpay-ipn';

require __DIR__ . '/index.php';
