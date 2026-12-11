<?php
require 'db.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$article = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ?');
    $stmt->execute([$id]);
    $article = $stmt->fetch();
    if (!$article) {
        set_flash('Article not found.');
        header('Location: admin.php');
        exit;
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$error = '';
$form = [
    'title' => $article['title'] ?? '',
    'category_id' => $article['category_id'] ?? ($categories[0]['id'] ?? 0),
    'summary' => $article['summary'] ?? '',
    'body' => $article['body'] ?? '',
    'status' => $article['status'] ?? 'published',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token.';
    } else {
        $form['title'] = trim((string)($_POST['title'] ?? ''));
        $form['category_id'] = (int)($_POST['category_id'] ?? 0);
        $form['summary'] = trim((string)($_POST['summary'] ?? ''));
        $form['body'] = trim((string)($_POST['body'] ?? ''));
        $form['status'] = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

        if ($form['title'] === '' || $form['category_id'] <= 0 || $form['summary'] === '' || $form['body'] === '') {
            $error = 'Please fill in all fields';
        } elseif (mb_strlen($form['title']) > 220) {
            $error = 'Title must be 220 characters or fewer';
        } elseif (!in_array($form['category_id'], array_map('intval', array_column($categories, 'id')), true)) {
            $error = 'Please choose a valid category';
        }

        $imageName = $article['image'] ?? null;
        if ($error === '' && !empty($_FILES['image']['name'])) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['image']['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK || !isset($allowed[$mime]) || $_FILES['image']['size'] > 2 * 1024 * 1024) {
                $error = 'Only jpg, jpeg, png or webp images under 2 MB are allowed';
            } else {
                $imageName = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                if (!move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $imageName)) {
                    $error = 'Could not save the uploaded image';
                    $imageName = $article['image'] ?? null;
                }
            }
        }

        if ($error === '') {
            $slug = unique_slug($pdo, 'articles', $form['title'], $id);
            $publishedAt = $form['status'] === 'published'
                ? ($article['published_at'] ?? date('Y-m-d H:i:s'))
                : null;

            if ($id > 0) {
                $pdo->prepare(
                    'UPDATE articles SET category_id=?, title=?, slug=?, summary=?, body=?, image=?, status=?, published_at=? WHERE id=?'
                )->execute([$form['category_id'], $form['title'], $slug, $form['summary'], $form['body'], $imageName, $form['status'], $publishedAt, $id]);
                // A new image replaced the old one: remove the old file if nothing else uses it.
                if (!empty($article['image']) && $article['image'] !== $imageName) {
                    delete_image_if_unused($pdo, $article['image']);
                }
                set_flash('News article updated.');
            } else {
                $pdo->prepare(
                    'INSERT INTO articles (category_id, author_id, title, slug, summary, body, image, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$form['category_id'], $_SESSION['user_id'], $form['title'], $slug, $form['summary'], $form['body'], $imageName, $form['status'], $publishedAt]);
                set_flash('News article added.');
            }
            header('Location: admin.php');
            exit;
        }
    }
}
$pageTitle = $id > 0 ? 'Edit News' : 'Add News';
require 'admin_header.php';
?>
<h2><?php echo e($pageTitle); ?></h2>

<?php if ($error !== ''): ?>
    <p class="nt-error"><?php echo e($error); ?></p>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="nt-form">
    <?php echo csrf_field(); ?>
    <label for="title">Title:</label>
    <input type="text" id="title" name="title" class="form-control" maxlength="220" value="<?php echo e($form['title']); ?>" required>

    <label for="category_id">Category:</label>
    <select id="category_id" name="category_id" class="form-select">
        <?php foreach ($categories as $c): ?>
            <option value="<?php echo (int)$c['id']; ?>" <?php echo (int)$form['category_id'] === (int)$c['id'] ? 'selected' : ''; ?>>
                <?php echo e($c['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="status">Status:</label>
    <select id="status" name="status" class="form-select">
        <option value="published" <?php echo $form['status'] === 'published' ? 'selected' : ''; ?>>Published</option>
        <option value="draft" <?php echo $form['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
    </select>

    <label for="summary">Short summary:</label>
    <textarea id="summary" name="summary" rows="2" class="form-control" required><?php echo e($form['summary']); ?></textarea>

    <label for="body">Full news details:</label>
    <textarea id="body" name="body" rows="6" class="form-control" required><?php echo e($form['body']); ?></textarea>

    <label for="image">Image (optional, jpg/png/webp under 2 MB):</label>
    <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($article['image'])): ?>
        <p class="nt-meta">Current image: <?php echo e($article['image']); ?></p>
    <?php endif; ?>

    <button type="submit" class="btn btn-dark">Save news</button>
</form>
<?php require 'foot.php'; ?>
