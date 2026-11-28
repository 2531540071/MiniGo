<?php
require __DIR__ . '/includes/header.php';
$pdo = db();
$items = cart_items($pdo);
if (!$items) redirect('cart.php');
$user = current_user();
$errors = [];
$name = $user['name'] ?? '';
$phone = '';
$address = '';
$note = '';
$total = array_sum(array_column($items, 'line_total'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim(is_string($_POST['customer_name'] ?? null) ? $_POST['customer_name'] : '');
    $phone = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
    $address = trim(is_string($_POST['address'] ?? null) ? $_POST['address'] : '');
    $note = trim(is_string($_POST['note'] ?? null) ? $_POST['note'] : '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Vui lòng nhập họ tên từ 2 đến 100 ký tự.';
    if (!preg_match('/^[0-9+().\- ]{9,20}$/', $phone)) $errors[] = 'Vui lòng nhập số điện thoại hợp lệ.';
    if (mb_strlen($address) < 8 || mb_strlen($address) > 255) $errors[] = 'Vui lòng nhập địa chỉ nhận hàng đầy đủ.';
    if (mb_strlen($note) > 1000) $errors[] = 'Ghi chú không được vượt quá 1.000 ký tự.';
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $ids = array_map(static fn($item) => (int)$item['id'], $items);
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $lock = $pdo->prepare("SELECT id,name,price,stock FROM products WHERE id IN ($marks) FOR UPDATE");
            $lock->execute($ids);
            $fresh = [];
            foreach ($lock->fetchAll() as $row) $fresh[(int)$row['id']] = $row;
            $orderItems = [];
            $freshTotal = 0;
            foreach ($items as $item) {
                $id = (int)$item['id'];
                $qty = (int)$item['quantity'];
                if (!isset($fresh[$id]) || (int)$fresh[$id]['stock'] < $qty) {
                    throw new RuntimeException('Sản phẩm ' . $item['name'] . ' không đủ tồn kho. Vui lòng quay lại giỏ hàng để điều chỉnh.');
                }
                $product = $fresh[$id];
                $subtotal = price_in_cents($product['price']) * $qty;
                $freshTotal += $subtotal;
                $orderItems[] = [$id, $product['name'], $product['price'], $qty];
            }
            if ($freshTotal > 999999999999) throw new RuntimeException('Tổng tiền vượt quá giới hạn của một đơn hàng.');
            $orderNumber = 'MG' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            $insert = $pdo->prepare('INSERT INTO orders (order_number,user_id,customer_name,phone,address,note,total,payment_method,status) VALUES (?,?,?,?,?,?,?,\'cod\',\'pending\')');
            $insert->execute([$orderNumber, $user['id'] ?? null, $name, $phone, $address, $note, cents_as_decimal($freshTotal)]);
            $orderId = (int)$pdo->lastInsertId();
            $insertItem = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,unit_price,quantity) VALUES (?,?,?,?,?)');
            $decrease = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($orderItems as [$id,$productName,$price,$qty]) {
                $insertItem->execute([$orderId,$id,$productName,$price,$qty]);
                $decrease->execute([$qty,$id,$qty]);
                if ($decrease->rowCount() !== 1) throw new RuntimeException('Tồn kho vừa thay đổi. Vui lòng thử đặt hàng lại.');
            }
            $pdo->commit();
            $_SESSION['cart'] = [];
            $_SESSION['last_order_number'] = $orderNumber;
            redirect('order-success.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $exception instanceof RuntimeException ? $exception->getMessage() : 'Chưa thể tạo đơn hàng. Vui lòng thử lại.';
            if (!$exception instanceof RuntimeException) error_log('MiniGo checkout failed: ' . $exception->getMessage());
        }
    }
}
$pageTitle = 'Thanh toán - MiniGo';
render_header();
?>
<main class="ref-container checkout-page">
    <h1>Thông tin thanh toán</h1>
    <p class="checkout-intro">Vui lòng điền thông tin nhận hàng. MiniGo hiện hỗ trợ thanh toán khi nhận hàng (COD).</p>
    <?php if ($errors): ?><div class="alert alert-error checkout-errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <div class="checkout-layout">
        <form class="checkout-form" method="post" action="checkout.php">
            <?= csrf_field() ?>
            <h2>Thông tin người nhận</h2>
            <label>Họ và tên<input type="text" name="customer_name" maxlength="100" value="<?= e($name) ?>" required></label>
            <label>Số điện thoại<input type="tel" name="phone" maxlength="20" value="<?= e($phone) ?>" placeholder="Ví dụ: 0912345678" required></label>
            <label>Địa chỉ nhận hàng<textarea name="address" rows="3" maxlength="255" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành" required><?= e($address) ?></textarea></label>
            <label>Ghi chú đơn hàng (không bắt buộc)<textarea name="note" rows="3" maxlength="1000" placeholder="Ghi chú thêm cho cửa hàng..."><?= e($note) ?></textarea></label>
            <div class="checkout-payment"><strong>Phương thức thanh toán</strong><label><input type="radio" checked disabled> Thanh toán khi nhận hàng (COD)</label><small>Bạn thanh toán cho nhân viên giao hàng khi nhận được sản phẩm.</small></div>
            <button class="ref-button checkout-submit" type="submit">Đặt hàng</button>
        </form>
        <aside class="checkout-summary"><h2>Đơn hàng của bạn</h2>
            <?php foreach ($items as $item): ?><div class="checkout-item"><img src="<?= e(product_image($item['image'])) ?>" alt=""><div><strong><?= e($item['name']) ?></strong><small>Số lượng: <?= (int)$item['quantity'] ?></small></div><b><?= money($item['line_total']) ?></b></div><?php endforeach; ?>
            <div class="checkout-total"><span>Tổng thanh toán</span><strong><?= money($total) ?></strong></div>
        </aside>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
