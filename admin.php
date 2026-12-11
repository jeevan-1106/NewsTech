<?php
require 'db.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!verify_csrf()) {
        set_flash('Invalid security token.');
    } else {
        $delId = (int)$_POST['delete_id'];
        $rowStmt = $pdo->prepare('SELECT image FROM articles WHERE id = ?');
        $rowStmt->execute([$delId]);
        $row = $rowStmt->fetch();

        if ($row) {
            $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$delId]);
            delete_image_if_unused($pdo, $row['image']);
            set_flash('News article deleted.');
        } else {
            set_flash('Article not found.');
        }
    }
    header('Location: admin.php');
    exit;
}

$totalNews = (int)$pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn();
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$rows = $pdo->query(
    "SELECT a.id, a.title, a.slug, a.status, c.name AS category_name
     FROM articles a
     JOIN categories c ON c.id = a.category_id
     ORDER BY a.id DESC"
)->fetchAll();

$pageTitle = 'Admin';
require 'admin_header.php';
?>
<p>Welcome, <?php echo e($_SESSION['user_name']); ?></p>
<p>Total news articles: <?php echo $totalNews; ?><br>Registered users: <?php echo $totalUsers; ?></p>
<hr>

<h2>Manage News</h2>

<table class="table table-bordered table-sm nt-table">
    <tr>
        <th>Title</th>
        <th>Category</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?php echo e($r['title']); ?></td>
            <td><?php echo e($r['category_name']); ?></td>
            <td><?php echo e(ucfirst($r['status'])); ?></td>
            <td>
                <a href="article.php?slug=<?php echo urlencode($r['slug']); ?>">View</a> |
                <a href="admin_form.php?id=<?php echo (int)$r['id']; ?>">Edit</a> |
                <form method="post" class="nt-inline" data-confirm="Delete this article?">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="delete_id" value="<?php echo (int)$r['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php require 'foot.php'; ?>
