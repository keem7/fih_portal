<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT r.*, c.name AS category_name FROM resources r
     INNER JOIN resource_categories c ON c.id = r.category_id
     WHERE r.id = ? AND r.is_published = 1'
);
$stmt->execute([$id]);
$resource = $stmt->fetch();
if (!$resource) {
    flash_set('error', 'That resource is not available.');
    redirect('resources.php');
}

if (isset($_GET['download'])) {
    $pdo->prepare(
        'INSERT IGNORE INTO resource_downloads (resource_id, user_id) VALUES (?, ?)'
    )->execute([$id, $user['id']]);
    log_activity($pdo, (int) $user['id'], 'resource_download', 'resource', $id, $resource['title']);
    $absolute = BASE_PATH . '/' . $resource['file_path'];
    if (!is_file($absolute)) {
        flash_set('error', 'The file is missing.');
        redirect('resource-view.php?id=' . $id);
    }
    header('Content-Type: ' . $resource['mime_type']);
    header('Content-Disposition: attachment; filename="' . basename($resource['original_name']) . '"');
    header('Content-Length: ' . (string) filesize($absolute));
    readfile($absolute);
    exit;
}

$title = $resource['title'];
$active = 'resources';
$pageTitle = $resource['title'];
$pageSubtitle = $resource['category_name'];
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content">
            <article class="card">
                <p><?php echo nl2br(e($resource['description'])); ?></p>
                <a class="btn" href="<?php echo e(base_url('resource-view.php?id=' . $id . '&download=1')); ?>"><?php echo icon('download'); ?> Download</a>
            </article>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
