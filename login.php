<?php
require_once __DIR__ . '/config/bootstrap.php';

if (current_user($pdo)) {
    redirect('dashboard.php');
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Invalid credentials';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, username, password, role, is_active FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && (int) $user['is_active'] === 1 && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([(int) $user['id']]);
            log_activity($pdo, (int) $user['id'], 'login', 'user', (int) $user['id'], 'Member signed in');
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
        }
        $error = 'Invalid credentials';
    }
}

$title = 'Member login';
$bodyClass = 'auth-body';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <section class="auth-panel">
        <div>
            <img src="<?php echo e(base_url('assets/img/logo.svg')); ?>" width="48" alt="FIH">
            <h1>Welcome back</h1>
            <p>Sign in with the username or email from your FIH member account. Passwords continue to be verified against the original Bcrypt hashes.</p>
        </div>
        <p><?php echo e(STUDENT_FOOTER); ?></p>
    </section>
    <section class="auth-card">
        <div class="card">
            <a class="auth-logo" href="<?php echo e(base_url()); ?>">
                <img src="<?php echo e(base_url('assets/img/logo.svg')); ?>" alt="FIH">
                <span>Member portal</span>
            </a>
            <h2>Member login</h2>
            <?php if ($error !== ''): ?>
                <div class="toast toast-error"><?php echo e($error); ?></div>
            <?php endif; ?>
            <?php require __DIR__ . '/includes/flash.php'; ?>
            <form method="post" action="<?php echo e(base_url('login.php')); ?>">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="login">Username or email</label>
                    <input id="login" name="login" required value="<?php echo e($login); ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit">Log in</button>
            </form>
            <p class="muted" style="margin-top:16px">New member? <a href="<?php echo e(base_url('signup.php')); ?>">Create an account</a></p>
        </div>
    </section>
</div>
</body>
</html>
