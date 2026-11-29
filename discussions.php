<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $titleText = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    if ($titleText === '' || $body === '') {
        flash_set('error', 'A title and message are required.');
    } else {
        $pdo->prepare('INSERT INTO discussions (user_id, title, body) VALUES (?, ?, ?)')
            ->execute([$user['id'], $titleText, $body]);
        $id = (int) $pdo->lastInsertId();
        log_activity($pdo, (int) $user['id'], 'discussion_create', 'discussion', $id, $titleText);
        flash_set('success', 'Discussion published.');
        redirect('discussion-view.php?id=' . $id);
    }
}

$rows = $pdo->query(
    "SELECT d.*, u.full_name,
            (SELECT COUNT(*) FROM comments c WHERE c.discussion_id = d.id) AS comment_count
     FROM discussions d INNER JOIN users u ON u.id = d.user_id
     ORDER BY d.created_at DESC"
)->fetchAll();

$title = 'Discussions';
$active = 'discussions';
$pageTitle = 'Community discussions';
$pageSubtitle = 'Ask questions and share what you are working on';
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content grid grid-2">
            <div class="card">
                <h2>Latest threads</h2>
                <div class="list">
                    <?php foreach ($rows as $row): ?>
                        <a href="<?php echo e(base_url('discussion-view.php?id=' . (int) $row['id'])); ?>">
                            <strong><?php echo e($row['title']); ?></strong>
                            <span class="muted"><?php echo e($row['full_name']); ?> · <?php echo (int) $row['comment_count']; ?> comments
                                <?php if ((int) $row['is_locked']): ?> · locked<?php endif; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="card">
                <h2>Start a discussion</h2>
                <form method="post">
                    <?php echo csrf_field(); ?>
                    <div class="form-group"><label for="title">Title</label>
                        <input id="title" name="title" required></div>
                    <div class="form-group"><label for="body">Message</label>
                        <textarea id="body" name="body" required></textarea></div>
                    <button type="submit">Publish</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
