<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT d.*, u.full_name FROM discussions d INNER JOIN users u ON u.id = d.user_id WHERE d.id = ?'
);
$stmt->execute([$id]);
$discussion = $stmt->fetch();
if (!$discussion) {
    flash_set('error', 'Discussion not found.');
    redirect('discussions.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if ((int) $discussion['is_locked'] === 1) {
        flash_set('error', 'This discussion is locked.');
        redirect('discussion-view.php?id=' . $id);
    }
    $body = trim($_POST['body'] ?? '');
    $parentId = (int) ($_POST['parent_id'] ?? 0);
    if ($body === '') {
        flash_set('error', 'Write a comment before posting.');
    } else {
        if ($parentId > 0) {
            $parent = $pdo->prepare('SELECT id FROM comments WHERE id = ? AND discussion_id = ?');
            $parent->execute([$parentId, $id]);
            if (!$parent->fetch()) {
                $parentId = 0;
            }
        }
        $pdo->prepare('INSERT INTO comments (discussion_id, user_id, parent_id, body) VALUES (?, ?, ?, ?)')
            ->execute([$id, $user['id'], $parentId ?: null, $body]);
        log_activity($pdo, (int) $user['id'], 'comment', 'discussion', $id, excerpt($body, 80));
        flash_set('success', 'Comment posted.');
    }
    redirect('discussion-view.php?id=' . $id);
}

$comments = $pdo->prepare(
    'SELECT c.*, u.full_name, u.avatar FROM comments c INNER JOIN users u ON u.id = c.user_id
     WHERE c.discussion_id = ? ORDER BY c.created_at ASC'
);
$comments->execute([$id]);
$all = $comments->fetchAll();
$byParent = [];
foreach ($all as $comment) {
    $key = $comment['parent_id'] === null ? 0 : (int) $comment['parent_id'];
    $byParent[$key][] = $comment;
}

$title = $discussion['title'];
$active = 'discussions';
$pageTitle = $discussion['title'];
$pageSubtitle = 'Started by ' . $discussion['full_name'];
require __DIR__ . '/includes/header.php';

function render_comments(array $byParent, int $parentId): void
{
    foreach ($byParent[$parentId] ?? [] as $comment) {
        echo '<div class="comment' . ($parentId ? ' reply' : '') . '">';
        echo '<strong>' . e($comment['full_name']) . '</strong>';
        echo '<p>' . nl2br(e($comment['body'])) . '</p>';
        echo '<form method="post"><input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
        echo '<input type="hidden" name="parent_id" value="' . (int) $comment['id'] . '">';
        echo '<div class="form-group"><textarea name="body" placeholder="Reply" required></textarea></div>';
        echo '<button class="btn-secondary" type="submit">Reply</button></form>';
        render_comments($byParent, (int) $comment['id']);
        echo '</div>';
    }
}
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content grid grid-2">
            <article class="card">
                <p><?php echo nl2br(e($discussion['body'])); ?></p>
                <?php render_comments($byParent, 0); ?>
            </article>
            <aside class="card">
                <h3>Add a comment</h3>
                <?php if ((int) $discussion['is_locked']): ?>
                    <p class="muted">This thread is locked.</p>
                <?php else: ?>
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <div class="form-group"><textarea name="body" required></textarea></div>
                        <button type="submit">Post comment</button>
                    </form>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
