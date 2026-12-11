<?php
require 'db.php';

$q = trim((string)($_GET['q'] ?? ''));
$articles = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare(
        "SELECT a.*, c.name AS category_name
         FROM articles a
         JOIN categories c ON c.id = a.category_id
         WHERE a.status = 'published' AND (a.title LIKE ? OR a.summary LIKE ? OR a.body LIKE ?)
         ORDER BY a.published_at DESC"
    );
    $stmt->execute([$like, $like, $like]);
    $articles = $stmt->fetchAll();
}

$pageTitle = 'Search';
require 'header.php';
?>
<h2>Search Results<?php echo $q !== '' ? ' for "' . e($q) . '"' : ''; ?></h2>

<?php if ($q === ''): ?>
    <p>Please enter a search keyword above.</p>
<?php elseif (empty($articles)): ?>
    <p>No articles matched "<?php echo e($q); ?>".</p>
<?php else: ?>
    <?php foreach ($articles as $a): ?>
        <article class="article-card">
            <p class="nt-category"><?php echo e($a['category_name']); ?></p>
            <h3><?php echo e($a['title']); ?></h3>
            <p><?php echo e($a['summary']); ?></p>
            <a href="article.php?slug=<?php echo urlencode($a['slug']); ?>">Read more</a>
        </article>
    <?php endforeach; ?>
<?php endif; ?>

<p><a href="index.php">Back to news</a></p>
<?php require 'footer.php'; ?>
