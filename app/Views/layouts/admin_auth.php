<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= htmlspecialchars($metaTitle ?? 'Admin Sign In | The Lankan Nomad') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/images/logo/favicon.svg') ?>?v=3">
  <link rel="shortcut icon" href="<?= asset('favicon.ico') ?>?v=3">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/variables.css') ?>?v=6.1">
  <link rel="stylesheet" href="<?= asset('assets/css/reset.css') ?>?v=6.0">
  <link rel="stylesheet" href="<?= asset('assets/css/pages/admin.css') ?>?v=1.0">
</head>
<body class="admin-auth-body">
  <?= $content ?>
</body>
</html>
