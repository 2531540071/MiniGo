<?php
require __DIR__ . '/includes/header.php';
$pdo = db();
$id = isset($_GET['id']) && is_scalar($_GET['id']) ? (int) $_GET['id'] : 0;
$compare = product_compare_price_sql();
$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, $compare AS compare_price
    FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy sản phẩm - MiniGo';
    render_header();
    echo '<main class="ref-container"><div class="ref-empty"><h1>Không tìm thấy sản phẩm</h1><p>Sản phẩm này không còn tồn tại hoặc đường dẫn không đúng.</p><a class="ref-button" href="catalog.php">Khám phá sản phẩm</a></div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$discount = discount_percent($product);
$available = (int) $product['stock'] > 0;
$pageTitle = $product['name'] . ' - MiniGo';
$activeNav = 'catalog';
render_header();
?>
<main class="ref-container ref-product-page">
    <nav class="ref-detail-breadcrumb" aria-label="Đường dẫn"><a href="catalog.php">Sản phẩm</a> › <a href="catalog.php?category=<?= e(urlencode(category_slug((int)$product['category_id']))) ?>"><?= e($product['category_name']) ?></a> › <span><?= e($product['name']) ?></span></nav>
    <div class="ref-detail-layout">
        <div class="ref-gallery">
            <div class="ref-main-photo"><img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>"></div>
        </div>
        <section class="ref-detail-info">
            <h1><?= e($product['name']) ?></h1>
            <div class="ref-stars" aria-label="Chưa có đánh giá">☆☆☆☆☆ <span>(Chưa có đánh giá)</span></div>
            <div class="ref-detail-price"><strong><?= money($product['price']) ?></strong><?php if ($discount): ?><del><?= money($product['compare_price']) ?></del><span>-<?= $discount ?>%</span><?php endif; ?></div>
            <ul class="ref-detail-features"><li><?= e($product['description']) ?></li><li>Danh mục: <?= e($product['category_name']) ?></li><li><?= $available ? 'Sản phẩm hiện còn hàng' : 'Sản phẩm tạm hết hàng' ?></li><li>Giá và tồn kho là thông tin minh họa</li></ul>
            <div class="ref-detail-option">Màu sắc: <span>Theo hình sản phẩm</span></div>
            <form action="cart.php" method="post" class="ref-detail-form" data-add-to-cart><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><input type="hidden" name="return_to" value="<?= e(current_return_url()) ?>">
                <div class="ref-detail-option"><label for="detail-quantity">Số lượng:</label><div class="ref-qty" data-quantity-control><button type="button" data-step="-1" aria-label="Giảm số lượng">−</button><input id="detail-quantity" type="number" name="quantity" min="1" max="<?= max(1, min(99, (int) $product['stock'])) ?>" value="1" inputmode="numeric" <?= $available ? '' : 'disabled' ?>><button type="button" data-step="1" aria-label="Tăng số lượng">+</button></div></div>
                <div class="ref-detail-actions"><button class="ref-button" type="submit" <?= $available ? '' : 'disabled' ?>>Thêm vào giỏ hàng</button><button class="ref-button ref-button-outline" type="submit" name="buy_now" value="1" <?= $available ? '' : 'disabled' ?>><?= icon('undo') ?> Mua ngay</button></div>
            </form>
            <div class="ref-detail-benefits"><span><?= icon('truck') ?> Phí vận chuyển xác nhận</span><span><?= icon('check-circle') ?> Thanh toán khi nhận hàng</span><span><?= icon('shield') ?> Thông tin tham khảo</span></div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
