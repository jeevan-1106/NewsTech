<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$name = getenv('DB_NAME') ?: 'newstech_php';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

function e(?string $text): string {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function slugify(string $text): string {
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'item-' . time();
}

function unique_slug(PDO $pdo, string $table, string $text, int $excludeId = 0): string {
    $base = slugify($text);
    $slug = $base;
    $i = 2;
    while (true) {
        $stmt = $pdo->prepare("SELECT id FROM $table WHERE slug = ? AND id <> ?");
        $stmt->execute([$slug, $excludeId]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''));
}

function set_flash(string $msg): void {
    $_SESSION['flash'] = $msg;
}

function is_admin(): bool {
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

function require_admin(): void {
    if (!is_admin()) {
        set_flash('Admin login required.');
        header('Location: login.php');
        exit;
    }
}

// Remove an uploaded image from disk once no article points to it any more.
// (Seed articles share images, so we must not delete a file another article still uses.)
function delete_image_if_unused(PDO $pdo, ?string $image): void {
    if (empty($image)) {
        return;
    }
    $file = __DIR__ . '/uploads/' . basename($image);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM articles WHERE image = ?');
    $stmt->execute([$image]);
    if ((int)$stmt->fetchColumn() === 0 && is_file($file)) {
        unlink($file);
    }
}
