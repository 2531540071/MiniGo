<?php
require __DIR__ . '/includes/header.php';
$orderNumber = $_SESSION['last_order_number'] ?? '';
if (!is_string($orderNumber) || !preg_match('/^MG[0-9]{6}[A-F0-9]{6}$/', $orderNumber)) redirect('index.php');
unset($_SESSION['last_order_number']);
$pageTitle = 'Đặt hàng thành công - MiniGo';
render_header();
?>
<main class="ref-container order-success-page"><section class="order-success-card"><div class="order-success-icon">✓</div><h1>Đặt hàng thành công!</h1><p>Cảm ơn bạn đã mua sắm tại MiniGo. Cửa hàng sẽ liên hệ để xác nhận đơn hàng và phí vận chuyển.</p><div class="order-number">Mã đơn hàng: <strong><?= e($orderNumber) ?></strong></div><p>Phương thức thanh toán: <strong>Thanh toán khi nhận hàng (COD)</strong></p><a class="ref-button" href="catalog.php">Tiếp tục mua sắm</a></section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
