<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

$rows = $pdo->query(
    'SELECT a.*, u.full_name FROM announcements a INNER JOIN users u ON u.id = a.created_by
     WHERE a.is_published = 1 ORDER BY a.created_at DESC'
)->fetchAll();

$title = 'Announcements';
$active = 'announcements';
$pageTitle = 'Announcements';
$pageSubtitle = 'Official updates from FIH administrators';
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content grid">
            <?php foreach ($rows as $row): ?>
                <article class="card">
                    <h2><?php echo e($row['title']); ?></h2>
                    <p class="muted"><?php echo e(format_datetime($row['created_at'])); ?> · <?php echo e($row['full_name']); ?></p>
                    <p><?php echo nl2br(e($row['body'])); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
