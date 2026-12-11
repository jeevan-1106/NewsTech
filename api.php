<?php
/*
 * Tech News JSON API
 *
 *   GET    api.php?resource=categories
 *   GET    api.php?resource=articles[&category=slug][&q=word][&page=1]
 *   GET    api.php?resource=articles&id=5
 *   POST   api.php?resource=articles            (admin)  JSON: title, category_id, summary, body, status
 *   PATCH  api.php?resource=articles&id=5       (admin)  JSON: any of the fields above
 *   DELETE api.php?resource=articles&id=5       (admin)
 *
 * Write requests need an admin session and the header X-CSRF-Token.
 * Every response uses the same shape:
 *   success: {"status":"success","data":...}
 *   error:   {"status":"error","message":"...","errors":{field: "..."}}
 */

header('Content-Type: application/json; charset=utf-8');

function api_send(int $code, array $payload): void {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function api_ok($data, int $code = 200): void {
    api_send($code, ['status' => 'success', 'data' => $data]);
}

function api_error(int $code, string $message, array $errors = []): void {
    api_send($code, ['status' => 'error', 'message' => $message, 'errors' => (object)$errors]);
}

// Any unexpected failure (DB down, bad SQL) still returns the same error format.
set_exception_handler(function (Throwable $ex) {
    error_log($ex->getMessage());
    api_error(500, 'Server error. Please try again later.');
});

require 'db.php';

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? '';
$id = (int)($_GET['id'] ?? 0);

function require_api_admin(): void {
    if (empty($_SESSION['user_id'])) {
        api_error(401, 'Please sign in.');
    }
    if (!is_admin()) {
        api_error(403, 'Admin access required.');
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        api_error(419, 'Invalid security token.');
    }
}

function json_input(): array {
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($data)) {
        api_error(400, 'Request body must be a JSON object.');
    }
    return $data;
}

function find_article(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare(
        'SELECT a.id, a.title, a.slug, a.summary, a.body, a.image, a.status, a.published_at,
                a.category_id, c.name AS category_name
         FROM articles a JOIN categories c ON c.id = a.category_id WHERE a.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/*
 * Validates article fields. With $partial = true (PATCH) only the fields
 * that were sent are checked, but every field sent must be valid.
 */
function validate_article(PDO $pdo, array $in, bool $partial): array {
    $clean = [];
    $errors = [];

    foreach (['title' => 220, 'summary' => 2000, 'body' => 50000] as $field => $max) {
        if (!array_key_exists($field, $in)) {
            if (!$partial) {
                $errors[$field] = ucfirst($field) . ' is required.';
            }
            continue;
        }
        $value = is_string($in[$field]) ? trim($in[$field]) : '';
        if ($value === '') {
            $errors[$field] = ucfirst($field) . ' cannot be empty.';
        } elseif (mb_strlen($value) > $max) {
            $errors[$field] = ucfirst($field) . " must be $max characters or fewer.";
        } else {
            $clean[$field] = $value;
        }
    }

    if (array_key_exists('category_id', $in)) {
        $cid = filter_var($in['category_id'], FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
        $stmt->execute([(int)$cid]);
        if ($cid === false || !$stmt->fetch()) {
            $errors['category_id'] = 'Category does not exist.';
        } else {
            $clean['category_id'] = $cid;
        }
    } elseif (!$partial) {
        $errors['category_id'] = 'Category is required.';
    }

    if (array_key_exists('status', $in)) {
        if (!in_array($in['status'], ['draft', 'published'], true)) {
            $errors['status'] = 'Status must be draft or published.';
        } else {
            $clean['status'] = $in['status'];
        }
    }

    if ($errors) {
        api_error(422, 'Validation failed.', $errors);
    }
    return $clean;
}

if ($resource === 'categories' && $method === 'GET') {
    api_ok($pdo->query('SELECT id, name, slug FROM categories ORDER BY name')->fetchAll());
}

if ($resource !== 'articles') {
    api_error(404, 'Unknown resource.');
}

switch ($method) {
    case 'GET':
        if ($id > 0) {
            $article = find_article($pdo, $id);
            if (!$article || ($article['status'] !== 'published' && !is_admin())) {
                api_error(404, 'Article not found.');
            }
            api_ok($article);
        }

        $where = ["a.status = 'published'"];
        $params = [];
        if (!empty($_GET['category'])) {
            $where[] = 'c.slug = ?';
            $params[] = (string)$_GET['category'];
        }
        if (!empty($_GET['q'])) {
            $where[] = '(a.title LIKE ? OR a.summary LIKE ?)';
            $like = '%' . (string)$_GET['q'] . '%';
            array_push($params, $like, $like);
        }
        $perPage = 10;
        $offset = (max(1, (int)($_GET['page'] ?? 1)) - 1) * $perPage;
        $stmt = $pdo->prepare(
            'SELECT a.id, a.title, a.slug, a.summary, a.image, a.published_at, c.name AS category_name
             FROM articles a JOIN categories c ON c.id = a.category_id
             WHERE ' . implode(' AND ', $where) . "
             ORDER BY a.published_at DESC, a.id DESC LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);
        api_ok($stmt->fetchAll());

    case 'POST':
        require_api_admin();
        $data = validate_article($pdo, json_input(), false);
        $status = $data['status'] ?? 'draft';
        $pdo->prepare(
            'INSERT INTO articles (category_id, author_id, title, slug, summary, body, status, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $data['category_id'], $_SESSION['user_id'], $data['title'],
            unique_slug($pdo, 'articles', $data['title']), $data['summary'], $data['body'],
            $status, $status === 'published' ? date('Y-m-d H:i:s') : null,
        ]);
        api_ok(find_article($pdo, (int)$pdo->lastInsertId()), 201);

    case 'PATCH':
        require_api_admin();
        $article = $id > 0 ? find_article($pdo, $id) : null;
        if (!$article) {
            api_error(404, 'Article not found.');
        }
        $data = validate_article($pdo, json_input(), true);
        if (!$data) {
            api_error(422, 'Validation failed.', ['body' => 'Send at least one field to update.']);
        }
        if (isset($data['title'])) {
            $data['slug'] = unique_slug($pdo, 'articles', $data['title'], $id);
        }
        if (isset($data['status'])) {
            $data['published_at'] = $data['status'] === 'published'
                ? ($article['published_at'] ?? date('Y-m-d H:i:s'))
                : null;
        }
        // Column names come from the validated whitelist above, never from the client.
        $sets = implode(', ', array_map(fn($col) => "$col = ?", array_keys($data)));
        $pdo->prepare("UPDATE articles SET $sets WHERE id = ?")->execute([...array_values($data), $id]);
        api_ok(find_article($pdo, $id));

    case 'DELETE':
        require_api_admin();
        $article = $id > 0 ? find_article($pdo, $id) : null;
        if (!$article) {
            api_error(404, 'Article not found.');
        }
        $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
        delete_image_if_unused($pdo, $article['image']);
        api_ok(['id' => $id, 'deleted' => true]);

    default:
        header('Allow: GET, POST, PATCH, DELETE');
        api_error(405, 'Method not allowed.');
}
