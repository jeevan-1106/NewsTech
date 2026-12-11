<?php /* Shared <head>: Bootstrap 5 + custom theme. Set $pageTitle before including. */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if (is_admin()): ?><meta name="csrf-token" content="<?php echo e(csrf_token()); ?>"><?php endif; ?>
    <title><?php echo e($pageTitle ?? 'Tech News'); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="container nt-page">
