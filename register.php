<?php
require 'db.php';

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm'] ?? '');

        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please fill in all fields';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match';
        } elseif ($check->fetch()) {
            $error = 'This email is already registered';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'reader')")
                ->execute([$name, $email, $hash]);
            set_flash('Registration successful. Please sign in.');
            header('Location: login.php');
            exit;
        }
    }
}
$pageTitle = 'Sign up';
require 'head.php';
?>
<h1 class="nt-title"><a href="index.php">Tech News</a></h1>
<h2>Create an account</h2>

<?php if ($error !== ''): ?>
    <p class="nt-error"><?php echo e($error); ?></p>
<?php endif; ?>

<form method="post" class="nt-form">
    <?php echo csrf_field(); ?>
    <label for="name">Full name:</label>
    <input type="text" id="name" name="name" class="form-control" value="<?php echo e($name); ?>" required>

    <label for="email">Email:</label>
    <input type="email" id="email" name="email" class="form-control" value="<?php echo e($email); ?>" required>

    <label for="password">Password (at least 6 characters):</label>
    <input type="password" id="password" name="password" class="form-control" minlength="6" required>

    <label for="confirm">Confirm password:</label>
    <input type="password" id="confirm" name="confirm" class="form-control" minlength="6" required>

    <button type="submit" name="register" class="btn btn-dark">Sign up</button>
</form>

<p>Already have an account? <a href="login.php">Sign in</a></p>
<?php require 'foot.php'; ?>
