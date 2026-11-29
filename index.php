<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = current_user($pdo);
$title = APP_NAME;
$bodyClass = 'auth-body';
require __DIR__ . '/includes/header.php';
?>
<header class="public-header">
    <a class="auth-logo" href="<?php echo e(base_url()); ?>">
        <img src="<?php echo e(base_url('assets/img/logo.svg')); ?>" alt="FIH">
        <strong><?php echo e(APP_NAME); ?></strong>
    </a>
    <div class="btn-row">
        <?php if ($user): ?>
            <a class="btn" href="<?php echo e(base_url('dashboard.php')); ?>">Open dashboard</a>
        <?php else: ?>
            <a class="btn-secondary" href="<?php echo e(base_url('login.php')); ?>">Log in</a>
            <a class="btn" href="<?php echo e(base_url('signup.php')); ?>">Become a member</a>
        <?php endif; ?>
    </div>
</header>

<section class="public-hero">
    <div>
        <p class="badge">Community · Freetown</p>
        <h1>A professional home for members of Freetown Innovation Hub.</h1>
        <p class="muted">FIH is a community organisation in Freetown supporting membership, workshops, educational resources, networking, mentorship and community engagement. This portal is the member workspace for those programmes.</p>
        <div class="btn-row" style="margin-top:20px">
            <a class="btn" href="<?php echo e(base_url('signup.php')); ?>">Create a member account</a>
            <a class="btn-secondary" href="<?php echo e(base_url('login.php')); ?>">Member login</a>
        </div>
    </div>
    <div class="card">
        <h3>Inside the member hub</h3>
        <div class="list">
            <div class="item"><strong>Events and workshops</strong><span class="muted">Register for sessions and track attendance.</span></div>
            <div class="item"><strong>Learning library</strong><span class="muted">Download guides prepared for members.</span></div>
            <div class="item"><strong>Discussions</strong><span class="muted">Ask questions and reply to the community.</span></div>
            <div class="item"><strong>Mentorship</strong><span class="muted">Request a pairing with a more experienced member.</span></div>
        </div>
    </div>
</section>

<section class="feature-grid">
    <?php
    $features = [
        ['Membership', 'Profiles, roles and a personal dashboard for every member.'],
        ['Professional development', 'Workshops, resources and progress tracking in one place.'],
        ['Community engagement', 'Announcements, discussions and mentorship requests.'],
    ];
    foreach ($features as [$h, $p]): ?>
        <article class="card">
            <h3><?php echo e($h); ?></h3>
            <p class="muted"><?php echo e($p); ?></p>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
