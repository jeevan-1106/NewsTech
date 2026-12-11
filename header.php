<?php
$pageTitle = $pageTitle ?? 'Tech News';
$navCats = $pdo->query(
    "SELECT c.id, c.name, c.slug, COUNT(a.id) AS total
     FROM categories c
     LEFT JOIN articles a ON a.category_id = c.id AND a.status = 'published'
     GROUP BY c.id, c.name, c.slug
     ORDER BY c.name ASC"
)->fetchAll();
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
require 'head.php';
?>
<header>
    <h1 class="nt-title"><a href="index.php">Tech News</a></h1>
    <nav class="nt-bar">
        <a href="index.php">Home</a>
        <?php foreach ($navCats as $c): ?>
            | <a href="category.php?slug=<?php echo urlencode($c['slug']); ?>"><?php echo e($c['name']); ?> (<?php echo (int)$c['total']; ?>)</a>
        <?php endforeach; ?>
        |
        <?php if (is_admin()): ?>
            <a href="admin.php">Admin</a> |
        <?php endif; ?>
        <?php if (!empty($_SESSION['user_id'])): ?>
            Logged in as <?php echo e($_SESSION['user_name']); ?> | <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Sign in</a> | <a href="register.php">Sign up</a>
        <?php endif; ?>
    </nav>

    <form class="nt-search" action="search.php" method="get">
        <label for="q">Search:</label>
        <input type="text" id="q" name="q" class="form-control form-control-sm" value="<?php echo e($_GET['q'] ?? ''); ?>">
        <button type="submit" class="btn btn-sm btn-outline-dark">Go</button>
    </form>
</header>
<hr>

<?php if ($flash !== ''): ?>
    <p class="nt-flash"><?php echo e($flash); ?></p>
<?php endif; ?>
