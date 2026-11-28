<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    // Bản xem trước HTTPS có thể được nhúng khác nguồn gốc; hỗ trợ cookie iframe
    // tại e2b.app, trong khi cài đặt thông thường giữ SameSite=Lax.
    $host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
    $preview = str_ends_with($host, '.e2b.app');
    $forwardedProto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
    $secure = $preview || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
    session_name('MINIGO_STORE_V2');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => $preview ? 'None' : 'Lax',
    ]);
    session_start();
}
date_default_timezone_set('Asia/Ho_Chi_Minh');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = ['db_host' => '127.0.0.1', 'db_port' => '3306', 'db_name' => 'minigo', 'db_user' => 'root', 'db_password' => ''];
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_port'], $config['db_name']);
    try {
        $pdo = new PDO($dsn, $config['db_user'], $config['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Lưu và hiển thị thời gian thống nhất theo giờ Việt Nam.
        $pdo->exec("SET time_zone = '+07:00'");
        return $pdo;
    } catch (PDOException $exception) {
        error_log('MiniGo database connection failed: ' . $exception->getMessage());
        http_response_code(503);
        echo '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Chưa kết nối cơ sở dữ liệu</title>';
        echo '<body style="font:16px/1.6 Arial,sans-serif;color:#173153;background:#f4f8fd;padding:48px 20px"><main style="max-width:650px;margin:auto;background:white;border:1px solid #e4edf7;border-radius:18px;padding:32px"><h1>MiniGo chưa kết nối được MySQL</h1><p>Hãy khởi động MySQL, import <code>database/minigo.sql</code> và kiểm tra cấu hình kết nối.</p><p>Xem tệp <code>MiniGoAd/README.md</code> để biết hướng dẫn cài đặt.</p></main></body></html>';
        exit;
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
        $original = __DIR__ . '/../' . $image;
        $optimized = 'images/products/' . substr($filename, 0, -4) . '.webp';
        if (is_file($original) && is_file(__DIR__ . '/../' . $optimized) && hash_file('sha256', $original) === $known[$filename]) {
            $displayPath = $optimized;
        }
    }
    return $cache[$image] = asset_url($displayPath);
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

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        if (is_ajax()) {
            json_response(['ok' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], 419);
        }
        http_response_code(419);
        exit('<!doctype html><meta charset="utf-8"><p>Phiên làm việc đã hết hạn. Vui lòng quay lại và tải lại trang.</p>');
    }
}

// Cookie ghi nhớ tách khỏi PHP session, để vẫn hoạt động sau khi phiên hết hạn.
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function current_return_url(): string
{
    $name = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $allowed = ['index.php', 'product.php', 'catalog.php', 'categories.php', 'product-detail.php'];
    if (!in_array($name, $allowed, true)) {
        return 'index.php';
    }
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return $name . ($query !== '' ? '?' . $query : '');
}

function safe_return_url($input): string
{
    if (!is_string($input) || strpbrk($input, "\r\n") !== false) {
        return 'index.php';
    }
    $parts = parse_url($input);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['fragment'])) {
        return 'index.php';
    }
    $path = $parts['path'] ?? '';
    if (!in_array($path, ['index.php', 'product.php', 'catalog.php', 'categories.php', 'product-detail.php'], true)) {
        return 'index.php';
    }
    return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
}

function cart_count(): int
{
    return array_sum(array_map('intval', $_SESSION['cart'] ?? []));
}

function cart_items(PDO $pdo): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart || !is_array($cart)) {
        return [];
    }
    $ids = array_values(array_filter(array_map('intval', array_keys($cart)), static fn($id) => $id > 0));
    if (!$ids) {
        $_SESSION['cart'] = [];
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $query = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id IN ($marks)");
    $query->execute($ids);
    $byId = [];
    foreach ($query as $row) {
        $byId[(int) $row['id']] = $row;
    }
    $items = [];
    foreach ($ids as $id) {
        if (!isset($byId[$id])) {
            unset($_SESSION['cart'][$id]);
            continue;
        }
        $row = $byId[$id];
        $row['quantity'] = max(1, min(99, (int) ($cart[$id] ?? 1)));
        $row['line_total'] = price_in_cents($row['price']) * $row['quantity'] / 100;
        $items[] = $row;
    }
    return $items;
}

function categories(PDO $pdo): array
{
    $rows = $pdo->query('SELECT c.id, c.name, c.image, COUNT(p.id) AS product_count
        FROM categories c LEFT JOIN products p ON p.category_id=c.id
        GROUP BY c.id, c.name, c.image ORDER BY c.id')->fetchAll();
    foreach ($rows as &$row) $row['slug'] = category_slug((int)$row['id']);
    return $rows;
}


// Giá gốc và thứ tự nổi bật của sản phẩm mẫu lấy từ danh mục ban đầu.
function product_compare_price_sql(): string
{
    $prices = [
        1 => 25990000,
        2 => 32990000,
        3 => 27990000,
        4 => 39990000,
        5 => 17990000,
        6 => 26990000,
        7 => 16990000,
        8 => 18990000,
        9 => 17990000,
        10 => 219000,
        11 => 32000,
        12 => 359000,
        13 => 289000,
        14 => 240000,
        15 => 129000,
        16 => 59000,
        17 => 2490000,
        18 => 990000,
        19 => 699000,
        20 => 209000,
        21 => 239000,
        22 => 249000,
        23 => 199000,
        24 => 359000,
        25 => 199000,
        26 => 399000,
        27 => 159000,
        28 => 99000,
        29 => 59000,
        30 => 79000,
        31 => 499000,
        32 => 249000,
        33 => 249000,
        34 => 219000,
        35 => 559000,
        36 => 429000,
        37 => 229000,
        38 => 299000,
        39 => 249000,
        40 => 109000,
        41 => 99000,
        42 => 189000,
        43 => 279000,
        44 => 429000,
        45 => 129000,
    ];
    return product_display_case($prices);
}

function product_feature_rank_sql(): string
{
    return product_display_case([1 => 2, 2 => 5, 3 => 6, 5 => 4, 6 => 3, 9 => 1, 10 => 12, 17 => 10, 23 => 9, 24 => 11, 35 => 8, 37 => 7], '0');
}

function product_display_case(array $values, string $default = 'NULL'): string
{
    if (!$values) return $default;
    $cases = [];
    foreach ($values as $id => $value) {
        $cases[] = 'WHEN ' . (int)$id . ' THEN ' . (int)$value;
    }
    return '(CASE p.id ' . implode(' ', $cases) . ' ELSE ' . $default . ' END)';
}

function category_slug(int $id): string
{
    $original = [1 => 'thiet-bi-dien-tu', 2 => 'nhu-yeu-pham', 3 => 'my-pham',
        4 => 'quan-ao', 5 => 'giay-dep', 6 => 'do-choi'];
    return $original[$id] ?? 'danh-muc-' . $id;
}

function price_in_cents($price): int
{
    [$whole, $fraction] = array_pad(explode('.', (string)$price, 2), 2, '');
    return (int)$whole * 100 + (int)str_pad($fraction, 2, '0');
}

function cents_as_decimal(int $cents): string
{
    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}

function discount_percent(array $product): int
{
    $price = (float) ($product['price'] ?? 0);
    $old = (int) ($product['compare_price'] ?? 0);
    return $old > $price && $old > 0 ? (int) round(($old - $price) / $old * 100) : 0;
}

function icon(string $name, string $class = ''): string
{
    $icons = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M4.5 20c.5-4 3-6 7.5-6s7 2 7.5 6"/>',
        'cart' => '<path d="M3 4h2l2.1 10.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>',
        'bag' => '<path d="M5 8h14l1 12H4L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/>',
        'arrow' => '<path d="M5 12h14M14 7l5 5-5 5"/>',
        'chevron' => '<path d="m9 18 6-6-6-6"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'package' => '<path d="m12 3 8.5 4.5v9L12 21l-8.5-4.5v-9L12 3Z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9M8 5l8.5 4.5"/>',
        'truck' => '<path d="M3 5h12v11H3zM15 9h3l3 3v4h-6z"/><circle cx="7.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>',
        'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',
        'sparkle' => '<path d="m12 3 1.7 5.3L19 10l-5.3 1.7L12 17l-1.7-5.3L5 10l5.3-1.7L12 3ZM19 16l.6 1.9 1.9.6-1.9.6L19 21l-.6-1.9-1.9-.6 1.9-.6L19 16Z"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 2.7 2.7L16.5 9"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'filter' => '<path d="M4 7h16M7 12h10M10 17h4"/>',
        'tag' => '<path d="M20 13 13 20l-9-9V4h7l9 9Z"/><circle cx="8" cy="8" r="1"/>',
        'location' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'phone' => '<path d="M5 3h4l1.3 4-2.1 1.7a15 15 0 0 0 7.1 7.1L17 13.7l4 1.3v4a2 2 0 0 1-2.2 2C10.3 20.2 3.8 13.7 3 5.2A2 2 0 0 1 5 3Z"/>',
        'logout' => '<path d="M10 17v3H4V4h6v3M13 8l4 4-4 4M8 12h9"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'lock' => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'ticket' => '<path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4V7Z"/><path d="m10 10 4 4M14 10l-4 4"/>',
        'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h9a6 6 0 0 1 6 6v4"/>',
    ];
    $body = $icons[$name] ?? '';
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

function order_status_label(string $status): string
{
    return ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'][$status] ?? $status;
}


function render_header(): void
{
    global $pageTitle, $activeNav;
$pageTitle = $pageTitle ?? 'MiniGo – Mua sắm online';
$activeNav = $activeNav ?? '';
$headerSearch = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$user = current_user();
$pageName = preg_replace('/[^a-z0-9-]/', '', strtolower(pathinfo(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php'), PATHINFO_FILENAME)));
if ($pageName === 'product-detail') $pageName = 'product';
$isAuthPage = in_array($pageName, ['login', 'register'], true);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0879e8">
    <meta name="description" content="MiniGo – mua sắm trực tuyến với nhiều danh mục sản phẩm.">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="images/logo.png" type="image/png">
    <link rel="stylesheet" href="style.css">
</head>
<body class="reference-layout page-<?= e($pageName) ?><?= $isAuthPage ? ' ref-auth-page' : '' ?>">
<?php if ($isAuthPage): ?>
<header class="ref-auth-header"><a href="index.php" class="ref-brand" aria-label="MiniGo – Trang chủ"><img src="images/logo.png" alt=""><span>MiniGo</span></a></header>
<?php else: ?>
<header class="ref-header">
    <div class="ref-topbar">
        <a href="index.php" class="ref-brand" aria-label="MiniGo – Trang chủ"><img src="images/logo.png" alt=""><span>MiniGo</span></a>
        <form class="ref-search" action="catalog.php" method="get" role="search">
            <label class="visually-hidden" for="site-search">Tìm kiếm sản phẩm</label>
            <input id="site-search" type="search" name="q" value="<?= e($headerSearch) ?>" placeholder="Tìm kiếm sản phẩm..." autocomplete="off">
            <button type="submit" aria-label="Tìm kiếm"><?= icon('search') ?></button>
        </form>
        <div class="ref-header-actions">
            <?php if (!$user): ?><a class="ref-account-text" href="login.php">Đăng nhập</a><a class="ref-account-text" href="register.php">Đăng ký</a>
            <?php else: ?><span class="ref-account-text">Xin chào, <?= e($user['name']) ?></span><form class="ref-logout" action="logout.php" method="post"><?= csrf_field() ?><button type="submit">Đăng xuất</button></form><?php endif; ?>
            <a class="ref-header-icon" href="<?= $user ? 'index.php' : 'login.php' ?>" aria-label="<?= $user ? 'Đơn hàng của tôi' : 'Tài khoản' ?>"><?= icon('user') ?></a>
            <a class="cart-action ref-cart-action" href="cart.php" aria-label="Giỏ hàng, <?= cart_count() ?> sản phẩm"><span class="cart-icon-wrap"><?= icon('cart') ?><span class="cart-count ref-cart-count" data-cart-count <?= cart_count() === 0 ? 'hidden' : '' ?>><?= cart_count() ?></span></span></a>
        </div>
    </div>
    <nav class="ref-nav" aria-label="Điều hướng chính"><div class="ref-nav-inner">
        <a href="index.php">Trang chủ</a><a href="categories.php">Danh mục</a><a href="catalog.php">Sản phẩm</a><a href="catalog.php?sale=1">Khuyến mãi</a><a href="#lien-he">Liên hệ</a>
    </div></nav>
</header>
<?php endif; ?>
<?php foreach (consume_flashes() as $notice): if (($notice['type'] ?? '') !== 'error') continue; ?><div class="ref-flash-wrap"><div class="alert alert-error" role="alert"><?= icon('shield') ?><span><?= e($notice['message'] ?? '') ?></span></div></div><?php endforeach; ?>
<div class="toast" role="status" aria-live="polite" data-toast></div>
<?php }
