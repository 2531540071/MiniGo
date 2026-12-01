<?php
require_once __DIR__ . '/index.php';

$id = admin_id($_GET);
$action = admin_string($_GET, 'action');
$base = 'users.php';
$error = '';
if ($id) {
    $user = admin_rows('SELECT id, name, email, created_at FROM users WHERE id=?', [$id])[0] ?? null;
    if (!$user) admin_not_found('Người dùng', 'users', $base);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (!$id) admin_not_found('Người dùng', 'users', $base);
    if (!in_array($action, ['edit', 'delete'], true)) {
        http_response_code(403);
        exit('Thao tác chỉ áp dụng cho tài khoản khách hàng.');
    }

    try {
        if ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
            $stmt->execute([$id]);
            if (!$stmt->rowCount()) throw new DomainException('Tài khoản đã thay đổi. Hãy tải lại trang.');
            admin_finish($base, 'Đã xóa tài khoản khách hàng. Các đơn đã đặt vẫn được lưu.');
        }

        $user['name'] = admin_string($_POST, 'name');
        $user['email'] = strtolower(admin_string($_POST, 'email'));
        if (mb_strlen($user['name']) < 2 || mb_strlen($user['name']) > 100) {
            throw new DomainException('Tên phải có từ 2 đến 100 ký tự.');
        }
        if (strlen($user['email']) > 150 || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Vui lòng nhập địa chỉ email hợp lệ.');
        }
        $pdo->prepare("UPDATE users SET name=?, email=? WHERE id=?")->execute([$user['name'], $user['email'], $id]);
        admin_finish($base . '?id=' . $id, 'Đã cập nhật thông tin khách hàng.');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            $error = 'Email này đã được sử dụng.';
        } else {
            error_log('MiniGo admin user: ' . $exception->getMessage());
            $error = 'Chưa thể cập nhật tài khoản. Vui lòng thử lại.';
        }
    }
}

if ($id) {
    admin_header('Chi tiết người dùng', 'users');
    ?>
    <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <section class="panel">
        <div class="panel-heading"><h2><?= e($user['name']) ?></h2><span class="badge">Khách hàng</span></div>
        <?php if ($action === 'edit'): ?>
            <form method="post" class="fields">
                <?= csrf_field() ?>
                <label>Họ tên<input name="name" required minlength="2" maxlength="100" value="<?= e($user['name']) ?>"></label>
                <label>Email<input name="email" type="email" required maxlength="150" value="<?= e($user['email']) ?>"></label>
                <div class="actions wide"><button type="submit" class="button primary">Lưu</button><a class="button" href="users.php?id=<?= $id ?>">Quay lại</a></div>
            </form>
        <?php elseif ($action === 'delete'): ?>
            <p>Xóa tài khoản <strong><?= e($user['email']) ?></strong>? Các đơn đã đặt vẫn được lưu để tra cứu.</p>
            <form method="post" class="actions"><?= csrf_field() ?><button class="button danger" type="submit">Xác nhận xóa</button><a class="button" href="users.php?id=<?= $id ?>">Quay lại</a></form>
        <?php else: ?>
            <dl class="details">
                <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
                <div><dt>Ngày đăng ký</dt><dd><?= e($user['created_at']) ?></dd></div>
            </dl>
            <div class="actions">
                <a class="button" href="users.php">Về danh sách</a>
                <a class="button primary" href="users.php?id=<?= $id ?>&amp;action=edit">Sửa thông tin</a><a class="button red" href="users.php?id=<?= $id ?>&amp;action=delete">Xóa tài khoản</a>
            </div>
        <?php endif; ?>
    </section>
    <?php if (!in_array($action, ['edit', 'delete'], true)): ?>
        <?php $recent = admin_rows('SELECT id, order_number, customer_name, total, status, created_at FROM orders WHERE user_id=? ORDER BY id DESC', [$id]); ?>
        <section class="panel">
            <div class="panel-heading"><h2>Lịch sử đơn hàng</h2></div>
            <?php render_order_table($recent); ?>
        </section>
    <?php endif; ?>
    <?php
} else {
    if (array_key_exists('id', $_GET)) admin_not_found('Khách hàng', 'users', $base);
    $keyword = mb_substr(admin_string($_GET, 'q'), 0, 180);
    $params = ['%' . $keyword . '%', '%' . $keyword . '%'];
    $where = "WHERE (u.name LIKE ? OR u.email LIKE ?)";
    $total = (int) admin_rows("SELECT COUNT(*) AS total FROM users u $where", $params)[0]['total'];
    $query = ['q' => $keyword];
    $select = "SELECT u.id, u.name, u.email,
        (SELECT o.phone FROM orders o WHERE o.user_id=u.id AND o.phone<>'' ORDER BY o.id DESC LIMIT 1) AS phone,
        (SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) AS order_count,
        (SELECT COALESCE(SUM(o.total), 0) FROM orders o WHERE o.user_id=u.id AND o.status='completed') AS spending
        FROM users u";
    if (admin_string($_GET, 'export') === 'csv') {
        $selected = list_selected_ids($_GET);
        if ($selected) {
            $where .= ' AND u.id IN (' . implode(',', array_fill(0, count($selected), '?')) . ')';
            $params = array_merge($params, $selected);
        }
        $rows = admin_rows("$select $where ORDER BY u.id DESC", $params);
        export_csv('khach-hang.csv', ['Mã khách', 'Khách hàng', 'Email', 'Điện thoại', 'Số đơn', 'Tổng chi tiêu (VNĐ)'],
            $rows, static fn($row) => ['KH-' . $row['id'], $row['name'], $row['email'], $row['phone'], $row['order_count'], $row['spending']]);
    }
    $perPage = 5;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, admin_id($_GET, 'page') ?? 1);
    $offset = ($page - 1) * $perPage;
    $users = admin_rows("$select $where ORDER BY u.id DESC LIMIT $perPage OFFSET $offset", $params);
    admin_header('Khách hàng', 'users');
    ?>
    <div class="list-toolbar">
        <?php list_tabs($base, $query, ['' => 'Tất cả (' . number_format($total, 0, ',', '.') . ')'], ''); ?>
        <?php if ($keyword !== ''): ?><a class="panel-link" href="<?= e($base) ?>">Xóa tìm kiếm</a><?php endif; ?>
    </div>
    <section class="panel list-panel">
        <div class="panel-heading list-heading"><h2>Danh sách khách hàng</h2></div>
        <div class="table-scroll"><table class="list-table customer-list">
            <thead><tr>
                <th>Mã khách</th><th>Họ tên</th><th>Email</th><th>Số điện thoại</th><th>Số đơn</th><th>Tổng chi tiêu</th><th>Trạng thái</th><th>Thao tác</th>
            </tr></thead>
            <tbody>
            <?php foreach ($users as $row): $rowUrl = 'users.php?id=' . (int) $row['id']; ?>
                <tr>
                    <td class="nowrap"><a class="table-name" href="<?= e($rowUrl) ?>">#KH-<?= (int) $row['id'] ?></a></td>
                    <td><span class="list-name"><?= e($row['name']) ?></span></td>
                    <td class="secondary"><?= e($row['email']) ?></td>
                    <td class="secondary nowrap"><?= e($row['phone'] ?? '—') ?></td>
                    <td><?= (int) $row['order_count'] ?></td>
                    <td class="nowrap"><strong><?= money($row['spending']) ?></strong></td>
                    <td><span class="badge completed">Đang hoạt động</span></td>
                    <td><div class="row-links icon-links">
                        <a class="icon-button" href="<?= e($rowUrl) ?>" title="Xem chi tiết và sửa khách hàng" aria-label="Sửa khách hàng <?= e($row['name']) ?>"><?= admin_icon('edit', 14) ?></a>
                        <a class="icon-button red" href="<?= e($rowUrl . '&action=delete') ?>" title="Xóa khách hàng" aria-label="Xóa khách hàng <?= e($row['name']) ?>"><?= admin_icon('trash', 14) ?></a>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td class="empty" colspan="8">Không tìm thấy khách hàng phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <?php list_pagination($base, $query, $page, $pages); ?>
    </section>
    <?php
}
admin_footer();
