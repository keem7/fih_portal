<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $topic = trim($_POST['topic'] ?? '');
    $goals = trim($_POST['goals'] ?? '');
    if ($topic === '' || $goals === '') {
        flash_set('error', 'Please describe a topic and your learning goals.');
    } else {
        $pdo->prepare('INSERT INTO mentorship_requests (mentee_id, topic, goals) VALUES (?, ?, ?)')
            ->execute([$user['id'], $topic, $goals]);
        $id = (int) $pdo->lastInsertId();
        log_activity($pdo, (int) $user['id'], 'mentorship_request', 'mentorship', $id, $topic);
        flash_set('success', 'Your mentorship request was submitted.');
    }
    redirect('mentorship.php');
}

$mine = $pdo->prepare(
    'SELECT m.*, mentor.full_name AS mentor_name
     FROM mentorship_requests m
     LEFT JOIN users mentor ON mentor.id = m.mentor_id
     WHERE m.mentee_id = ? ORDER BY m.created_at DESC'
);
$mine->execute([$user['id']]);
$requests = $mine->fetchAll();

$title = 'Mentorship';
$active = 'mentorship';
$pageTitle = 'Mentorship';
$pageSubtitle = 'Request support from experienced members';
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content grid grid-2">
            <div class="card">
                <h2>New request</h2>
                <form method="post">
                    <?php echo csrf_field(); ?>
                    <div class="form-group"><label for="topic">Topic</label>
                        <input id="topic" name="topic" required placeholder="e.g. Secure PHP applications"></div>
                    <div class="form-group"><label for="goals">Goals</label>
                        <textarea id="goals" name="goals" required></textarea></div>
                    <button type="submit">Submit request</button>
                </form>
            </div>
            <div class="card">
                <h2>Your requests</h2>
                <div class="list">
                    <?php if (!$requests): ?><p class="muted">No requests yet.</p><?php endif; ?>
                    <?php foreach ($requests as $row): ?>
                        <div class="item">
                            <strong><?php echo e($row['topic']); ?></strong>
                            <span class="badge"><?php echo e($row['status']); ?></span>
                            <p class="muted"><?php echo e($row['goals']); ?></p>
                            <?php if ($row['mentor_name']): ?>
                                <p>Mentor: <?php echo e($row['mentor_name']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
