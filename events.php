<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

$events = $pdo->query(
    'SELECT * FROM events WHERE is_published = 1 ORDER BY starts_at ASC'
)->fetchAll();

$title = 'Events';
$active = 'events';
$pageTitle = 'Events and workshops';
$pageSubtitle = 'Register for published FIH sessions';
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content grid grid-2">
            <?php foreach ($events as $event):
                $taken = event_seats_taken($pdo, (int) $event['id']);
                $status = user_event_status($pdo, (int) $event['id'], (int) $user['id']);
                ?>
                <article class="card">
                    <span class="badge"><?php echo e($status ? ucfirst($status) : 'Open'); ?></span>
                    <h2><?php echo e($event['title']); ?></h2>
                    <p class="muted"><?php echo e(format_datetime($event['starts_at'])); ?> · <?php echo e($event['location']); ?></p>
                    <p><?php echo e($event['summary']); ?></p>
                    <p class="muted"><?php echo $taken; ?> / <?php echo (int) $event['capacity']; ?> places filled</p>
                    <a class="btn-secondary" href="<?php echo e(base_url('event-view.php?id=' . (int) $event['id'])); ?>">View details</a>
                </article>
            <?php endforeach; ?>
            <?php if (!$events): ?><p class="muted">No published events yet.</p><?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
