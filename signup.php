<?php
require_once __DIR__ . '/config/bootstrap.php';

if (current_user($pdo)) {
    redirect('dashboard.php');
}

$message = '';
$message_type = '';
$full_name = $email = $username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if ($full_name === '' || $email === '' || $username === '' || $password === '') {
        $message = 'All fields are required. Please fill in every field.';
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'error';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
        $message = 'Usernames must be 3–40 characters and may include letters, numbers, dots, hyphens and underscores.';
        $message_type = 'error';
    } elseif (!password_is_strong($password)) {
        $message = 'Password must be at least 8 characters and include a letter and a number.';
        $message_type = 'error';
    } elseif ($password !== $confirm) {
        $message = 'Password confirmation does not match.';
        $message_type = 'error';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $check->execute([$username, $email]);
        if ($check->fetch()) {
            $message = 'Username or email already exists. Please choose different credentials.';
            $message_type = 'error';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $insert = $pdo->prepare(
                'INSERT INTO users (full_name, email, username, password, role, is_active) VALUES (?, ?, ?, ?, ?, 1)'
            );
            $insert->execute([$full_name, $email, $username, $hash, 'member']);
            $newId = (int) $pdo->lastInsertId();
            log_activity($pdo, $newId, 'register', 'user', $newId, 'New member account created');
            $message = 'Registration successful! You can now log in with your username and password.';
            $message_type = 'success';
            $full_name = $email = $username = '';
        }
    }
}

$title = 'Create account';
$bodyClass = 'auth-body';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <section class="auth-panel">
        <div>
            <img src="<?php echo e(base_url('assets/img/logo.svg')); ?>" width="48" alt="FIH">
            <h1>Join Freetown Innovation Hub</h1>
            <p>Create a member account to access workshops, resources, discussions and mentorship tools. Existing Assignment 1 accounts remain valid.</p>
        </div>
        <p><?php echo e(STUDENT_FOOTER); ?></p>
    </section>
    <section class="auth-card">
        <div class="card">
            <a class="auth-logo" href="<?php echo e(base_url()); ?>">
                <img src="<?php echo e(base_url('assets/img/logo.svg')); ?>" alt="FIH">
                <span>Member portal</span>
            </a>
            <h2>Create account</h2>
            <?php if ($message !== ''): ?>
                <div class="toast toast-<?php echo e($message_type === 'success' ? 'success' : 'error'); ?>"><?php echo e($message); ?></div>
            <?php endif; ?>
            <form method="post" action="<?php echo e(base_url('signup.php')); ?>" autocomplete="off">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="full_name">Full name</label>
                    <input id="full_name" name="full_name" required value="<?php echo e($full_name); ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required value="<?php echo e($email); ?>">
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input id="username" name="username" required value="<?php echo e($username); ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required minlength="8" data-password-strength>
                    <div class="strength"><span data-strength-bar></span></div>
                    <small class="muted">At least 8 characters with a letter and a number.</small>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirm password</label>
                    <input type="password" id="password_confirm" name="password_confirm" required>
                </div>
                <button type="submit">Register</button>
            </form>
            <p class="muted" style="margin-top:16px">Already have an account? <a href="<?php echo e(base_url('login.php')); ?>">Log in here</a></p>
        </div>
    </section>
</div>
<script src="<?php echo e(base_url('assets/js/app.js')); ?>"></script>
</body>
</html>
