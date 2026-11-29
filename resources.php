<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

$categoryId = (int) ($_GET['category'] ?? 0);
$categories = $pdo->query('SELECT * FROM resource_categories ORDER BY name')->fetchAll();

if ($categoryId > 0) {
    $stmt = $pdo->prepare(
        'SELECT r.*, c.name AS category_name FROM resources r
         INNER JOIN resource_categories c ON c.id = r.category_id
         WHERE r.is_published = 1 AND r.category_id = ? ORDER BY r.title'
    );
    $stmt->execute([$categoryId]);
} else {
    $stmt = $pdo->query(
        'SELECT r.*, c.name AS category_name FROM resources r
         INNER JOIN resource_categories c ON c.id = r.category_id
         WHERE r.is_published = 1 ORDER BY r.title'
    );
}
$resources = $stmt->fetchAll();

$title = 'Resources';
$active = 'resources';
$pageTitle = 'Learning resources';
$pageSubtitle = 'Guides and downloads for FIH members';
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content">
            <div class="btn-row" style="margin-bottom:16px">
                <a class="btn-secondary" href="<?php echo e(base_url('resources.php')); ?>">All</a>
                <?php foreach ($categories as $cat): ?>
                    <a class="btn-secondary" href="<?php echo e(base_url('resources.php?category=' . (int) $cat['id'])); ?>"><?php echo e($cat['name']); ?></a>
                <?php endforeach; ?>
            </div>
            <div class="grid grid-3">
                <?php foreach ($resources as $row): ?>
                    <article class="card">
                        <span class="badge"><?php echo e($row['category_name']); ?></span>
                        <h3><?php echo e($row['title']); ?></h3>
                        <p class="muted"><?php echo e(excerpt($row['description'], 160)); ?></p>
                        <a class="btn" href="<?php echo e(base_url('resource-view.php?id=' . (int) $row['id'])); ?>">Open</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
