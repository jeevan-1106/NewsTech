<?php
require 'db.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . (is_admin() ? 'admin.php' : 'index.php'));
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'index.php'));
            exit;
        }
        $error = 'Wrong email or password';
    }
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$pageTitle = 'Sign in';
require 'head.php';
?>
<h1 class="nt-title"><a href="index.php">Tech News</a></h1>
<h2>Sign in</h2>

<?php if ($flash !== ''): ?>
    <p class="nt-flash"><?php echo e($flash); ?></p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="nt-error"><?php echo e($error); ?></p>
<?php endif; ?>

<form method="post" class="nt-form">
    <?php echo csrf_field(); ?>
    <label for="email">Email:</label>
    <input type="email" id="email" name="email" class="form-control" value="<?php echo e($email); ?>" required>

    <label for="password">Password:</label>
    <input type="password" id="password" name="password" class="form-control" required>

    <button type="submit" name="login" class="btn btn-dark">Sign in</button>
</form>

<p>New user? <a href="register.php">Sign up</a></p>
<p><a href="index.php">Back to news</a></p>
<?php require 'foot.php'; ?>
