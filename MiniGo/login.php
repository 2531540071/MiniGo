<?php
require __DIR__ . '/includes/header.php';
$nextInput = $_POST['next'] ?? $_GET['next'] ?? 'index.php';
$next = is_string($nextInput) && in_array($nextInput, ['index.php', 'catalog.php', 'cart.php'], true) ? $nextInput : 'index.php';
if (current_user()) redirect($next);
$errors = [];
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 || $password === '' || strlen($password) > 72) {
        $errors[] = 'Email hoặc mật khẩu không đúng.';
    } else {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id,name,email,password_hash FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        $found = $stmt->fetch();
        if (!$found || !password_verify($password, $found['password_hash'])) {
            $errors[] = 'Email hoặc mật khẩu không đúng.';
        } else {
            if (password_needs_rehash($found['password_hash'], PASSWORD_DEFAULT)) {
                $update = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
                $update->execute([password_hash($password, PASSWORD_DEFAULT), $found['id']]);
            }
            session_regenerate_id(true);
            unset($_SESSION['last_order_number']);
            $_SESSION['user'] = ['id' => (int) $found['id'], 'name' => $found['name'], 'email' => $found['email']];
            flash('success', 'Chào mừng bạn quay lại với MiniGo!');
            redirect($next);
        }
    }
}
$pageTitle = 'Đăng nhập - MiniGo';
render_header();
?>
<main class="ref-auth-main">
    <section class="ref-auth-box ref-login-box">
        <h1>Đăng nhập</h1><p class="ref-auth-subtitle">Chào mừng bạn quay trở lại!</p>
        <?php if ($errors): ?><div class="alert alert-error ref-auth-errors" role="alert"><?= icon('shield') ?><span><?= e($errors[0]) ?></span></div><?php endif; ?>
        <form method="post" action="login.php" class="ref-auth-form"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
            <label class="ref-auth-input"><span class="visually-hidden">Email</span><?= icon('user') ?><input type="email" name="email" value="<?= e($email) ?>" maxlength="150" placeholder="Email" autocomplete="email" required></label>
            <label class="ref-auth-input"><span class="visually-hidden">Mật khẩu</span><?= icon('lock') ?><input type="password" name="password" maxlength="72" placeholder="Password" autocomplete="current-password" required></label>
            <button class="ref-button ref-block ref-auth-submit" type="submit">Đăng nhập</button>
        </form>
        <div class="ref-auth-bottom">Chưa có tài khoản? <a href="register.php<?= $next !== 'index.php' ? '?next=' . e(urlencode($next)) : '' ?>">Đăng ký ngay</a></div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
