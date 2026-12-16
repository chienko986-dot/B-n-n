<?php

$action = $_GET['action'] ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$isPost = ($method === 'POST');

match ($action) {
    // ---------- TRANG CHỦ ----------
    '/'                     => (new HomeController)->index(),

    // ---------- CHI TIẾT MÓN ĂN ----------
    'dish'                  => (new DishController)->detail(),
    'review-post'           => $isPost ? (new DishController)->postReview() : redirect_to(BASE_URL),

    // ---------- TÀI KHOẢN ----------
    'register'              => (new AuthController)->register(),
    'login'                 => (new AuthController)->login(),
    'logout'                => (new AuthController)->logout(),

    // ---------- TÀI KHOẢN KHÁCH HÀNG ----------
    'account'               => (new AccountController)->index(),
    'account-update'        => $isPost ? (new AccountController)->updateProfile()   : redirect_to(BASE_URL . '?action=account'),
    'account-password'      => $isPost ? (new AccountController)->changePassword()  : redirect_to(BASE_URL . '?action=account'),
    'orders'                => (new AccountController)->orders(),
    'order-cancel'          => $isPost ? (new AccountController)->cancelOrder() : redirect_to(BASE_URL . '?action=orders'),
    'order-detail'          => (isset($_GET['ma_don']) || !isset($_GET['id']))
                                    ? (new CheckoutController)->detail()
                                    : (new AccountController)->orderDetail(),

    // ---------- GIỎ HÀNG (PHP Session) ----------
    'cart'                  => (new CartController)->index(),
    'cart-add'              => $isPost ? (new CartController)->add()    : redirect_to(BASE_URL . '?action=cart'),
    'cart-update'           => $isPost ? (new CartController)->update() : redirect_to(BASE_URL . '?action=cart'),
    'cart-remove'           => $isPost ? (new CartController)->remove() : redirect_to(BASE_URL . '?action=cart'),
    'cart-clear'            => $isPost ? (new CartController)->clear()  : redirect_to(BASE_URL . '?action=cart'),

    // ---------- ĐẶT HÀNG (CHECKOUT) ----------
    'checkout'              => (new CheckoutController)->index(),
    'checkout-post'         => $isPost ? (new CheckoutController)->placeOrder() : redirect_to(BASE_URL . '?action=cart'),
    'order-success'         => (new CheckoutController)->success(),
    'payment-qr'            => (new CheckoutController)->paymentQr(),
    'order-status'          => (new CheckoutController)->statusJson(),

    // ---------- SỔ ĐỊA CHỈ (chọn nhanh khi đặt hàng) ----------
    'address-save'          => $isPost ? (new AddressController)->save()         : redirect_to(BASE_URL . '?action=checkout'),
    'address-delete'        => $isPost ? (new AddressController)->delete()       : redirect_to(BASE_URL . '?action=checkout'),
    'address-set-default'   => $isPost ? (new AddressController)->setDefault()   : redirect_to(BASE_URL . '?action=account'),

    'vnpay-return'          => (new PaymentController)->vnpayReturn(),
    'vnpay-ipn'             => (new PaymentController)->vnpayIpn(),
    'vnpay-pay'             => (new PaymentController)->payAgain(),
    'vnpay-process'         => (new PaymentController)->processDemo(),
    'vnpay-result'          => (new PaymentController)->demoResult(),

    // ---------- QUẢN TRỊ VIÊN (ADMIN) ----------
    'admin'                 => (new AdminController)->dashboard(),
    'admin/dashboard'       => (new AdminController)->dashboard(),
    
    // Quản lý món ăn
    'admin/dishes'          => (new AdminController)->dishes(),
    'admin/dishes/create'   => (new AdminController)->dishCreate(),
    'admin/dishes/edit'     => (new AdminController)->dishEdit(),
    'admin/dishes/delete'   => (new AdminController)->dishDelete(),

    // Quản lý danh mục
    'admin/categories'        => (new AdminController)->categories(),
    'admin/categories/create' => (new AdminController)->categoryCreate(),
    'admin/categories/edit'   => (new AdminController)->categoryEdit(),
    'admin/categories/delete' => (new AdminController)->categoryDelete(),

    // Quản lý đơn hàng
    'admin/orders'               => (new AdminController)->orders(),
    'admin/orders/detail'        => (new AdminController)->orderDetail(),
    'admin/orders/update-status' => (new AdminController)->orderUpdateStatus(),
    'admin/orders/confirm-payment' => $isPost ? (new AdminController)->orderConfirmPayment() : redirect_to(BASE_URL . '?action=admin/orders'),

    // Quản lý người dùng & phân quyền
    'admin/users'             => (new AdminController)->users(),
    'admin/users/toggle-role' => (new AdminController)->userToggleRole(),

    // Quản lý đánh giá
    'admin/reviews'        => (new AdminController)->reviews(),
    'admin/reviews/delete' => (new AdminController)->reviewDelete(),

    // Nạp dữ liệu mẫu
    'admin/seed'           => (new AdminController)->seedData(),

    // Trang khong ton tai (404)
    default                => (new HomeController)->notFound(),
};
