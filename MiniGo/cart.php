<?php
require __DIR__ . '/includes/header.php';
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $id = isset($_POST['product_id']) && is_scalar($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
    $returnTo = safe_return_url($_POST['return_to'] ?? 'index.php');
    $ok = false;
    $message = 'Không thể cập nhật giỏ hàng.';
    if ($action === 'coupon') {
        $code = isset($_POST['coupon']) && is_string($_POST['coupon']) ? trim($_POST['coupon']) : '';
        flash('error', $code === '' ? 'Vui lòng nhập mã giảm giá.' : 'Mã giảm giá không hợp lệ hoặc chưa được cấu hình.');
        redirect('cart.php');
    }
    if ($action === 'add' && $id > 0) {
        $rawQuantity = $_POST['quantity'] ?? '1';
        $quantity = is_scalar($rawQuantity) && preg_match('/^\d{1,2}$/', (string) $rawQuantity) ? (int) $rawQuantity : 0;
        $stmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id=?');
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if (!$product) {
            $message = 'Sản phẩm không tồn tại.';
        } elseif ($quantity < 1 || $quantity > 99) {
            $message = 'Vui lòng chọn số lượng từ 1 đến 99.';
        } elseif ((int) $product['stock'] < 1) {
            $message = 'Sản phẩm hiện đã hết hàng.';
        } else {
            $existing = (int) ($_SESSION['cart'][$id] ?? 0);
            $maximum = min(99, (int) $product['stock']);
            if ($existing >= $maximum) {
                $message = 'Số lượng trong giỏ đã đạt mức tối đa hiện có.';
            } else {
                $newQuantity = min($maximum, $existing + $quantity);
                $_SESSION['cart'][$id] = $newQuantity;
                $ok = true;
                $message = $newQuantity < $existing + $quantity ? 'Đã thêm số lượng tối đa hiện có vào giỏ hàng.' : 'Đã thêm ' . $product['name'] . ' vào giỏ hàng.';
            }
        }
        if (is_ajax()) json_response(['ok' => $ok, 'message' => $message, 'count' => cart_count()], $ok ? 200 : 400);
        if ($ok) {
            redirect('cart.php');
        }
        flash('error', $message);
        redirect($returnTo);
    }
    if ($action === 'remove' && $id > 0) {
        unset($_SESSION['cart'][$id]);
        flash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        redirect('cart.php');
    }
    if ($action === 'update' && $id > 0 && isset($_SESSION['cart'][$id])) {
        $rawQuantity = $_POST['quantity'] ?? '';
        $quantity = is_scalar($rawQuantity) && preg_match('/^\d{1,2}$/', (string) $rawQuantity) ? (int) $rawQuantity : 0;
        $change = isset($_POST['change']) && is_string($_POST['change']) ? $_POST['change'] : '';
        if ($change === 'plus') $quantity++;
        if ($change === 'minus') $quantity--;
        $stmt = $pdo->prepare('SELECT stock FROM products WHERE id=?');
        $stmt->execute([$id]);
        $stock = $stmt->fetchColumn();
        if ($stock === false || (int) $stock < 1) {
            flash('error', 'Sản phẩm hiện không còn hàng. Bạn có thể xóa sản phẩm khỏi giỏ.');
        } elseif ($quantity < 0 || $quantity > 99) {
            flash('error', 'Vui lòng chọn số lượng từ 1 đến 99.');
        } else {
            $quantity = max(1, $quantity);
            $max = min(99, (int) $stock);
            $_SESSION['cart'][$id] = min($quantity, $max);
            flash('success', $quantity > $max ? 'Số lượng đã được điều chỉnh theo tồn kho hiện có.' : 'Đã cập nhật giỏ hàng.');
        }
        redirect('cart.php');
    }
    if (is_ajax()) json_response(['ok' => false, 'message' => $message, 'count' => cart_count()], 400);
    flash('error', $message);
    redirect('cart.php');
}
$items = cart_items($pdo);
$total = array_sum(array_column($items, 'line_total'));
$allAvailable = true;
foreach ($items as $item) if ((int) $item['stock'] < (int) $item['quantity']) $allAvailable = false;
$pageTitle = 'Giỏ hàng - MiniGo';
render_header();
?>
<main class="ref-container ref-cart-page">
    <h1>Giỏ hàng <span>(<?= cart_count() ?> sản phẩm)</span></h1>
    <?php if (!$items): ?>
        <div class="ref-empty ref-cart-empty"><h2>Giỏ hàng của bạn đang trống</h2><p>Hãy chọn những sản phẩm yêu thích để thêm vào giỏ hàng.</p><a class="ref-button" href="catalog.php">Tiếp tục mua sắm</a></div>
    <?php else: ?>
    <div class="ref-cart-layout">
        <div>
            <div class="ref-cart-list"><div class="ref-cart-head"><span>Sản phẩm</span><span>Đơn giá</span><span>Số lượng</span><span>Thành tiền</span><span></span></div>
                <?php foreach ($items as $item): ?>
                <div class="ref-cart-row">
                    <div class="ref-cart-product"><a href="product-detail.php?id=<?= (int)$item['id'] ?>"><img src="<?= e(product_image($item['image'])) ?>" alt="<?= e($item['name']) ?>"></a><div><a href="product-detail.php?id=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a><small><?= e($item['category_name']) ?></small><?php if ((int)$item['stock'] < (int)$item['quantity']): ?><small class="stock-warning">Vượt quá tồn kho (còn <?= (int)$item['stock'] ?>)</small><?php endif; ?></div></div>
                    <span class="ref-cart-unit"><?= money($item['price']) ?></span>
                    <form class="ref-cart-qty" method="post" action="cart.php"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>"><div class="ref-qty"><button type="submit" name="change" value="minus" aria-label="Giảm số lượng <?= e($item['name']) ?>">−</button><label class="visually-hidden" for="qty-<?= (int)$item['id'] ?>">Số lượng</label><input id="qty-<?= (int)$item['id'] ?>" type="number" name="quantity" min="1" max="99" value="<?= (int)$item['quantity'] ?>" data-cart-quantity><button type="submit" name="change" value="plus" aria-label="Tăng số lượng <?= e($item['name']) ?>">+</button></div><button class="ref-update-qty" type="submit">Cập nhật</button></form>
                    <span class="ref-cart-line"><?= money($item['line_total']) ?></span>
                    <form class="ref-remove-form" method="post" action="cart.php"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>"><button type="submit" class="ref-remove" aria-label="Xóa <?= e($item['name']) ?> khỏi giỏ hàng">×</button></form>
                </div><?php endforeach; ?>
            </div>
            <a class="ref-continue" href="catalog.php">← Tiếp tục mua sắm</a>
        </div>
        <div class="ref-cart-summary-wrap">
            <aside class="ref-cart-summary">
                <div class="ref-summary-row"><span>Tổng tiền (<?= cart_count() ?> sản phẩm)</span><strong><?= money($total) ?></strong></div>
                <div class="ref-summary-row"><span>Giảm giá</span><span class="ref-red">-0đ</span></div>
                <div class="ref-summary-row"><span>Phí vận chuyển</span><span>Cửa hàng xác nhận</span></div>
                <div class="ref-summary-row ref-summary-total"><strong>Thành tiền</strong><strong><?= money($total) ?></strong></div>
                <a class="ref-button ref-block ref-checkout" href="checkout.php" <?= !$allAvailable ? 'aria-disabled="true" onclick="return false"' : '' ?>><?= $allAvailable ? 'Tiến hành thanh toán' : 'Vui lòng cập nhật giỏ hàng' ?></a>
                <form class="ref-coupon" method="post" action="cart.php"><?= csrf_field() ?><input type="hidden" name="action" value="coupon"><strong><?= icon('ticket') ?> Bạn có mã giảm giá?</strong><div><label class="visually-hidden" for="coupon">Mã giảm giá</label><input id="coupon" name="coupon" maxlength="100" placeholder="Nhập mã giảm giá" required><button class="ref-button" type="submit">Áp dụng</button></div></form>
            </aside>
        </div>
    </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
