<?php
require __DIR__ . '/includes/header.php';
$pdo = db();
$compare = product_compare_price_sql();
$rank = product_feature_rank_sql();
$featured = $pdo->query("SELECT p.*, c.name AS category_name, $compare AS compare_price
    FROM products p JOIN categories c ON c.id=p.category_id
    ORDER BY ($rank = 0), $rank, p.id LIMIT 4")->fetchAll();
$pageTitle = 'MiniGo - Trang chủ';
$activeNav = 'home';
$slides = [
    ['title' => 'Mua sắm online', 'subtitle' => 'Nhanh chóng - Tiện lợi - Giá tốt', 'image' => 'images/bia.png', 'href' => 'catalog.php'],
    ['title' => 'Thiết bị điện tử', 'subtitle' => 'Khám phá công nghệ mỗi ngày', 'image' => 'images/sanpham/thiet-bi-dien-tu/ipad-air.png', 'href' => 'catalog.php?category=thiet-bi-dien-tu'],
    ['title' => 'Nhu yếu phẩm', 'subtitle' => 'Lựa chọn cho gia đình bạn', 'image' => 'images/sanpham/nhu-yeu-pham/gao-st25.webp', 'href' => 'catalog.php?category=nhu-yeu-pham'],
    ['title' => 'Làm đẹp & thời trang', 'subtitle' => 'Thêm niềm vui mua sắm', 'image' => 'images/sanpham/my-pham/son.png', 'href' => 'catalog.php?category=my-pham'],
];
render_header();
?>
<main class="ref-home">
    <section class="ref-hero" aria-label="Khám phá MiniGo" data-hero-carousel>
        <?php foreach ($slides as $i => $slide): ?>
        <div class="ref-hero-slide" data-hero-slide <?= $i === 0 ? '' : 'hidden' ?>>
            <div class="ref-hero-copy"><h1><?= e($slide['title']) ?><br><?= e($slide['subtitle']) ?></h1><a class="ref-button ref-hero-button" href="<?= e($slide['href']) ?>">Khám phá ngay <span aria-hidden="true">→</span></a></div>
            <div class="ref-hero-image <?= $i === 0 ? '' : 'ref-hero-product' ?>"><img src="<?= e(product_image($slide['image'])) ?>" alt=""></div>
        </div>
        <?php endforeach; ?>
        <button class="ref-hero-arrow prev" type="button" data-hero-prev aria-label="Ảnh trước">‹</button>
        <button class="ref-hero-arrow next" type="button" data-hero-next aria-label="Ảnh tiếp theo">›</button>
        <div class="ref-hero-dots" aria-label="Chọn ảnh giới thiệu"><?php foreach ($slides as $i => $slide): ?><button type="button" data-hero-dot="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Ảnh giới thiệu <?= $i + 1 ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>"></button><?php endforeach; ?></div>
    </section>
    <section class="ref-home-products" aria-labelledby="featured-heading">
        <div class="ref-section-head"><h2 id="featured-heading">Sản phẩm nổi bật</h2><a href="catalog.php">Xem tất cả <span aria-hidden="true">→</span></a></div>
        <div class="ref-product-grid home-grid">
            <?php foreach ($featured as $product):
                $discount = discount_percent($product);
                $inStock = (int) $product['stock'] > 0;
            ?>
            <article class="ref-product-card">
                <?php if ($discount): ?><span class="ref-sale-badge">-<?= $discount ?>%</span><?php endif; ?>
                <?php if (!$inStock): ?><span class="ref-out-badge">Hết hàng</span><?php endif; ?>
                <a class="ref-product-image" href="product-detail.php?id=<?= (int) $product['id'] ?>">
                    <img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                </a>
                <h3 class="ref-product-name"><a href="product-detail.php?id=<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a></h3>
                <div class="ref-product-price"><strong><?= money($product['price']) ?></strong><?php if ($discount): ?><span><?= money($product['compare_price']) ?></span><?php endif; ?></div>
                <form class="ref-add-form" action="cart.php" method="post" data-add-to-cart>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="return_to" value="index.php">
                    <button class="ref-add-button" type="submit" aria-label="Thêm <?= e($product['name']) ?> vào giỏ hàng" title="Thêm vào giỏ hàng" <?= $inStock ? '' : 'disabled' ?>><?= icon('cart') ?></button>
                </form>
            </article>
            <?php endforeach; ?>
            <?php if (!$featured): ?><p>Hiện chưa có sản phẩm. Vui lòng kiểm tra dữ liệu trong bảng products.</p><?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
