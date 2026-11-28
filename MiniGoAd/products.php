<?php
require_once __DIR__ . '/index.php';

$action = admin_string($_GET, 'action');
switch ($action) {
    case 'add':
$base = 'products.php';
$error = '';
$categories = admin_rows('SELECT id, name FROM categories ORDER BY name, id');
$entry = ['name' => '', 'description' => '', 'category_id' => '', 'price' => '', 'stock' => '0', 'image' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $uploaded = null;
    foreach (['name', 'description', 'category_id', 'price', 'stock'] as $field) $entry[$field] = admin_string($_POST, $field);
    try {
        [$categoryId, $price, $stock] = catalog_product_values($entry, $categories);
        $pdo->beginTransaction();
        $uploaded = catalog_upload();
        $image = $uploaded ?? ($entry['image'] ?: 'images/logo.png');
        $statement = $pdo->prepare('INSERT INTO products (name,image,description,category_id,price,stock) VALUES (?,?,?,?,?,?)');
        $statement->execute([$entry['name'], $image, $entry['description'], $categoryId, $price, $stock]);
        $pdo->commit();
        admin_finish($base, 'Đã thêm sản phẩm.');
    } catch (DomainException | PDOException $exception) {
        $error = catalog_problem($exception, true);
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error !== '' && $uploaded !== null) unlink(MINIGO_STORE_ROOT . '/' . $uploaded);
    }
}
admin_header('Thêm sản phẩm mới', 'products', '', $base);
?>
<?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <section class="panel product-add-panel" aria-labelledby="product-info-heading">
        <h2 id="product-info-heading">Thông tin sản phẩm</h2>
        <form action="products.php?action=add" method="post" enctype="multipart/form-data" class="product-add-form">
            <?= csrf_field() ?>
            <?php if (!$categories): ?>
                <p class="notice error">Cần có ít nhất một danh mục trước khi lưu. <a href="categories.php?action=add">Thêm loại sản phẩm</a></p>
            <?php endif; ?>
            <div class="product-add-columns">
                <div class="product-add-fields">
                    <label>Tên sản phẩm<input name="name" required maxlength="150" value="<?= e($entry['name']) ?>"></label>
                    <label>Mô tả sản phẩm<textarea name="description" rows="5" maxlength="15000"><?= e($entry['description']) ?></textarea></label>
                    <div class="product-add-pair">
                        <label>Giá bán (đ)<input type="number" min="0" max="9999999999.99" step="0.01" required name="price" value="<?= e($entry['price']) ?>"></label>
                        <label>Số lượng<input type="number" min="0" max="2147483647" required name="stock" value="<?= e($entry['stock']) ?>"></label>
                    </div>
                </div>
                <div class="product-add-fields">
                    <label for="product-category"><span id="product-category-label">Danh mục</span><select id="product-category" name="category_id" aria-labelledby="product-category-label" required><option value="">Chọn danh mục</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (int) $category['id'] === (int) $entry['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select></label>
                    <div class="product-add-status">
                        <label for="product-stock-status">Trạng thái</label>
                        <output id="product-stock-status" aria-live="polite"><?= (int) $entry['stock'] > 0 ? 'Đang bán' : 'Hết hàng' ?></output>
                        <small>Trạng thái cập nhật theo số lượng tồn kho.</small>
                    </div>
                    <div>
                        <label>Hình ảnh sản phẩm<input type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="product-image-help"></label>
                        <small id="product-image-help">JPG, PNG hoặc WebP, tối đa 5 MB.</small>
                        <div class="product-image-preview">
                            <span data-image-placeholder>200 × 200</span>
                            <img data-image-preview alt="Xem trước ảnh sản phẩm" hidden>
                        </div>
                    </div>
                </div>
            </div>
            <button class="button primary product-save" type="submit" <?= !$categories ? 'disabled' : '' ?>>Lưu sản phẩm</button>
        </form>
    </section>
    <script src="product-add.js" defer></script>
<?php admin_footer();
        break;
    case 'edit':
$base = 'products.php';
$error = '';
$categories = admin_rows('SELECT id, name FROM categories ORDER BY name, id');
$id = admin_id($_GET);
$entry = $id ? (admin_rows('SELECT * FROM products WHERE id=?', [$id])[0] ?? null) : null;
if (!$entry) admin_not_found('Sửa sản phẩm', 'products', $base);
$originalStock = (string) $entry['stock'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $uploaded = null;
    $originalStock = admin_string($_POST, 'original_stock');
    foreach (['name', 'description', 'category_id', 'price', 'stock'] as $field) $entry[$field] = admin_string($_POST, $field);
    try {
        [$categoryId, $price, $stock] = catalog_product_values($entry, $categories);
        $pdo->beginTransaction();
        $locked = admin_rows('SELECT * FROM products WHERE id=? FOR UPDATE', [$id])[0] ?? null;
        if (!$locked) throw new DomainException('Bản ghi đã bị xóa. Vui lòng quay lại danh sách.');
        if ((string) $locked['stock'] !== $originalStock) {
            $entry['stock'] = $locked['stock'];
            $originalStock = (string) $locked['stock'];
            throw new DomainException('Tồn kho vừa thay đổi. Hãy kiểm tra lại số tồn hiện tại trước khi lưu.');
        }
        $entry['image'] = $locked['image'];
        $uploaded = catalog_upload();
        $image = $uploaded ?? ($entry['image'] ?: 'images/logo.png');
        $statement = $pdo->prepare('UPDATE products SET name=?, image=?, description=?, category_id=?, price=?, stock=? WHERE id=?');
        $statement->execute([$entry['name'], $image, $entry['description'], $categoryId, $price, $stock, $id]);
        $pdo->commit();
        admin_finish($base, 'Đã lưu thay đổi.');
    } catch (DomainException | PDOException $exception) {
        $error = catalog_problem($exception, true);
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error !== '' && $uploaded !== null) unlink(MINIGO_STORE_ROOT . '/' . $uploaded);
    }
}
admin_header('Sửa sản phẩm', 'products', '', null);
?>
<?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <section class="panel">
        <?php if (!$categories): ?>
            <p class="notice error">Cần có ít nhất một loại sản phẩm trước khi lưu.</p>
            <a href="categories.php?action=add">Thêm loại sản phẩm</a>
        <?php endif; ?>
        <form action="products.php?action=edit&id=<?= $id ?>" method="post" enctype="multipart/form-data" class="fields">
            <?= csrf_field() ?>
                <input type="hidden" name="original_stock" value="<?= e($originalStock) ?>">

            <label>Tên<input name="name" required maxlength="150" value="<?= e($entry['name']) ?>"></label>
                <label>Loại sản phẩm<select name="category_id" required><option value="">Chọn loại</option>
                    <?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $category['id'] === (int) $entry['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?>
                </select></label>
                <label>Giá bán (đ)<input type="number" min="0" max="9999999999.99" step="0.01" required name="price" value="<?= e($entry['price']) ?>"></label>
                <label>Tồn kho<input type="number" min="0" max="2147483647" required name="stock" value="<?= e($entry['stock']) ?>"></label>

            <label>Ảnh (JPG, PNG hoặc WebP, tối đa 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                <?php if ($entry['image']): ?><img class="thumb" src="<?= e(product_image($entry['image'])) ?>" alt="Ảnh hiện tại"><?php endif; ?>
            </label>
            <label class="wide">Mô tả<textarea name="description" rows="4" maxlength="15000"><?= e($entry['description']) ?></textarea></label>
            <div class="actions wide"><button class="button primary" type="submit" <?= !$categories ? 'disabled' : '' ?>>Lưu</button><a class="button" href="<?= e($base) ?>">Về danh sách</a></div>
        </form>
    </section>
<?php admin_footer();
        break;
    case 'view':
$id = admin_id($_GET);
$entry = $id ? (admin_rows('SELECT * FROM products WHERE id=?', [$id])[0] ?? null) : null;
if (!$entry) admin_not_found('Chi tiết sản phẩm', 'products', 'products.php');
$categoryName = admin_rows('SELECT name FROM categories WHERE id=?', [$entry['category_id']])[0]['name'] ?? '—';
admin_header('Chi tiết sản phẩm', 'products');
?>
<section class="panel">
    <div class="item-heading"><img class="preview" src="<?= e(product_image($entry['image'])) ?>" alt=""><div><h2><?= e($entry['name']) ?></h2><p>Mã sản phẩm <?= (int)$entry['id'] ?></p></div></div>
    <dl class="details">
        <div><dt>Loại sản phẩm</dt><dd><?= e($categoryName) ?></dd></div>
        <div><dt>Giá bán</dt><dd><?= money($entry['price']) ?></dd></div>
        <div><dt>Tồn kho</dt><dd><?= e($entry['stock']) ?></dd></div>
        <div class="wide"><dt>Mô tả</dt><dd class="pre-line"><?= e($entry['description'] ?: '—') ?></dd></div>
    </dl>
    <div class="actions"><a class="button primary" href="products.php?action=edit&id=<?= $id ?>">Sửa</a><a class="button" href="products.php">Về danh sách</a></div>
</section>
<?php admin_footer();
        break;
    case 'delete':
$id = admin_id($_GET);
$entry = $id ? (admin_rows('SELECT * FROM products WHERE id=?', [$id])[0] ?? null) : null;
if (!$entry) admin_not_found('Chi tiết sản phẩm', 'products', 'products.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $statement = $pdo->prepare('DELETE FROM products WHERE id=?');
        $statement->execute([$id]);
        if (!$statement->rowCount()) admin_not_found('Xóa sản phẩm', 'products', 'products.php');
        admin_finish('products.php', 'Đã xóa sản phẩm.');
    } catch (PDOException $exception) {
        $error = catalog_problem($exception, true);
    }
}
admin_header('Xóa sản phẩm', 'products');
?>
<?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
<section class="panel">
    <div class="item-heading"><img class="preview" src="<?= e(product_image($entry['image'])) ?>" alt=""><div><h2><?= e($entry['name']) ?></h2><p>Mã sản phẩm <?= (int)$entry['id'] ?></p></div></div>
    <p>Bạn có chắc muốn xóa mục này khỏi cửa hàng?</p>
    <form action="products.php?action=delete&id=<?= $id ?>" method="post" class="actions">
        <?= csrf_field() ?><button class="button danger" type="submit">Xác nhận xóa</button><a class="button" href="products.php">Quay lại</a>
    </form>
</section>
<?php admin_footer();
        break;
    case 'search':
    case '':
$entity = 'product';
$isProduct = true;
$title = 'Sản phẩm';
$base = 'products.php';
$searchPage = 'products.php';
$keyword = mb_substr(admin_string($_GET, 'q'), 0, 180);
$listQuery = ['q' => $keyword];
$searchHidden = [];
$listUrl = static fn(array $changes): string => list_url($searchPage, array_replace($listQuery, $changes));

$stockOptions = ['all' => '', 'available' => ' AND p.stock > 0', 'out' => ' AND p.stock = 0'];
$sortOptions = [
    'newest' => 'p.id DESC',
    'oldest' => 'p.id ASC',
    'price-low' => 'p.price ASC, p.id DESC',
    'price-high' => 'p.price DESC, p.id DESC',
    'name' => 'p.name ASC, p.id DESC',
    'stock' => 'p.stock ASC, p.id DESC',
];
$stockFilter = admin_string($_GET, 'stock');
$sort = admin_string($_GET, 'sort');
if (!isset($stockOptions[$stockFilter])) $stockFilter = 'all';
if (!isset($sortOptions[$sort])) $sort = 'newest';
$listQuery += ['stock' => $stockFilter, 'sort' => $sort];
$searchHidden = ['stock' => $stockFilter, 'sort' => $sort];
$listUrl = static fn(array $changes): string => list_url($searchPage, array_replace($listQuery, $changes));
$where = 'WHERE (p.name LIKE ? OR p.id = ?)';
$params = ['%' . $keyword . '%', ctype_digit($keyword) && strlen($keyword) <= 10 ? (int)$keyword : 0];

$where .= $stockOptions[$stockFilter];
$from = "FROM products p JOIN categories c ON c.id=p.category_id $where";
$total = (int) admin_rows("SELECT COUNT(*) AS total $from", $params)[0]['total'];
$pages = max(1, (int) ceil($total / 6));
$page = min($pages, admin_id($_GET, 'page') ?? 1);
$offset = ($page - 1) * 6;
$orderBy = $sortOptions[$sort];
$entries = admin_rows("SELECT p.id, p.name, p.image, p.price, p.stock, c.name AS category_name
    $from ORDER BY $orderBy LIMIT 6 OFFSET $offset", $params);
admin_header($title, 'products');
?>
    <section class="panel catalog-panel">
        <div class="panel-heading catalog-heading">
            <h2><?= $isProduct ? 'Tất cả sản phẩm' : 'Danh sách loại sản phẩm' ?></h2>
            <div class="catalog-heading-tools">
                <form class="search" action="<?= e($base) ?>" method="get" role="search">
                    <?php foreach ($searchHidden as $name => $value): ?>
                        <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
                    <?php endforeach; ?>
                    <div class="search-field">
                        <button type="submit" aria-label="Tìm kiếm">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 5 5"/>
                            </svg>
                        </button>
                        <input type="search" name="q" value="<?= e($keyword) ?>" maxlength="180"
                               placeholder="<?= $isProduct ? 'Tìm kiếm sản phẩm...' : 'Tìm kiếm loại sản phẩm...' ?>"
                               aria-label="<?= $isProduct ? 'Tìm sản phẩm theo tên hoặc mã' : 'Tìm loại sản phẩm theo tên hoặc mã' ?>">
                    </div>
                    <?php if ($keyword !== ''): ?><a href="<?= e($listUrl(['q' => ''])) ?>">Xóa tìm kiếm</a><?php endif; ?>
                </form>
                <a class="button primary" href="<?= e($base . '?action=add') ?>"><?= admin_icon('plus', 16) ?> Thêm <?= e(mb_strtolower($title)) ?></a>
            </div>
        </div>
        <div class="table-scroll"><table class="catalog-table">
            <thead><tr>
                <th>Hình ảnh</th><th><?= $isProduct ? 'Tên sản phẩm' : 'Tên loại sản phẩm' ?></th>
                <?php if ($isProduct): ?><th>Danh mục</th><th class="amount">Giá bán</th><th>Số lượng</th><th>Trạng thái</th>
                <?php else: ?><th>Số sản phẩm</th><?php endif; ?>
                <th class="amount">Thao tác</th>
            </tr></thead>
            <tbody>
            <?php foreach ($entries as $row):
                $rowId = (int) $row['id'];
            ?>
                <tr>
                    <td><img class="thumb" src="<?= e(product_image($row['image'])) ?>" alt="" loading="lazy"></td>
                    <td><a class="table-name" href="<?= e($base . '?action=view&id=' . $rowId) ?>"><?= e($row['name']) ?></a>
                    </td>
                    <?php if ($isProduct): ?>
                        <td class="secondary"><?= e($row['category_name']) ?></td>
                        <td class="amount nowrap"><strong><?= money($row['price']) ?></strong></td>
                        <td class="secondary"><?= e($row['stock']) ?></td>
                        <td><?= (int) $row['stock'] > 0 ? '<span class="badge completed">Đang bán</span>' : '<span class="badge cancelled">Hết hàng</span>' ?></td>
                    <?php else: ?>
                        <td><?= e($row['product_count']) ?></td>
                    <?php endif; ?>
                    <td><div class="row-links icon-links">
                        <a class="icon-button" href="<?= e($base . '?action=edit&id=' . $rowId) ?>" title="Sửa" aria-label="Sửa <?= e($row['name']) ?>"><?= admin_icon('edit', 15) ?></a>
                        <a class="icon-button red" href="<?= e($base . '?action=delete&id=' . $rowId) ?>" title="Xóa" aria-label="Xóa <?= e($row['name']) ?>"><?= admin_icon('trash', 15) ?></a>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$entries): ?><tr><td class="empty" colspan="<?= $isProduct ? 7 : 4 ?>">Không tìm thấy mục phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <?php if ($isProduct && $pages > 1) list_pagination($searchPage, $listQuery, $page, $pages); ?>
    </section>
<?php admin_footer(); 
        break;
    default:
        http_response_code(404);
        exit('Không tìm thấy chức năng.');
}
