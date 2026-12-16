<?php

class HomeController
{
    private const CATEGORY_STYLES = [
        'Món Việt'      => ['icon' => 'bi-basket2-fill', 'dish_icon' => 'bi-basket2',     'tone' => 'tone-1'],
        'Phở & Bún'     => ['icon' => 'bi-cup-hot-fill', 'dish_icon' => 'bi-cup-hot',     'tone' => 'tone-2'],
        'Fastfood'      => ['icon' => 'bi-egg-fried',    'dish_icon' => 'bi-egg-fried',    'tone' => 'tone-3'],
        'Pizza & Pasta' => ['icon' => 'bi-circle-fill',  'dish_icon' => 'bi-circle-square', 'tone' => 'tone-4'],
        'Tráng miệng'   => ['icon' => 'bi-cake2-fill',   'dish_icon' => 'bi-cake2',       'tone' => 'tone-5'],
        'Đồ uống'       => ['icon' => 'bi-cup-straw',    'dish_icon' => 'bi-cup-straw',   'tone' => 'tone-6'],
    ];

    public function index()
    {
        $categoryModel = new CategoryModel();
        $dishModel = new DishModel();

        $rawCategories = $categoryModel->getActive(false);
        $rawDishes = $dishModel->getActiveForHome();

        $categories = [];
        $categoryStyleMap = [];
        foreach ($rawCategories as $index => $cat) {
            $name = (string) $cat['ten_danh_muc'];
            $defaultStyle = [
                'icon'      => 'bi-grid-fill',
                'dish_icon' => 'bi-bowl-hot',
                'tone'      => 'tone-' . (($index % 6) + 1),
            ];
            $style = self::CATEGORY_STYLES[$name] ?? $defaultStyle;
            $categoryStyleMap[$name] = $style;

            $categories[] = [
                'id'   => (int) $cat['id'],
                'name' => $name,
                'icon' => $style['icon'],
                'tone' => $style['tone'],
            ];
        }

        $dishes = [];
        foreach ($rawDishes as $row) {
            $categoryName = (string) ($row['ten_danh_muc'] ?? '');
            $style = $categoryStyleMap[$categoryName] ?? ['dish_icon' => 'bi-bowl-hot', 'tone' => 'tone-1'];

            $price = (float) $row['gia'];
            $oldPrice = ($row['gia_goc'] ?? null) !== null ? (float) $row['gia_goc'] : 0;
            if ($oldPrice <= $price) {
                $oldPrice = 0;
            }

            $sold = (int) ($row['da_ban'] ?? 0);
            $stock = (int) ($row['so_luong_ton'] ?? 0);
            $avgRating = (float) ($row['diem_tb'] ?? 0);

            if ($stock <= 0) {
                $tag = 'Hết hàng';
            } elseif ($oldPrice > 0) {
                $tag = '-' . (int) round((1 - $price / $oldPrice) * 100) . '%';
            } elseif ($sold >= 100) {
                $tag = 'Bán chạy';
            } else {
                $tag = 'Món mới';
            }

            $dishes[] = [
                'id'        => (int) $row['id'],
                'name'      => (string) $row['ten_mon'],
                'category'  => $categoryName,
                'desc'      => (string) ($row['mo_ta'] ?? ''),
                'price'     => $price,
                'old_price' => $oldPrice,
                'rating'    => $avgRating > 0 ? number_format($avgRating, 1, '.', '') : '0.0',
                'sold'      => $sold,
                'stock'     => $stock,
                'tag'       => $tag,
                'icon'      => $style['dish_icon'],
                'tone'      => $style['tone'],
                'image'     => dish_image_url($row['hinh_anh'] ?? ''),
            ];
        }

        $title = 'AnLaMe - Đặt món ngon online, giao nhanh 20 phút';
        $view  = 'home';

        require_once PATH_VIEW_MAIN;
    }

    public function notFound()
    {
        http_response_code(404);
        $title = 'Không tìm thấy trang - AnLaMe';
        $view  = 'not-found';

        require_once PATH_VIEW_MAIN;
    }
}
