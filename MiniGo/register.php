<?php
require __DIR__ . '/includes/header.php';
$nextInput = $_POST['next'] ?? $_GET['next'] ?? 'index.php';
$next = is_string($nextInput) && in_array($nextInput, ['index.php', 'catalog.php', 'cart.php'], true) ? $nextInput : 'index.php';
if (current_user()) redirect($next);
$name = '';
$email = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    if (!preg_match('/^.{2,100}$/us', $name)) $errors[] = 'Họ tên phải có từ 2 đến 100 ký tự.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Vui lòng nhập một địa chỉ email hợp lệ.';
    if (!preg_match('/^.{8,72}$/us', $password) || strlen($password) > 72) $errors[] = 'Mật khẩu cần ít nhất 8 ký tự và tối đa 72 byte.';
    if ($password !== $confirm) $errors[] = 'Mật khẩu xác nhận chưa khớp.';
    if (!$errors) {
        $pdo = db();
        try {
            $stmt = $pdo->prepare('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $pdo->lastInsertId();
            session_regenerate_id(true);
            unset($_SESSION['last_order_number']);
            $_SESSION['user'] = ['id' => $userId, 'name' => $name, 'email' => $email];
            flash('success', 'Tài khoản đã được tạo. Chào mừng bạn đến với MiniGo!');
            redirect($next);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') $errors[] = 'Email này đã được sử dụng. Vui lòng đăng nhập hoặc dùng email khác.';
            else { error_log('MiniGo registration failed: ' . $exception->getMessage()); $errors[] = 'Chưa thể tạo tài khoản. Vui lòng thử lại sau.'; }
        }
    }
}
$pageTitle = 'Đăng ký - MiniGo';
render_header();
?>
<main class="ref-auth-main">
    <section class="ref-auth-box ref-register-box">
        <h1>Đăng ký tài khoản</h1><p class="ref-auth-subtitle">Nhanh chóng – Dễ dàng – Bảo mật</p>
        <?php if ($errors): ?><div class="alert alert-error form-errors ref-auth-errors" role="alert"><?= icon('shield') ?><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="register.php" class="ref-auth-form"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
            <label class="ref-auth-input"><span class="visually-hidden">Họ và tên</span><?= icon('user') ?><input type="text" name="name" value="<?= e($name) ?>" maxlength="100" placeholder="Họ và tên" autocomplete="name" required></label>
            <label class="ref-auth-input"><span class="visually-hidden">Email</span><?= icon('mail') ?><input type="email" name="email" value="<?= e($email) ?>" maxlength="150" placeholder="Email" autocomplete="email" required></label>
            <label class="ref-auth-input"><span class="visually-hidden">Mật khẩu</span><?= icon('lock') ?><input type="password" name="password" minlength="8" maxlength="72" placeholder="Mật khẩu" autocomplete="new-password" required></label>
            <label class="ref-auth-input"><span class="visually-hidden">Xác nhận mật khẩu</span><?= icon('lock') ?><input type="password" name="confirm_password" minlength="8" maxlength="72" placeholder="Xác nhận mật khẩu" autocomplete="new-password" required></label>
            <button class="ref-button ref-block ref-auth-submit" type="submit">Đăng ký</button>
        </form>
        <div class="ref-auth-bottom">Đã có tài khoản? <a href="login.php<?= $next !== 'index.php' ? '?next=' . e(urlencode($next)) : '' ?>">Đăng nhập ngay</a></div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
