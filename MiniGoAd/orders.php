<?php
require_once __DIR__ . '/index.php';

$transitions = [
    'pending' => ['confirmed', 'cancelled'],
    'confirmed' => ['shipping', 'cancelled'],
    'shipping' => ['completed', 'cancelled'],
    'completed' => [],
    'cancelled' => [],
];
$id = admin_id($_GET);
$confirmCancellation = admin_string($_GET, 'action') === 'cancel';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (!$id) admin_not_found('Đơn hàng', 'orders', 'orders.php');
    $target = admin_string($_POST, 'status');
    try {
        $pdo->beginTransaction();
        $locked = admin_rows('SELECT status FROM orders WHERE id=? FOR UPDATE', [$id]);
        if (!$locked) throw new DomainException('Đơn hàng này không còn tồn tại.');
        $current = $locked[0]['status'];
        if (!in_array($target, $transitions[$current] ?? [], true)) {
            throw new DomainException('Trạng thái đơn đã thay đổi hoặc không thể chuyển theo lựa chọn này.');
        }
        if ($target === 'cancelled') {
            $restock = $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
            $itemsToRestore = admin_rows('SELECT product_id, SUM(quantity) AS quantity FROM order_items
                WHERE order_id=? AND product_id IS NOT NULL GROUP BY product_id ORDER BY product_id', [$id]);
            foreach ($itemsToRestore as $item) $restock->execute([$item['quantity'], $item['product_id']]);
        }
        $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$target, $id]);
        $pdo->commit();
        admin_finish('orders.php?id=' . $id, $target === 'cancelled'
            ? 'Đã hủy đơn và hoàn tồn kho cho sản phẩm còn trong danh mục.'
            : 'Đã cập nhật trạng thái đơn hàng.');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log('MiniGo admin order: ' . $exception->getMessage());
        $error = 'Chưa thể cập nhật đơn hàng. Vui lòng thử lại.';
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}

if ($id) {
    $order = admin_rows('SELECT o.*, u.email FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?', [$id])[0] ?? null;
    if (!$order) admin_not_found('Đơn hàng', 'orders', 'orders.php');
    $items = admin_rows('SELECT i.*, COALESCE(p.image, \'images/logo.png\') AS image, i.unit_price * i.quantity AS subtotal
        FROM order_items i LEFT JOIN products p ON p.id=i.product_id WHERE i.order_id=? ORDER BY i.id', [$id]);
    $nextStatuses = $transitions[$order['status']] ?? [];
    admin_header('Đơn hàng ' . $order['order_number'], 'orders', 'Thông tin nhận hàng và các sản phẩm đã đặt.', 'orders.php');
    ?>
    <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <section class="panel">
        <div class="panel-heading"><h2>Thông tin đơn hàng</h2><?= order_badge($order['status']) ?></div>
        <dl class="details">
            <div><dt>Người nhận</dt><dd><?= e($order['customer_name']) ?></dd></div>
            <div><dt>Số điện thoại</dt><dd><?= e($order['phone']) ?></dd></div>
            <div><dt>Tài khoản đặt hàng</dt><dd><?= e($order['email'] ?? 'Không gắn tài khoản') ?></dd></div>
            <div><dt>Ngày đặt</dt><dd><?= e($order['created_at']) ?></dd></div>
            <div><dt>Thanh toán</dt><dd><?= e($order['payment_method'] === 'cod' ? 'Thanh toán khi nhận hàng (COD)' : $order['payment_method']) ?></dd></div>
            <div class="wide"><dt>Địa chỉ nhận hàng</dt><dd><?= e($order['address']) ?></dd></div>
            <div class="wide"><dt>Ghi chú</dt><dd class="pre-line"><?= e($order['note'] ?: '—') ?></dd></div>
        </dl>
        <?php if ($confirmCancellation && in_array('cancelled', $nextStatuses, true)): ?>
            <p>Hủy đơn này và hoàn lại tồn kho cho các sản phẩm còn trong danh mục?</p>
            <form method="post" class="actions">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="cancelled">
                <button class="button danger" type="submit">Xác nhận hủy đơn</button>
            </form>
        <?php elseif ($nextStatuses): ?>
            <form method="post" class="order-update">
                <?= csrf_field() ?>
                <label>Chuyển trạng thái<select name="status" required><option value="">Chọn trạng thái</option>
                    <?php foreach ($nextStatuses as $status): ?><option value="<?= e($status) ?>"><?= e(order_status_label($status)) ?></option><?php endforeach; ?>
                </select></label>
                <button class="button primary" type="submit">Cập nhật</button>
            </form>
            <p class="muted">Hủy đơn sẽ hoàn lại tồn kho cho sản phẩm còn trong danh mục.</p>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-heading"><h2>Sản phẩm trong đơn</h2></div>
        <div class="table-scroll"><table>
            <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?><tr>
                <td><div class="table-item"><img class="thumb" src="<?= e(product_image($item['image'])) ?>" alt=""><strong><?= e($item['product_name']) ?></strong></div></td>
                <td class="nowrap"><?= money($item['unit_price']) ?></td><td><?= e($item['quantity']) ?></td><td class="nowrap"><?= money($item['subtotal']) ?></td>
            </tr><?php endforeach; ?>
            <?php if (!$items): ?><tr><td class="empty" colspan="4">Đơn chưa có dòng sản phẩm.</td></tr><?php endif; ?>
            </tbody>
            <tfoot><tr><th colspan="3" scope="row">Tổng tiền</th><td><strong><?= money($order['total']) ?></strong></td></tr></tfoot>
        </table></div>
    </section>
    <?php
} else {
    if (array_key_exists('id', $_GET)) admin_not_found('Đơn hàng', 'orders', 'orders.php');
    $keyword = mb_substr(admin_string($_GET, 'q'), 0, 180);
    $status = admin_string($_GET, 'status');
    if (!in_array($status, ORDER_STATUSES, true)) $status = '';
    $like = '%' . $keyword . '%';
    $params = [$like, $like, $like];
    $where = 'WHERE (order_number LIKE ? OR customer_name LIKE ? OR phone LIKE ?)';
    $counts = array_column(admin_rows("SELECT status, COUNT(*) AS total FROM orders $where GROUP BY status", $params), 'total', 'status');
    $total = array_sum($counts);
    $tabs = ['' => 'Tất cả (' . number_format($total, 0, ',', '.') . ')'];
    foreach (['pending', 'shipping', 'completed', 'cancelled'] as $key) {
        $tabs[$key] = order_status_label($key) . ' (' . number_format($counts[$key] ?? 0, 0, ',', '.') . ')';
    }
    if ($status === 'confirmed') {
        $tabs[$status] = 'Đang chuẩn bị (' . number_format($counts[$status] ?? 0, 0, ',', '.') . ')';
    }
    if ($status !== '') {
        $where .= ' AND status=?';
        $params[] = $status;
    }
    $query = ['q' => $keyword, 'status' => $status];
    $select = 'SELECT id, order_number, customer_name, phone, total, payment_method, status, created_at FROM orders';
    if (admin_string($_GET, 'export') === 'csv') {
        $selected = list_selected_ids($_GET);
        if ($selected) {
            $where .= ' AND id IN (' . implode(',', array_fill(0, count($selected), '?')) . ')';
            $params = array_merge($params, $selected);
        }
        $rows = admin_rows("$select $where ORDER BY id DESC", $params);
        export_csv('don-hang.csv', ['Mã đơn', 'Khách hàng', 'Điện thoại', 'Ngày đặt', 'Tổng tiền (VNĐ)', 'Phương thức thanh toán', 'Trạng thái'],
            $rows, static fn($row) => [$row['order_number'], $row['customer_name'], $row['phone'], $row['created_at'], $row['total'],
                $row['payment_method'], order_status_label($row['status'])]);
    }
    $perPage = 4;
    $pages = max(1, (int) ceil(($status === '' ? $total : ($counts[$status] ?? 0)) / $perPage));
    $page = min($pages, admin_id($_GET, 'page') ?? 1);
    $offset = ($page - 1) * $perPage;
    $orders = admin_rows("$select $where ORDER BY id DESC LIMIT $perPage OFFSET $offset", $params);
    admin_header('Đơn hàng', 'orders');
    ?>
    <div class="list-toolbar">
        <?php list_tabs('orders.php', ['q' => $keyword], $tabs, $status); ?>
        <?php if ($keyword !== ''): ?><a class="panel-link" href="<?= e(list_url('orders.php', ['status' => $status])) ?>">Xóa tìm kiếm</a><?php endif; ?>
    </div>
    <section class="panel list-panel">
        <div class="panel-heading list-heading"><h2>Danh sách đơn hàng</h2></div>
        <div class="table-scroll"><table class="list-table order-list">
            <thead><tr>
                <th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th>Thao tác</th>
            </tr></thead>
            <tbody>
            <?php foreach ($orders as $row):
                $date = new DateTimeImmutable($row['created_at']);
                $rowUrl = 'orders.php?id=' . (int) $row['id'];
                $canCancel = in_array('cancelled', $transitions[$row['status']] ?? [], true);
            ?>
                <tr>
                    <td class="nowrap"><a class="table-name" href="<?= e($rowUrl) ?>">#<?= e($row['order_number']) ?></a></td>
                    <td><span class="list-name"><?= e($row['customer_name']) ?></span></td>
                    <td class="nowrap secondary"><?= e($date->format('d/m/Y')) ?><small><?= e($date->format('H:i')) ?></small></td>
                    <td class="nowrap"><strong><?= money($row['total']) ?></strong></td>
                    <td class="secondary" title="<?= $row['payment_method'] === 'cod' ? 'Thanh toán khi nhận hàng' : e($row['payment_method']) ?>"><?= $row['payment_method'] === 'cod' ? 'COD' : e($row['payment_method'] ?: '—') ?></td>
                    <td><?= $row['status'] === 'confirmed' ? '<span class="badge confirmed">Đang chuẩn bị</span>' : order_badge($row['status']) ?></td>
                    <td><div class="row-links icon-links">
                        <a class="icon-button" href="<?= e($rowUrl) ?>" title="Cập nhật đơn hàng" aria-label="Cập nhật đơn <?= e($row['order_number']) ?>"><?= admin_icon('edit', 14) ?></a>
                        <?php if ($canCancel): ?>
                            <a class="icon-button red" href="<?= e($rowUrl . '&action=cancel') ?>" title="Hủy đơn hàng" aria-label="Hủy đơn <?= e($row['order_number']) ?>"><?= admin_icon('trash', 14) ?></a>
                        <?php else: ?>
                            <span class="icon-button red" aria-disabled="true" title="Đơn đã kết thúc"><?= admin_icon('trash', 14) ?></span>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td class="empty" colspan="7">Không tìm thấy đơn hàng phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <?php list_pagination('orders.php', $query, $page, $pages); ?>
    </section>
    <?php
}
admin_footer();
