<?php
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
require 'head.php';
?>
<h1 class="nt-title">Admin Dashboard</h1>
<nav class="nt-bar">
    <a href="index.php">View site</a> |
    <a href="admin.php">Articles</a> |
    <a href="admin_form.php">Add News</a> |
    <a href="admin_categories.php">Categories</a> |
    <a href="logout.php">Logout</a>
</nav>
<hr>
<?php if ($flash !== ''): ?>
    <p class="nt-flash"><?php echo e($flash); ?></p>
<?php endif; ?>
