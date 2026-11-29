<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);
$uid = (int) $user['id'];

$upcoming = $pdo->query(
    "SELECT * FROM events WHERE is_published = 1 AND starts_at >= NOW() ORDER BY starts_at ASC LIMIT 4"
)->fetchAll();

$registered = $pdo->prepare(
    "SELECT e.* FROM events e
     INNER JOIN event_registrations r ON r.event_id = e.id
     WHERE r.user_id = ? AND r.status IN ('registered','attended') AND e.starts_at >= NOW()
     ORDER BY e.starts_at ASC LIMIT 5"
);
$registered->execute([$uid]);
$myEvents = $registered->fetchAll();

$discussions = $pdo->query(
    "SELECT d.*, u.full_name FROM discussions d INNER JOIN users u ON u.id = d.user_id
     ORDER BY d.created_at DESC LIMIT 4"
)->fetchAll();

$resources = $pdo->query(
    "SELECT r.*, c.name AS category_name FROM resources r
     INNER JOIN resource_categories c ON c.id = r.category_id
     WHERE r.is_published = 1 ORDER BY r.created_at DESC LIMIT 4"
)->fetchAll();

$announcements = $pdo->query(
    'SELECT * FROM announcements WHERE is_published = 1 ORDER BY created_at DESC LIMIT 4'
)->fetchAll();

$stats = [
    'events' => $pdo->prepare("SELECT COUNT(*) FROM event_registrations WHERE user_id = ? AND status IN ('registered','attended')"),
    'comments' => $pdo->prepare('SELECT COUNT(*) FROM comments WHERE user_id = ?'),
    'downloads' => $pdo->prepare('SELECT COUNT(*) FROM resource_downloads WHERE user_id = ?'),
    'mentorship' => $pdo->prepare('SELECT COUNT(*) FROM mentorship_requests WHERE mentee_id = ?'),
];
$counts = [];
foreach ($stats as $key => $stmt) {
    $stmt->execute([$uid]);
    $counts[$key] = (int) $stmt->fetchColumn();
}

$totalResources = (int) $pdo->query('SELECT COUNT(*) FROM resources WHERE is_published = 1')->fetchColumn();
$progress = $totalResources > 0 ? (int) round(($counts['downloads'] / $totalResources) * 100) : 0;
$completion = profile_completion($user);

$title = 'Member dashboard';
$active = 'dashboard';
$pageTitle = 'Overview';
$pageSubtitle = 'Your FIH membership at a glance';
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content">
            <div class="card" style="margin-bottom:16px;display:flex;gap:16px;align-items:center">
                <img class="avatar-lg" src="<?php echo e(avatar_url($user['avatar'])); ?>" alt="">
                <div>
                    <h2 style="margin:0">Welcome to Freetown Innovation Hub, <?php echo e($user['full_name']); ?>!</h2>
                    <p class="muted">@<?php echo e($user['username']); ?> · Session active · Profile <?php echo $completion; ?>% complete</p>
                    <div class="progress" style="margin-top:10px;max-width:320px"><span style="width:<?php echo $completion; ?>%"></span></div>
                </div>
            </div>

            <div class="grid grid-4" style="margin-bottom:16px">
                <div class="card stat"><b><?php echo $counts['events']; ?></b><span>Event registrations</span></div>
                <div class="card stat"><b><?php echo $counts['downloads']; ?></b><span>Resources opened</span></div>
                <div class="card stat"><b><?php echo $counts['comments']; ?></b><span>Discussion replies</span></div>
                <div class="card stat"><b><?php echo $counts['mentorship']; ?></b><span>Mentorship requests</span></div>
            </div>

            <div class="grid grid-2">
                <div class="card">
                    <div class="row-between"><h2>Upcoming events</h2><a href="<?php echo e(base_url('events.php')); ?>">View all</a></div>
                    <div class="list">
                        <?php if (!$upcoming): ?><p class="muted">No upcoming events yet.</p><?php endif; ?>
                        <?php foreach ($upcoming as $event): ?>
                            <a href="<?php echo e(base_url('event-view.php?id=' . (int) $event['id'])); ?>">
                                <strong><?php echo e($event['title']); ?></strong>
                                <span class="muted"><?php echo e(format_datetime($event['starts_at'])); ?> · <?php echo e($event['location']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="row-between"><h2>Registered events</h2></div>
                    <div class="list">
                        <?php if (!$myEvents): ?><p class="muted">You have not registered for an upcoming event.</p><?php endif; ?>
                        <?php foreach ($myEvents as $event): ?>
                            <a href="<?php echo e(base_url('event-view.php?id=' . (int) $event['id'])); ?>">
                                <strong><?php echo e($event['title']); ?></strong>
                                <span class="muted"><?php echo e(format_datetime($event['starts_at'])); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="row-between"><h2>Recent discussions</h2><a href="<?php echo e(base_url('discussions.php')); ?>">Open</a></div>
                    <div class="list">
                        <?php foreach ($discussions as $row): ?>
                            <a href="<?php echo e(base_url('discussion-view.php?id=' . (int) $row['id'])); ?>">
                                <strong><?php echo e($row['title']); ?></strong>
                                <span class="muted">Started by <?php echo e($row['full_name']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="row-between"><h2>Recommended resources</h2><a href="<?php echo e(base_url('resources.php')); ?>">Library</a></div>
                    <p class="muted">Learning progress: <?php echo $progress; ?>% of published resources opened.</p>
                    <div class="progress" style="margin:10px 0 16px"><span style="width:<?php echo $progress; ?>%"></span></div>
                    <div class="list">
                        <?php foreach ($resources as $row): ?>
                            <a href="<?php echo e(base_url('resource-view.php?id=' . (int) $row['id'])); ?>">
                                <strong><?php echo e($row['title']); ?></strong>
                                <span class="muted"><?php echo e($row['category_name']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-2" style="margin-top:16px">
                <div class="card">
                    <div class="row-between"><h2>Announcements</h2><a href="<?php echo e(base_url('announcements.php')); ?>">All</a></div>
                    <div class="list">
                        <?php foreach ($announcements as $row): ?>
                            <div class="item">
                                <strong><?php echo e($row['title']); ?></strong>
                                <span class="muted"><?php echo e(excerpt($row['body'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card">
                    <h2>Quick actions</h2>
                    <div class="btn-row">
                        <a class="btn" href="<?php echo e(base_url('profile.php')); ?>">Edit profile</a>
                        <a class="btn-secondary" href="<?php echo e(base_url('events.php')); ?>">Browse events</a>
                        <a class="btn-secondary" href="<?php echo e(base_url('discussions.php')); ?>">Start a discussion</a>
                        <a class="btn-secondary" href="<?php echo e(base_url('mentorship.php')); ?>">Request mentorship</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
