<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $occupation = trim($_POST['occupation'] ?? '');
    $organisation = trim($_POST['organisation'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $interests = trim($_POST['interests'] ?? '');
    $avatarPath = $user['avatar'];

    if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'A valid name and email are required.');
        redirect('profile.php');
    }

    $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $dup->execute([$email, $user['id']]);
    if ($dup->fetch()) {
        flash_set('error', 'That email is already used by another account.');
        redirect('profile.php');
    }

    if (!empty($_FILES['avatar']['name'])) {
        $stored = store_upload($_FILES['avatar'], 'uploads/avatars', allowed_avatar_mime(), 2_000_000);
        if (!$stored['ok']) {
            flash_set('error', $stored['error']);
            redirect('profile.php');
        }
        $avatarPath = $stored['path'];
    }

    $stmt = $pdo->prepare(
        'UPDATE users SET full_name = ?, email = ?, phone = ?, occupation = ?, organisation = ?, location = ?, bio = ?, interests = ?, avatar = ? WHERE id = ?'
    );
    $stmt->execute([$full_name, $email, $phone, $occupation, $organisation, $location, $bio, $interests, $avatarPath, $user['id']]);
    $_SESSION['full_name'] = $full_name;
    log_activity($pdo, (int) $user['id'], 'profile_update', 'user', (int) $user['id'], 'Profile updated');
    flash_set('success', 'Profile saved.');
    redirect('profile.php');
}

$user = fetch_user($pdo, (int) $user['id']) ?? $user;
$title = 'Profile';
$active = 'profile';
$pageTitle = 'Your profile';
$pageSubtitle = 'Keep your membership record complete';
require __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/includes/member-nav.php'; ?>
    <div class="main">
        <?php require __DIR__ . '/includes/app-topbar.php'; ?>
        <?php require __DIR__ . '/includes/flash.php'; ?>
        <div class="content grid grid-2">
            <div class="card">
                <h2>Membership details</h2>
                <form method="post" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <div class="form-group"><label for="full_name">Full name</label>
                        <input id="full_name" name="full_name" required value="<?php echo e($user['full_name']); ?>"></div>
                    <div class="form-group"><label for="email">Email</label>
                        <input type="email" id="email" name="email" required value="<?php echo e($user['email']); ?>"></div>
                    <div class="form-grid">
                        <div class="form-group"><label for="phone">Phone</label>
                            <input id="phone" name="phone" value="<?php echo e($user['phone']); ?>"></div>
                        <div class="form-group"><label for="occupation">Occupation</label>
                            <input id="occupation" name="occupation" value="<?php echo e($user['occupation']); ?>"></div>
                        <div class="form-group"><label for="organisation">Organisation</label>
                            <input id="organisation" name="organisation" value="<?php echo e($user['organisation']); ?>"></div>
                        <div class="form-group"><label for="location">Location</label>
                            <input id="location" name="location" value="<?php echo e($user['location']); ?>"></div>
                    </div>
                    <div class="form-group"><label for="interests">Interests</label>
                        <input id="interests" name="interests" value="<?php echo e($user['interests']); ?>"></div>
                    <div class="form-group"><label for="bio">Bio</label>
                        <textarea id="bio" name="bio"><?php echo e($user['bio']); ?></textarea></div>
                    <div class="form-group"><label for="avatar">Profile picture (JPG, PNG or WebP, max 2MB)</label>
                        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp"></div>
                    <button type="submit">Save profile</button>
                </form>
            </div>
            <div class="card">
                <img class="avatar-lg" src="<?php echo e(avatar_url($user['avatar'])); ?>" alt="">
                <h3><?php echo e($user['full_name']); ?></h3>
                <p class="muted">@<?php echo e($user['username']); ?> · <?php echo e(ucfirst($user['role'])); ?></p>
                <p>Profile completion: <?php echo profile_completion($user); ?>%</p>
                <div class="progress"><span style="width:<?php echo profile_completion($user); ?>%"></span></div>
                <p class="muted" style="margin-top:16px"><?php echo e($user['bio'] ?: 'Add a short bio so other members know how to work with you.'); ?></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
