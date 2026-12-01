<?php
require_once __DIR__ . '/index.php';

$action = admin_string($_GET, 'action');
switch ($action) {
    case 'add':
$base = 'categories.php';
$error = '';
$entry = ['name' => '', 'image' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $uploaded = null;
    $entry['name'] = admin_string($_POST, 'name');
    try {
        catalog_validate_name($entry['name'], 100);
        $pdo->beginTransaction();
        $uploaded = catalog_upload();
        $image = $uploaded ?? ($entry['image'] ?: 'images/logo.png');
        $statement = $pdo->prepare('INSERT INTO categories (name,image) VALUES (?,?)');
        $statement->execute([$entry['name'], $image]);
        $pdo->commit();
        admin_finish($base, 'Đã thêm loại sản phẩm.');
    } catch (DomainException | PDOException $exception) {
        $error = catalog_problem($exception, false);
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error !== '' && $uploaded !== null) unlink(MINIGO_STORE_ROOT . '/' . $uploaded);
    }
}
admin_header('Thêm loại sản phẩm', 'categories', '', $base);
?>
<?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <section class="panel">

        <form action="categories.php?action=add" method="post" enctype="multipart/form-data" class="fields">
            <?= csrf_field() ?>

            <label>Tên<input name="name" required maxlength="100" value="<?= e($entry['name']) ?>"></label>

            <label>Ảnh (JPG, PNG hoặc WebP, tối đa 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                <?php if ($entry['image']): ?><img class="thumb" src="<?= e(product_image($entry['image'])) ?>" alt="Ảnh hiện tại"><?php endif; ?>
            </label>
            <div class="actions wide"><button class="button primary" type="submit">Lưu</button></div>
        </form>
    </section>
<?php admin_footer();
        break;
    case 'edit':
$base = 'categories.php';
$error = '';
$id = admin_id($_GET);
$entry = $id ? (admin_rows('SELECT * FROM categories WHERE id=?', [$id])[0] ?? null) : null;
if (!$entry) admin_not_found('Sửa loại sản phẩm', 'categories', $base);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $uploaded = null;
    $entry['name'] = admin_string($_POST, 'name');
    try {
        catalog_validate_name($entry['name'], 100);
        $pdo->beginTransaction();
        $locked = admin_rows('SELECT * FROM categories WHERE id=? FOR UPDATE', [$id])[0] ?? null;
        if (!$locked) throw new DomainException('Bản ghi đã bị xóa. Vui lòng quay lại danh sách.');
        $entry['image'] = $locked['image'];
        $uploaded = catalog_upload();
        $image = $uploaded ?? ($entry['image'] ?: 'images/logo.png');
        $statement = $pdo->prepare('UPDATE categories SET name=?, image=? WHERE id=?');
        $statement->execute([$entry['name'], $image, $id]);
        $pdo->commit();
        admin_finish($base, 'Đã lưu thay đổi.');
    } catch (DomainException | PDOException $exception) {
        $error = catalog_problem($exception, false);
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error !== '' && $uploaded !== null) unlink(MINIGO_STORE_ROOT . '/' . $uploaded);
    }
}
admin_header('Sửa loại sản phẩm', 'categories', '', null);
?>
<?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <section class="panel">

        <form action="categories.php?action=edit&id=<?= $id ?>" method="post" enctype="multipart/form-data" class="fields">
            <?= csrf_field() ?>

            <label>Tên<input name="name" required maxlength="100" value="<?= e($entry['name']) ?>"></label>

            <label>Ảnh (JPG, PNG hoặc WebP, tối đa 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                <?php if ($entry['image']): ?><img class="thumb" src="<?= e(product_image($entry['image'])) ?>" alt="Ảnh hiện tại"><?php endif; ?>
            </label>
            <div class="actions wide"><button class="button primary" type="submit">Lưu</button><a class="button" href="<?= e($base) ?>">Về danh sách</a></div>
        </form>
    </section>
<?php admin_footer();
        break;
    case 'view':
$id = admin_id($_GET);
$entry = $id ? (admin_rows('SELECT * FROM categories WHERE id=?', [$id])[0] ?? null) : null;
if (!$entry) admin_not_found('Chi tiết loại sản phẩm', 'categories', 'categories.php');
admin_header('Chi tiết loại sản phẩm', 'categories');
?>
<section class="panel">
    <div class="item-heading"><img class="preview" src="<?= e(product_image($entry['image'])) ?>" alt=""><div><h2><?= e($entry['name']) ?></h2><p>Mã loại <?= (int)$entry['id'] ?></p></div></div>
    <div class="actions"><a class="button primary" href="categories.php?action=edit&id=<?= $id ?>">Sửa</a><a class="button" href="categories.php">Về danh sách</a></div>
</section>
<?php admin_footer();
        break;
    case 'delete':
$id = admin_id($_GET);
$entry = $id ? (admin_rows('SELECT * FROM categories WHERE id=?', [$id])[0] ?? null) : null;
if (!$entry) admin_not_found('Chi tiết loại sản phẩm', 'categories', 'categories.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $statement = $pdo->prepare('DELETE FROM categories WHERE id=?');
        $statement->execute([$id]);
        if (!$statement->rowCount()) admin_not_found('Xóa loại sản phẩm', 'categories', 'categories.php');
        admin_finish('categories.php', 'Đã xóa loại sản phẩm.');
    } catch (PDOException $exception) {
        $error = catalog_problem($exception, false);
    }
}
admin_header('Xóa loại sản phẩm', 'categories');
?>
<?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
<section class="panel">
    <div class="item-heading"><img class="preview" src="<?= e(product_image($entry['image'])) ?>" alt=""><div><h2><?= e($entry['name']) ?></h2><p>Mã loại <?= (int)$entry['id'] ?></p></div></div>
    <p>Bạn có chắc muốn xóa mục này khỏi cửa hàng?</p>
    <form action="categories.php?action=delete&id=<?= $id ?>" method="post" class="actions">
        <?= csrf_field() ?><button class="button danger" type="submit">Xác nhận xóa</button><a class="button" href="categories.php">Quay lại</a>
    </form>
</section>
<?php admin_footer();
        break;
    case 'search':
    case '':
$entity = 'category';
$isProduct = false;
$title = 'Loại sản phẩm';
$base = 'categories.php';
$searchPage = 'categories.php';
$keyword = mb_substr(admin_string($_GET, 'q'), 0, 180);
$listQuery = ['q' => $keyword];
$searchHidden = [];
$listUrl = static fn(array $changes): string => list_url($searchPage, array_replace($listQuery, $changes));
$like = '%' . $keyword . '%';
$entries = admin_rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS product_count
    FROM categories c WHERE c.name LIKE ? OR c.id = ? ORDER BY c.id', [$like, ctype_digit($keyword) && strlen($keyword) <= 10 ? (int)$keyword : 0]);
admin_header($title, 'categories');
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
                        <?php if (!$isProduct): ?><small class="table-slug">Mã loại <?= (int)$row['id'] ?></small><?php endif; ?>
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
