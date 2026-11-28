<?php
require __DIR__ . '/includes/header.php';
$pdo = db();
$allCategories = categories($pdo);
$categorySlug = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
if (!preg_match('//u', $search)) $search = '';
elseif (preg_match('/^.{0,100}/us', $search, $matches)) $search = $matches[0];
if (!preg_match('/^[a-z0-9-]{0,100}$/D', $categorySlug)) $categorySlug = '__khong-tim-thay__';
$sortOptions = ['newest' => 'Mới nhất', 'price_asc' => 'Giá tăng dần', 'price_desc' => 'Giá giảm dần', 'featured' => 'Nổi bật', 'name' => 'Tên A - Z'];
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'newest';
if (!isset($sortOptions[$sort])) $sort = 'newest';
$minPrice = isset($_GET['min_price']) && is_scalar($_GET['min_price']) && preg_match('/^\d{1,10}$/', (string) $_GET['min_price']) ? (int) $_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) && is_scalar($_GET['max_price']) && preg_match('/^\d{1,10}$/', (string) $_GET['max_price']) ? (int) $_GET['max_price'] : null;
$saleOnly = isset($_GET['sale']) && $_GET['sale'] === '1';
$stockOnly = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';
$outOnly = isset($_GET['out_of_stock']) && $_GET['out_of_stock'] === '1';
$chosenCategory = null;
foreach ($allCategories as $cat) if ($cat['slug'] === $categorySlug) $chosenCategory = $cat;
$groups = [
    'thiet-bi-dien-tu' => [
        'dien-thoai' => ['Điện thoại', ['%iphone%']], 'laptop' => ['Laptop', ['%laptop%', '%macbook%']],
        'ipad' => ['Ipad', ['%ipad%']], 'tai-nghe' => ['Tai nghe', ['%tai nghe%']], 'dong-ho' => ['Đồng hồ thông minh', ['%đồng hồ%']],
    ],
    'nhu-yeu-pham' => [
        'thuc-pham' => ['Thực phẩm', ['%gạo%', '%bột%', '%mì%', '%macca%']],
        'do-gia-dung' => ['Đồ gia dụng', ['%nồi%', '%chảo%', '%quạt%', '%chăn%', '%khăn%']],
    ],
    'my-pham' => [
        'son' => ['Son môi', ['%son%']], 'kem' => ['Kem', ['%kem%']], 'phan' => ['Phấn mắt', ['%phấn%']],
    ],
    'quan-ao' => [
        'ao' => ['Áo', ['%áo%']], 'quan' => ['Quần', ['%quần%']],
    ],
    'giay-dep' => [
        'giay' => ['Giày', ['%giày%']], 'dep' => ['Dép', ['%dép%']],
    ],
    'do-choi' => [
        'xe' => ['Xe đồ chơi', ['%xe%']], 'gau-bong' => ['Gấu bông', ['%gấu bông%']],
        'tro-choi' => ['Trò chơi', ['%rubik%', '%con quay%', '%yo-yo%']], 'blind-box' => ['Blind box', ['%blind box%']],
    ],
];
$typeDefs = $groups[$categorySlug] ?? [];
$rawTypes = isset($_GET['type']) && is_array($_GET['type']) ? $_GET['type'] : [];
$selectedTypes = [];
foreach ($rawTypes as $type) if (is_string($type) && isset($typeDefs[$type]) && !in_array($type, $selectedTypes, true)) $selectedTypes[] = $type;
$compare = product_compare_price_sql();
$rank = product_feature_rank_sql();
$where = [];
$params = [];
if ($categorySlug !== '') { $where[] = 'p.category_id = ?'; $params[] = $chosenCategory['id'] ?? 0; }
if ($search !== '') { $where[] = '(p.name LIKE ? OR c.name LIKE ?)'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; }
if ($minPrice !== null) { $where[] = 'p.price >= ?'; $params[] = $minPrice; }
if ($maxPrice !== null) { $where[] = 'p.price <= ?'; $params[] = $maxPrice; }
if ($saleOnly) $where[] = "$compare > p.price";
if ($stockOnly && !$outOnly) $where[] = 'p.stock > 0';
if ($outOnly && !$stockOnly) $where[] = 'p.stock = 0';
if ($selectedTypes) {
    $parts = [];
    foreach ($selectedTypes as $type) {
        $patterns = $typeDefs[$type][1];
        $parts[] = '(' . implode(' OR ', array_fill(0, count($patterns), 'p.name LIKE ?')) . ')';
        foreach ($patterns as $pattern) $params[] = $pattern;
    }
    $where[] = '(' . implode(' OR ', $parts) . ')';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$from = ' FROM products p JOIN categories c ON c.id=p.category_id';
$countStatement = $pdo->prepare('SELECT COUNT(*)' . $from . $whereSql);
$countStatement->execute($params);
$total = (int) $countStatement->fetchColumn();
$perPage = 6;
$totalPages = max(1, (int) ceil($total / $perPage));
$requestedPage = isset($_GET['page']) && is_scalar($_GET['page']) ? (int) $_GET['page'] : 1;
$page = max(1, min($totalPages, $requestedPage));
$offset = ($page - 1) * $perPage;
$orderBy = ['featured' => "($rank = 0), $rank, p.id", 'newest' => 'p.id DESC', 'price_asc' => 'p.price ASC, p.id ASC', 'price_desc' => 'p.price DESC, p.id ASC', 'name' => 'p.name ASC, p.id ASC'][$sort];
$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, $compare AS compare_price" . $from . $whereSql . " ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();
$heading = $chosenCategory ? $chosenCategory['name'] : ($saleOnly ? 'Sản phẩm khuyến mãi' : 'Tất cả sản phẩm');
$pageTitle = $heading . ' - MiniGo';
$activeNav = $saleOnly ? 'sale' : 'catalog';
$queryParams = [];
if ($categorySlug !== '') $queryParams['category'] = $categorySlug;
if ($search !== '') $queryParams['q'] = $search;
if ($minPrice !== null) $queryParams['min_price'] = $minPrice;
if ($maxPrice !== null) $queryParams['max_price'] = $maxPrice;
if ($saleOnly) $queryParams['sale'] = '1';
if ($stockOnly) $queryParams['in_stock'] = '1';
if ($outOnly) $queryParams['out_of_stock'] = '1';
if ($selectedTypes) $queryParams['type'] = $selectedTypes;
if ($sort !== 'newest') $queryParams['sort'] = $sort;
$showBadge = false;
render_header();
?>
<main class="ref-container ref-catalog-page <?= $chosenCategory ? 'has-category' : 'all-products' ?>">
    <?php if ($chosenCategory): ?>
        <h1><?= e($heading) ?></h1><p class="ref-category-breadcrumb"><a href="categories.php">Danh mục</a> › <?= e($chosenCategory['name']) ?></p>
    <?php endif; ?>
    <div class="ref-catalog-layout <?= $chosenCategory ? 'with-sidebar' : '' ?>">
        <?php if ($chosenCategory): ?>
        <aside class="ref-filter">
            <form method="get" action="catalog.php" data-filter-form>
                <input type="hidden" name="category" value="<?= e($categorySlug) ?>"><?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?><?php if ($sort !== 'newest'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?><?php if ($saleOnly): ?><input type="hidden" name="sale" value="1"><?php endif; ?>
                <h2>Lọc theo</h2>
                <?php if ($typeDefs): ?><h3>Phân loại</h3><?php foreach ($typeDefs as $key => $definition): ?><label><input type="checkbox" name="type[]" value="<?= e($key) ?>" <?= in_array($key, $selectedTypes, true) ? 'checked' : '' ?> data-filter-control> <?= e($definition[0]) ?></label><?php endforeach; ?><?php endif; ?>
                <h3>Khoảng giá</h3><input class="ref-price-range" type="range" name="max_price" min="0" max="50000000" step="100000" value="<?= max(0, min(50000000, $maxPrice ?? 50000000)) ?>" data-price-range data-filter-control aria-label="Giá tối đa"><div class="ref-range-labels"><span>0đ</span><output data-price-output><?= money(max(0, min(50000000, $maxPrice ?? 50000000))) ?></output></div>
                <h3>Tình trạng</h3><label><input type="checkbox" name="in_stock" value="1" <?= $stockOnly ? 'checked' : '' ?> data-filter-control> Còn hàng</label><label><input type="checkbox" name="out_of_stock" value="1" <?= $outOnly ? 'checked' : '' ?> data-filter-control> Hết hàng</label>
                <button class="ref-button ref-filter-apply" type="submit">Áp dụng</button>
                <?php if ($selectedTypes || $stockOnly || $outOnly || $maxPrice !== null): ?><a class="ref-clear-filter" href="catalog.php?category=<?= e(urlencode($categorySlug)) ?>">Xóa bộ lọc</a><?php endif; ?>
            </form>
        </aside>
        <?php endif; ?>
        <div class="ref-catalog-results">
            <div class="ref-catalog-toolbar">
                <?php if (!$chosenCategory): ?><h1><?= e($heading) ?></h1><?php else: ?><p><strong><?= e(count($selectedTypes) === 1 ? $typeDefs[$selectedTypes[0]][0] : $heading) ?></strong> <span>(<?= $total ?> sản phẩm)</span></p><?php endif; ?>
                <form action="catalog.php" method="get" class="ref-sort-form">
                    <?php foreach ($queryParams as $key => $value): if ($key === 'sort') continue; if (is_array($value)): foreach ($value as $entry): ?><input type="hidden" name="<?= e($key) ?>[]" value="<?= e($entry) ?>"><?php endforeach; else: ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endif; endforeach; ?>
                    <label class="visually-hidden" for="sort">Sắp xếp sản phẩm</label><select id="sort" name="sort" data-auto-submit><?php foreach ($sortOptions as $key => $label): ?><option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>>Sắp xếp: <?= e($label) ?></option><?php endforeach; ?></select><button class="ref-sort-submit" type="submit">Xem</button>
                </form>
            </div>
            <?php if ($search !== ''): ?><p class="ref-search-result">Kết quả tìm kiếm cho “<?= e($search) ?>” (<?= $total ?> sản phẩm)</p><?php endif; ?>
            <?php if ($products): ?>
                <div class="ref-product-grid ref-products-3"><?php foreach ($products as $product): ?>
<?php
$discount = discount_percent($product);
$inStock = (int) $product['stock'] > 0;
$showBadge = $showBadge ?? false;
?>
<article class="ref-product-card">
    <?php if ($showBadge && $discount): ?><span class="ref-sale-badge">-<?= $discount ?>%</span><?php endif; ?>
    <?php if (!$inStock): ?><span class="ref-out-badge">Hết hàng</span><?php endif; ?>
    <a class="ref-product-image" href="product-detail.php?id=<?= (int) $product['id'] ?>" aria-label="Xem <?= e($product['name']) ?>"><img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy"></a>
    <h3 class="ref-product-name"><a href="product-detail.php?id=<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a></h3>
    <div class="ref-product-price"><strong><?= money($product['price']) ?></strong><?php if ($discount): ?><span><?= money($product['compare_price']) ?></span><?php endif; ?></div>
    <form class="ref-add-form" action="cart.php" method="post" data-add-to-cart><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><input type="hidden" name="quantity" value="1"><input type="hidden" name="return_to" value="<?= e(current_return_url()) ?>"><button class="ref-add-button" type="submit" aria-label="Thêm <?= e($product['name']) ?> vào giỏ hàng" title="Thêm vào giỏ hàng" <?= $inStock ? '' : 'disabled' ?>><?= icon('cart') ?></button></form>
</article>
<?php endforeach; ?></div>
                <?php if ($totalPages > 1): ?>
                <nav class="ref-pagination" aria-label="Phân trang">
                    <?php $prev = $queryParams; $prev['page'] = max(1, $page - 1); ?><a href="catalog.php?<?= e(http_build_query($prev)) ?>" aria-label="Trang trước" <?= $page === 1 ? 'aria-disabled="true"' : '' ?>>‹</a>
                    <?php $start = $page <= 2 ? 1 : max(1, $page - 1); $end = min($totalPages, max(3, $page + 1)); if ($start > 1): ?><a href="catalog.php?<?= e(http_build_query(array_merge($queryParams, ['page' => 1]))) ?>">1</a><?php if ($start > 2): ?><span>…</span><?php endif; endif; for ($i = $start; $i <= $end; $i++): $paramsForPage = $queryParams; $paramsForPage['page'] = $i; ?><a href="catalog.php?<?= e(http_build_query($paramsForPage)) ?>" class="<?= $i === $page ? 'current' : '' ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; if ($end < $totalPages): ?><span>…</span><?php endif; ?>
                    <?php $next = $queryParams; $next['page'] = min($totalPages, $page + 1); ?><a href="catalog.php?<?= e(http_build_query($next)) ?>" aria-label="Trang tiếp theo" <?= $page === $totalPages ? 'aria-disabled="true"' : '' ?>>›</a>
                </nav><?php endif; ?>
            <?php else: ?><div class="ref-empty"><h2>Chưa tìm thấy sản phẩm</h2><p>Hãy thử từ khóa khác hoặc điều chỉnh bộ lọc của bạn.</p><a class="ref-button" href="catalog.php">Xem tất cả sản phẩm</a></div><?php endif; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
