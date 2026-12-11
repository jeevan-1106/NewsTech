<?php
require 'db.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$stmt = $pdo->prepare(
    "SELECT a.*, c.name AS category_name, c.slug AS category_slug, u.name AS author_name
     FROM articles a
     JOIN categories c ON c.id = a.category_id
     LEFT JOIN users u ON u.id = a.author_id
     WHERE a.slug = ?"
);
$stmt->execute([$slug]);
$article = $stmt->fetch();

if (!$article || ($article['status'] !== 'published' && !is_admin())) {
    http_response_code(404);
    $pageTitle = 'Article';
    require 'header.php';
    echo '<p>News article not found.</p><p><a href="index.php">Back to news</a></p>';
    require 'footer.php';
    exit;
}

$commentError = '';
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $body = trim((string)($_POST['body'] ?? ''));
    $status = 200;
    if (!verify_csrf()) {
        $commentError = 'Invalid security token.';
        $status = 419;
    } elseif (empty($_SESSION['user_id'])) {
        $commentError = 'Please sign in to post a comment.';
        $status = 401;
    } elseif ($body === '') {
        $commentError = 'Comment cannot be empty.';
        $status = 422;
    } elseif (mb_strlen($body) > 1000) {
        $commentError = 'Comment must be 1000 characters or fewer.';
        $status = 422;
    }

    if ($commentError === '') {
        $pdo->prepare('INSERT INTO comments (article_id, user_id, author_name, body) VALUES (?, ?, ?, ?)')
            ->execute([$article['id'], $_SESSION['user_id'], $_SESSION['user_name'], $body]);
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        if ($commentError !== '') {
            http_response_code($status);
            echo json_encode(['status' => 'error', 'message' => $commentError]);
        } else {
            $count = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE article_id = ?');
            $count->execute([$article['id']]);
            http_response_code(201);
            echo json_encode([
                'status' => 'success',
                'data' => ['author_name' => $_SESSION['user_name'], 'body' => $body, 'created_at' => date('Y-m-d H:i:s')],
                'count' => (int)$count->fetchColumn(),
            ]);
        }
        exit;
    }

    if ($status === 401) {
        set_flash($commentError);
        header('Location: login.php');
        exit;
    }
    if ($commentError === '') {
        set_flash('Comment added.');
        header('Location: article.php?slug=' . urlencode($article['slug']) . '#comments');
        exit;
    }
}

$cStmt = $pdo->prepare('SELECT * FROM comments WHERE article_id = ? ORDER BY created_at DESC');
$cStmt->execute([$article['id']]);
$comments = $cStmt->fetchAll();

$pageTitle = $article['title'];
require 'header.php';
?>
<p class="nt-category"><?php echo e($article['category_name']); ?></p>
<h2><?php echo e($article['title']); ?></h2>
<p class="nt-meta">Published: <?php echo e($article['published_at'] ?? 'Draft'); ?></p>

<?php if (!empty($article['image'])): ?>
    <img class="nt-article-img" src="uploads/<?php echo e($article['image']); ?>" alt="<?php echo e($article['title']); ?>">
<?php endif; ?>

<p><b><?php echo e($article['summary']); ?></b></p>
<p><?php echo nl2br(e($article['body'])); ?></p>
<p><a href="index.php">Back to news</a></p>

<hr>
<h3 id="comments">Comments (<span id="comment-count"><?php echo count($comments); ?></span>)</h3>
<p id="comment-msg" class="<?php echo $commentError !== '' ? 'nt-error' : ''; ?>"><?php echo e($commentError); ?></p>

<?php if (!empty($_SESSION['user_id'])): ?>
    <form id="comment-form" class="nt-form" method="post" action="article.php?slug=<?php echo urlencode($article['slug']); ?>">
        <?php echo csrf_field(); ?>
        <label for="comment-body">Add a comment as <?php echo e($_SESSION['user_name']); ?>:</label>
        <textarea id="comment-body" name="body" rows="3" maxlength="1000" class="form-control" required></textarea>
        <button type="submit" name="add_comment" class="btn btn-sm btn-outline-dark">Post comment</button>
    </form>
<?php else: ?>
    <p><a href="login.php">Sign in</a> to post a comment.</p>
<?php endif; ?>

<div id="comment-list">
<?php foreach ($comments as $c): ?>
    <div class="comment">
        <span class="comment-author"><?php echo e($c['author_name']); ?></span> (<?php echo e($c['created_at']); ?>):<br>
        <?php echo nl2br(e($c['body'])); ?>
    </div>
<?php endforeach; ?>
</div>

<?php require 'footer.php'; ?>
