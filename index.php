<?php
require 'db.php';

$perPage = 4;
$page = max(1, (int)($_GET['page'] ?? 1));
$total = (int)$pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT a.*, c.name AS category_name, c.slug AS category_slug
     FROM articles a
     JOIN categories c ON c.id = a.category_id
     WHERE a.status = 'published'
     ORDER BY a.published_at DESC, a.id DESC
     LIMIT :limit OFFSET :offset"
);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$articles = $stmt->fetchAll();

$pageTitle = 'Tech News';
require 'header.php';
?>
<h2>Latest Technology News</h2>

<?php if (empty($articles)): ?>
    <p>No news has been added yet.</p>
<?php else: ?>
    <?php foreach ($articles as $a): ?>
        <article class="article-card">
            <p class="nt-category"><?php echo e($a['category_name']); ?></p>
            <?php if (!empty($a['image'])): ?>
                <img src="uploads/<?php echo e($a['image']); ?>" alt="<?php echo e($a['title']); ?>">
            <?php endif; ?>
            <h3><?php echo e($a['title']); ?></h3>
            <p><?php echo e($a['summary']); ?></p>
            <a href="article.php?slug=<?php echo urlencode($a['slug']); ?>">Read more</a>
        </article>
    <?php endforeach; ?>

    <?php if ($totalPages > 1): ?>
        <p class="pagination-plain">Pages:
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                    <b><?php echo $p; ?></b>
                <?php else: ?>
                    <a href="?page=<?php echo $p; ?>"><?php echo $p; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </p>
    <?php endif; ?>
<?php endif; ?>

<?php require 'footer.php'; ?>
