<?php
require __DIR__ . '/includes/header.php';
$allCategories = categories(db());
$order = ['nhu-yeu-pham' => 1, 'my-pham' => 2, 'thiet-bi-dien-tu' => 3, 'quan-ao' => 4, 'giay-dep' => 5, 'do-choi' => 6];
usort($allCategories, static fn($a, $b) => ($order[$a['slug']] ?? 99) <=> ($order[$b['slug']] ?? 99));
$labels = ['my-pham' => 'Làm đẹp', 'quan-ao' => 'Quần & Áo', 'giay-dep' => 'Giày & Dép'];
$pageTitle = 'Danh mục sản phẩm - MiniGo';
$activeNav = 'categories';
render_header();
?>
<main class="ref-container ref-categories-page">
    <h1>Danh mục sản phẩm</h1>
    <div class="ref-category-grid">
        <?php foreach ($allCategories as $category): $picture = $category['image']; ?>
        <a class="ref-category-card" href="catalog.php?category=<?= e(urlencode($category['slug'])) ?>">
            <img src="<?= e(asset_url($picture)) ?>" alt="<?= e($category['name']) ?>">
            <strong><?= e($labels[$category['slug']] ?? $category['name']) ?><span aria-hidden="true">›</span></strong>
        </a>
        <?php endforeach; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
