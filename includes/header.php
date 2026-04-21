<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle ?? 'V3GEN') ?> — V3GEN Payroll</title>
  <link href="/static/vendor/bootstrap.min.css" rel="stylesheet">
  <link href="/static/vendor/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/static/style.css" rel="stylesheet">
</head>
<body>
<?php if (is_logged_in()): include __DIR__ . '/nav.php'; endif; ?>
<main class="main-content">
  <div class="container-fluid px-4">
    <?php include __DIR__ . '/flashes.php'; ?>
