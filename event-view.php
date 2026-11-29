<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM events WHERE id = ? AND is_published = 1');
$stmt->execute([$id]);
$event = $stmt->fetch();
if (!$event) {
    flash_set('error', 'That event is not available.');
    redirect('events.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $taken = event_seats_taken($pdo, $id);
    $status = user_event_status($pdo, $id, (int) $user['id']);

    if ($action === 'register') {
        if ($status === 'registered' || $status === 'attended') {
            flash_set('error', 'You are already registered.');
        } elseif ($taken >= (int) $event['capacity']) {
            flash_set('error', 'This event is full.');
        } else {
            $pdo->prepare(
                "INSERT INTO event_registrations (event_id, user_id, status) VALUES (?, ?, 'registered')
                 ON DUPLICATE KEY UPDATE status = 'registered', registered_at = CURRENT_TIMESTAMP"
            )->execute([$id, $user['id']]);
            log_activity($pdo, (int) $user['id'], 'event_register', 'event', $id, $event['title']);
            flash_set('success', 'You are registered for this event.');
        }
    } elseif ($action === 'cancel' && $status === 'registered') {
        $pdo->prepare("UPDATE event_registrations SET status = 'cancelled' WHERE event_id = ? AND user_id = ?")
            ->execute([$id, $user['id']]);
        log_activity($pdo, (int) $user['id'], 'event_cancel', 'event', $id, $event['title']);
        flash_set('success', 'Your registration was cancelled.');
    }
    redirect('event-view.php?id=' . $id);
}

$taken = event_seats_taken($pdo, $id);
$status = user_event_status($pdo, $id, (int) $user['id']);
$title = $event['title'];
$active = 'events';
$pageTitle = $event['title'];
$pageSubtitle = $event['location'];
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content grid grid-2">
            <article class="card">
                <p class="muted"><?php echo e(format_datetime($event['starts_at'])); ?> – <?php echo e(format_datetime($event['ends_at'])); ?></p>
                <p><?php echo nl2br(e($event['description'])); ?></p>
            </article>
            <aside class="card">
                <p><strong><?php echo $taken; ?></strong> of <?php echo (int) $event['capacity']; ?> places filled</p>
                <?php if ($status === 'registered' || $status === 'attended'): ?>
                    <p><span class="badge ok"><?php echo e(ucfirst($status)); ?></span></p>
                    <?php if ($status === 'registered'): ?>
                        <form method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="cancel">
                            <button class="btn-danger" data-confirm="Cancel this registration?">Cancel registration</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="register">
                        <button type="submit">Register for this event</button>
                    </form>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
