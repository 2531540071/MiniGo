<?php
declare(strict_types=1);

// Thông tin kết nối phải trùng với cấu hình MySQL của cửa hàng MiniGo.
const ADMIN_DB_HOST = '127.0.0.1';
const ADMIN_DB_PORT = 3306;
const ADMIN_DB_NAME = 'minigo';
const ADMIN_DB_USER = 'root';
const ADMIN_DB_PASSWORD = '';

// Hai thư mục admin và public nằm cạnh nhau trong dự án.
const MINIGO_STORE_ROOT = __DIR__ . '/../public';
const MINIGO_STORE_URL = '../public';



date_default_timezone_set('Asia/Ho_Chi_Minh');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Bản quản trị không đăng nhập chỉ chạy qua địa chỉ loopback trên máy cài XAMPP.
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if (!in_array($clientIp, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
    || !preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?$/iD', $host)) {
    http_response_code(403);
    exit('<!doctype html><html lang="vi"><meta charset="utf-8"><title>MiniGo Admin</title><p>Hãy mở trang quản trị bằng địa chỉ localhost trên máy chạy XAMPP.</p></html>');
}

ini_set('session.use_strict_mode', '1');
session_name('MINIGO_PANEL');
$cookiePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/') . '/';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $cookiePath,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', ADMIN_DB_HOST, ADMIN_DB_PORT, ADMIN_DB_NAME);
    try {
        $pdo = new PDO($dsn, ADMIN_DB_USER, ADMIN_DB_PASSWORD, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
        return $pdo;
    } catch (PDOException $exception) {
        error_log('MiniGo Admin database connection failed: ' . $exception->getMessage());
        http_response_code(503);
        exit('<!doctype html><html lang="vi"><meta charset="utf-8"><title>MiniGo Admin</title><p>Chưa kết nối được MySQL. Hãy bật MySQL và kiểm tra cấu hình trong index.php.</p></html>');
    }
}

function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('<!doctype html><html lang="vi"><meta charset="utf-8"><p>Phiên làm việc đã hết hạn. Vui lòng tải lại trang.</p></html>');
    }
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($amount): string
{
    return number_format((float) $amount, (float)$amount === floor((float)$amount) ? 0 : 2, ',', '.') . 'đ';
}

/** Mã hóa từng thành phần đường dẫn để URL ảnh luôn an toàn. */
function asset_url(string $path): string
{
    $path = str_replace('\\', '/', trim($path));
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

/** Dùng ảnh WebP tối ưu nếu ảnh gốc chưa bị thay đổi; luôn trả về URL an toàn. */
function product_image(string $image): string
{
    // Chuyen duong dan cu trong database sang ten thu muc khong dau.
    // Nho do website van hien thi anh neu ban da import database phien ban truoc.
    static $legacyImagePaths = [
        'images/sanpham/thiết bị điện tử/' => 'images/sanpham/thiet-bi-dien-tu/',
        'images/sanpham/nhu yếu phẩm/' => 'images/sanpham/nhu-yeu-pham/',
        'images/sanpham/mỹ phẩm/' => 'images/sanpham/my-pham/',
        'images/sanpham/quần & áo/' => 'images/sanpham/quan-ao/',
        'images/sanpham/giày dép/' => 'images/sanpham/giay-dep/',
        'images/sanpham/đồ chơi/' => 'images/sanpham/do-choi/',
    ];
    foreach ($legacyImagePaths as $oldPath => $newPath) {
        $image = str_replace($oldPath, $newPath, $image);
    }

    static $known = [
        'iphone-17.png' => 'e2dced8d0f34bdbf5298e3553f8a17e845df4c4f41bfedb56993e4fbf4180de1',
        'iphone-18.png' => 'de62e30e3558c30cff92c9ff100db571bdde9ac955bf2bcc0dfc0d27c2abc6f8',
        'iphone-air.png' => 'ee7f0229c636c620e1461eb5bb75255b6b0253c328ca9e8e84f11ecd42a30bce',
        'iphone-duo.png' => 'bbfc9b8762f47bbe93b0085cc05d0f8cac4f311e47d002dd3b1c0aa0751f3660',
        'ipad-air.png' => 'fd9742a48adb2ac1d45d11deb9aabd929ba5cc12ba58365fff863cfb64191d15',
        'macbook-air.png' => '23199fca5a3afa9ce3665352dd1bec043cf026f2686c3ecf4f1ceff3a06dcc52',
    ];
    static $cache = [];
    if (isset($cache[$image])) return $cache[$image];

    $displayPath = $image;
    $prefix = 'images/sanpham/thiet-bi-dien-tu/';
    $filename = str_starts_with($image, $prefix) ? substr($image, strlen($prefix)) : '';
    if (isset($known[$filename])) {
        $original = MINIGO_STORE_ROOT . '/' . $image;
        $optimized = 'images/products/' . substr($filename, 0, -4) . '.webp';
        if (is_file($original) && is_file(MINIGO_STORE_ROOT . '/' . $optimized) && hash_file('sha256', $original) === $known[$filename]) {
            $displayPath = $optimized;
        }
    }
    return $cache[$image] = rtrim(MINIGO_STORE_URL, '/') . '/' . asset_url($displayPath);
}

function redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function consume_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $flashes;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function order_status_label(string $status): string
{
    return ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'][$status] ?? $status;
}






function admin_icon(string $name, int $size = 18): string
{
    $icons = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/>',
        'box' => '<path d="m12 3 9 5v8l-9 5-9-5V8Zm0 9 9-4m-9 4L3 8m9 4v9M7.5 5.5l9 5"/>',
        'cart' => '<path d="M2 3h3l3 12h11l3-8H6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 4v2"/>',
        'coin' => '<path d="M12 2v20m5-16H9a3 3 0 1 0 0 6h6a3 3 0 0 1 0 6H7"/>',
        'edit' => '<path d="M12 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7m-9 2 4-1 6-6-3-3-6 6-1 4Z"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'return' => '<path d="m10 6-6 6 6 6M4 12h16"/>',
    ];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';
}

function admin_header(string $title, string $active, string $subtitle = '', ?string $backUrl = null): void
{
    $links = [
        'home' => ['index.php', 'Tổng quan', 'grid'],
        'products' => ['products.php', 'Sản phẩm', 'box'],
        'categories' => ['categories.php', 'Loại sản phẩm', 'layers'],
        'orders' => ['orders.php', 'Đơn hàng', 'cart'],
        'users' => ['users.php', 'Khách hàng', 'users'],
    ];
    ?>
    <!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | MiniGo Admin</title>
        <link rel="icon" href="<?= e(product_image('images/logo.png')) ?>" type="image/png">
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
    <aside class="sidebar">
        <a class="brand" href="index.php" aria-label="MiniGo quản trị">
            <img src="<?= e(product_image('images/logo.png')) ?>" width="34" height="34" alt=""><span>MiniGo</span>
        </a>
        <nav aria-label="Menu quản trị">
            <?php foreach ($links as $key => [$url, $label, $icon]): ?>
            <a href="<?= e($url) ?>" <?= $key === $active ? 'aria-current="page"' : '' ?>>
                <?= admin_icon($icon) ?><?= e($label) ?>
            </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <main class="workspace">
        <div class="content">
            <header class="topbar<?= $backUrl !== null ? ' topbar-with-back' : '' ?>">
                <h1><?= e($title) ?></h1>
                <?php if ($backUrl !== null): ?>
                    <a class="button topbar-back" href="<?= e($backUrl) ?>"><?= admin_icon('return', 16) ?>Quay lại</a>
                <?php endif; ?>
                <?php if ($subtitle !== ''): ?><p><?= e($subtitle) ?></p><?php endif; ?>
            </header>
            <?php foreach (consume_flashes() as $message): ?>
                <p class="notice <?= $message['type'] === 'success' ? 'success' : 'error' ?>" role="status"><?= e($message['message']) ?></p>
            <?php endforeach; ?>
    <?php
}

function admin_footer(): void
{
    echo '</div></main></body></html>';
}

function admin_string(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function admin_rows(string $sql, array $params = []): array
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function admin_finish(string $url, string $message): void
{
    flash('success', $message);
    redirect($url);
}

function admin_not_found(string $title, string $active, string $url): void
{
    http_response_code(404);
    admin_header($title, $active);
    echo '<section class="panel"><p>Dữ liệu này không còn tồn tại.</p><a class="button" href="' . e($url) . '">Về danh sách</a></section>';
    admin_footer();
    exit;
}

function admin_id(array $input, string $key = 'id'): ?int
{
    $id = filter_var(admin_string($input, $key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

const ORDER_STATUSES = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];

function order_badge(string $status): string
{
    $tone = in_array($status, ORDER_STATUSES, true) ? $status : '';
    return '<span class="badge ' . e($tone) . '">' . e(order_status_label($status)) . '</span>';
}

function list_url(string $path, array $query): string
{
    $query = array_filter($query, static fn($value) => $value !== '');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

function list_tabs(string $path, array $query, array $tabs, string $status): void
{
    ?>
    <nav class="filter-tabs" aria-label="Lọc trạng thái">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= e(list_url($path, array_replace($query, ['status' => $key]))) ?>"
               <?= $key === $status ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php
}

function list_pagination(string $path, array $query, int $page, int $pages): void
{
    $start = max(1, min($page - 1, $pages - 2));
    ?>
    <nav class="pagination list-pagination" aria-label="Phân trang">
        <?php if ($page > 1): ?>
            <a class="button" href="<?= e(list_url($path, $query + ['page' => $page - 1])) ?>">Trước</a>
        <?php else: ?><span class="button page-disabled" aria-disabled="true">Trước</span><?php endif; ?>
        <?php for ($number = $start; $number <= min($pages, $start + 2); $number++): ?>
            <a class="button <?= $number === $page ? 'primary' : '' ?>"
               href="<?= e(list_url($path, $query + ['page' => $number])) ?>"
               <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a class="button" href="<?= e(list_url($path, $query + ['page' => $page + 1])) ?>">Sau</a>
        <?php else: ?><span class="button page-disabled" aria-disabled="true">Sau</span><?php endif; ?>
    </nav>
    <?php
}

function list_selected_ids(array $query): array
{
    $values = $query['selected'] ?? [];
    if (!is_array($values)) return [];
    $ids = [];
    foreach (array_slice($values, 0, 8) as $value) {
        $id = admin_id(['id' => $value]);
        if ($id !== null) $ids[] = $id;
    }
    return array_values(array_unique($ids));
}

function export_csv(string $filename, array $headings, array $rows, callable $columns): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $file = fopen('php://output', 'wb');
    fwrite($file, "\xEF\xBB\xBF");
    fputcsv($file, $headings, ',', '"', '');
    foreach ($rows as $row) {
        $cells = array_map(static function ($cell) {
            $cell = (string) $cell;
            return preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $cell) ? "'" . $cell : $cell;
        }, $columns($row));
        fputcsv($file, $cells, ',', '"', '');
    }
    fclose($file);
    exit;
}



function catalog_number(string $value, string $label, int $min = 0, int $max = 2147483647): int
{
    $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($number === false) throw new DomainException("$label phải là số nguyên từ $min đến $max.");
    return $number;
}

function catalog_upload(): ?string
{
    $file = $_FILES['image'] ?? null;
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        throw new DomainException('Ảnh tải lên tối đa 5 MB.');
    }
    $image = @getimagesize($file['tmp_name']);
    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $extension = $extensions[$image[2] ?? 0] ?? null;
    if (!$extension) throw new DomainException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.');
    if (!is_dir(MINIGO_STORE_ROOT . '/images')) {
        throw new DomainException('Không tìm thấy thư mục ảnh cửa hàng. Hãy kiểm tra MINIGO_STORE_ROOT trong index.php.');
    }
    $directory = MINIGO_STORE_ROOT . '/images/uploads';
    if (!is_dir($directory) && !@mkdir($directory, 0755) && !is_dir($directory)) {
        throw new DomainException('Không tạo được thư mục ảnh. Hãy kiểm tra quyền ghi của PHP.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new DomainException('Không lưu được ảnh. Hãy kiểm tra quyền ghi của PHP.');
    }
    return 'images/uploads/' . $filename;
}

function catalog_problem(Throwable $exception, bool $isProduct): string
{
    if ($exception instanceof DomainException) return $exception->getMessage();
    $code = (int) ($exception instanceof PDOException ? ($exception->errorInfo[1] ?? 0) : 0);
    if ($code === 1451 && !$isProduct) return 'Loại này còn sản phẩm. Hãy chuyển các sản phẩm sang loại khác hoặc xóa chúng trước.';
    if ($code === 1452 && $isProduct) return 'Loại sản phẩm vừa bị xóa. Hãy chọn một loại khác.';
    error_log('MiniGo admin catalog: ' . $exception->getMessage());
    return 'Chưa thể lưu thao tác. Vui lòng thử lại.';
}

function catalog_validate_name(string $name, int $max): void
{
    if ($name === '' || mb_strlen($name) > $max) {
        throw new DomainException("Tên phải có từ 1 đến $max ký tự.");
    }
}

function catalog_product_values(array $entry, array $categories): array
{
    catalog_validate_name($entry['name'], 150);
    if (mb_strlen($entry['description']) > 15000) {
        throw new DomainException('Mô tả tối đa 15.000 ký tự.');
    }
    $categoryId = admin_id($entry, 'category_id');
    if (!$categoryId || !in_array($categoryId, array_map('intval', array_column($categories, 'id')), true)) {
        throw new DomainException('Vui lòng chọn loại sản phẩm có trong danh sách.');
    }
    $price = $entry['price'];
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $price)) {
        throw new DomainException('Giá bán phải từ 0 đến 9.999.999.999,99 đồng.');
    }
    return [$categoryId, $price, catalog_number($entry['stock'], 'Tồn kho')];
}

function render_order_table(array $recent): void
{
    ?>
<div class="table-scroll"><table>
    <thead><tr><th>Mã đơn</th><th>Người nhận</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $order): ?>
        <tr><td><strong><?= e($order['order_number']) ?></strong></td><td><?= e($order['customer_name']) ?></td>
            <td class="nowrap"><?= e($order['created_at']) ?></td><td class="nowrap"><?= money($order['total']) ?></td>
            <td><?= order_badge($order['status']) ?></td><td><a href="orders.php?id=<?= (int) $order['id'] ?>">Xem chi tiết</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="6" class="empty">Chưa có đơn hàng phù hợp.</td></tr><?php endif; ?>
    </tbody>
</table></div>

    <?php
}

// Các trang khác nạp phần kết nối và hàm dùng chung, rồi tự xử lý chức năng.
$pdo = db();
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;


$orderStats = $pdo->query("SELECT COUNT(*) AS total,
    COALESCE(SUM(CASE WHEN status='completed' THEN total ELSE 0 END), 0) AS revenue FROM orders")->fetch();
$catalogStats = $pdo->query("SELECT (SELECT COUNT(*) FROM products) AS products,
    (SELECT COUNT(*) FROM users) AS customers")->fetch();
$recent = admin_rows('SELECT o.id, o.order_number, o.customer_name, o.total, o.status,
    (SELECT i.product_name FROM order_items i WHERE i.order_id=o.id ORDER BY i.id LIMIT 1) AS product_name,
    (SELECT COUNT(*) FROM order_items i WHERE i.order_id=o.id) AS item_count
    FROM orders o ORDER BY o.id DESC LIMIT 4');
$cards = [
    ['Sản phẩm', number_format($catalogStats['products'], 0, ',', '.'), 'products.php', 'box'],
    ['Đơn hàng', number_format($orderStats['total'], 0, ',', '.'), 'orders.php', 'cart'],
    ['Doanh thu', money($orderStats['revenue']), 'orders.php?status=completed', 'coin'],
    ['Khách hàng', number_format($catalogStats['customers'], 0, ',', '.'), 'users.php', 'users'],
];

$currentMonth = new DateTimeImmutable('first day of this month midnight');
$start = $currentMonth->modify('-5 months');
$monthly = array_column(admin_rows("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, SUM(total) AS revenue
    FROM orders WHERE status='completed' AND created_at >= ? AND created_at < ? GROUP BY month_key",
    [$start->format('Y-m-d H:i:s'), $currentMonth->modify('+1 month')->format('Y-m-d H:i:s')]), 'revenue', 'month_key');
$months = [];
for ($index = 0; $index < 6; $index++) {
    $month = $start->modify("+$index months");
    $months[] = ['label' => $month->format('m/y'), 'value' => (int) ($monthly[$month->format('Y-m')] ?? 0)];
}
$peak = max(array_column($months, 'value'));
$roughStep = max(1000, $peak / 4);
$magnitude = 10 ** floor(log10($roughStep));
$step = (int) (ceil($roughStep / $magnitude) * $magnitude);
$points = [];
foreach ($months as $index => $month) {
    $points[] = [$index * 160, round(220 - 216 * $month['value'] / ($step * 4), 2)];
}

admin_header('Tổng quan', 'home');
?>
<section class="stats" aria-label="Thống kê cửa hàng">
    <?php foreach ($cards as [$label, $value, $url, $icon]): ?>
        <a class="stat" href="<?= e($url) ?>">
            <span><?= e($label) ?></span><span class="stat-icon"><?= admin_icon($icon) ?></span>
            <strong><?= e($value) ?></strong>
        </a>
    <?php endforeach; ?>
</section>
<section class="panel revenue-panel">
    <div class="panel-heading"><h2>Biểu đồ</h2><span class="chart-legend">Doanh thu (VNĐ)</span></div>
    <figure class="revenue-chart">
        <div class="chart-values" aria-hidden="true">
            <?php for ($tick = 4; $tick >= 0; $tick--): ?><span><?= money($tick * $step) ?></span><?php endfor; ?>
        </div>
        <div class="chart-main">
            <svg class="chart-plot" viewBox="0 0 800 224" preserveAspectRatio="none" role="img" aria-label="Doanh thu 6 tháng theo ngày đặt, tính các đơn đã hoàn thành">
                <?php for ($tick = 0; $tick <= 4; $tick++): ?>
                    <line x1="0" x2="800" y1="<?= 4 + $tick * 54 ?>" y2="<?= 4 + $tick * 54 ?>" vector-effect="non-scaling-stroke"/>
                <?php endfor; ?>
                <polyline points="<?= e(implode(' ', array_map(static fn($point) => implode(',', $point), $points))) ?>" vector-effect="non-scaling-stroke"/>
                <?php foreach ($points as $index => [$x, $y]): ?>
                    <circle cx="<?= $x ?>" cy="<?= $y ?>" r="3.8" vector-effect="non-scaling-stroke">
                        <title><?= e($months[$index]['label'] . ' · ' . money($months[$index]['value'])) ?></title>
                    </circle>
                <?php endforeach; ?>
            </svg>
            <div class="chart-months" aria-hidden="true"><?php foreach ($months as $month): ?><span><?= e($month['label']) ?></span><?php endforeach; ?></div>
        </div>
        <figcaption class="sr-only">
            <?php foreach ($months as $month): ?>Tháng <?= e($month['label']) ?> có doanh thu <?= money($month['value']) ?>. <?php endforeach; ?>
        </figcaption>
    </figure>
    <?php if (!$peak): ?><p class="chart-empty">Chưa có doanh thu từ đơn hoàn thành trong 6 tháng này.</p><?php endif; ?>
</section>
<section class="panel">
    <div class="panel-heading"><h2>Đơn hàng gần đây</h2><a class="panel-link" href="orders.php">Xem tất cả →</a></div>
    <div class="table-scroll"><table class="dashboard-orders">
        <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Sản phẩm</th><th class="amount">Tổng tiền</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $order): ?>
            <tr>
                <td><a class="table-name nowrap" href="orders.php?id=<?= (int) $order['id'] ?>"><?= e($order['order_number']) ?></a></td>
                <td><?= e($order['customer_name']) ?></td>
                <td class="secondary"><?= e($order['product_name'] ?? '—') ?><?= $order['item_count'] > 1 ? ' +' . ((int) $order['item_count'] - 1) : '' ?></td>
                <td class="amount nowrap"><strong><?= money($order['total']) ?></strong></td>
                <td><?= order_badge($order['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="5" class="empty">Chưa có đơn hàng. Đơn mới từ cửa hàng sẽ hiển thị ở đây.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php admin_footer(); ?>
