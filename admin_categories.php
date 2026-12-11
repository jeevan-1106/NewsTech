<?php
require 'db.php';
require_admin();

// Returns an error message, or '' when the name is fine.
function category_name_error(PDO $pdo, string $name, int $excludeId = 0): string {
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        return 'Category name must be 2 to 100 characters.';
    }
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? AND id <> ?');
    $stmt->execute([$name, $excludeId]);
    return $stmt->fetch() ? 'A category with that name already exists.' : '';
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token.';
    } elseif (isset($_POST['add_cat'])) {
        $name = trim((string)($_POST['name'] ?? ''));
        $error = category_name_error($pdo, $name);
        if ($error === '') {
            $slug = unique_slug($pdo, 'categories', $name);
            $pdo->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)')->execute([$name, $slug]);
            set_flash('Category added.');
            header('Location: admin_categories.php');
            exit;
        }
    } elseif (isset($_POST['edit_cat'])) {
        $cid = (int)$_POST['edit_cat'];
        $name = trim((string)($_POST['name'] ?? ''));
        $error = category_name_error($pdo, $name, $cid);
        if ($error === '') {
            $slug = unique_slug($pdo, 'categories', $name, $cid);
            $pdo->prepare('UPDATE categories SET name = ?, slug = ? WHERE id = ?')->execute([$name, $slug, $cid]);
            set_flash('Category updated.');
            header('Location: admin_categories.php');
            exit;
        }
    } elseif (isset($_POST['del_cat'])) {
        $cid = (int)$_POST['del_cat'];
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM articles WHERE category_id = ?');
        $cnt->execute([$cid]);
        if ((int)$cnt->fetchColumn() > 0) {
            set_flash('Cannot delete category that has articles.');
        } else {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$cid]);
            set_flash('Category deleted.');
        }
        header('Location: admin_categories.php');
        exit;
    }
}

$cats = $pdo->query(
    'SELECT c.*, COUNT(a.id) AS total FROM categories c LEFT JOIN articles a ON a.category_id = c.id GROUP BY c.id ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Manage Categories';
require 'admin_header.php';
?>
<h2>Categories</h2>
<?php if ($error !== ''): ?><p class="nt-error"><?php echo e($error); ?></p><?php endif; ?>

<form method="post" class="nt-form">
    <?php echo csrf_field(); ?>
    <label for="new-cat">New category:</label>
    <input type="text" id="new-cat" name="name" class="form-control" maxlength="100" required>
    <button type="submit" name="add_cat" class="btn btn-sm btn-dark">Add</button>
</form>
<br>

<table class="table table-bordered table-sm nt-table">
    <tr><th>Name (edit and save)</th><th>Slug</th><th>Articles</th><th>Delete</th></tr>
    <?php foreach ($cats as $c): ?>
        <tr>
            <td>
                <form method="post" class="nt-inline">
                    <?php echo csrf_field(); ?>
                    <input type="text" name="name" maxlength="100" value="<?php echo e($c['name']); ?>" required>
                    <button type="submit" name="edit_cat" value="<?php echo (int)$c['id']; ?>" class="btn btn-sm btn-outline-dark">Save</button>
                </form>
            </td>
            <td><?php echo e($c['slug']); ?></td>
            <td><?php echo (int)$c['total']; ?></td>
            <td>
                <form method="post" class="nt-inline" data-confirm="Delete this category?">
                    <?php echo csrf_field(); ?>
                    <button type="submit" name="del_cat" value="<?php echo (int)$c['id']; ?>" class="btn btn-sm btn-outline-danger" <?php echo (int)$c['total'] > 0 ? 'disabled' : ''; ?>>Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php require 'foot.php'; ?>
