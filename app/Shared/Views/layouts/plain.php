<!doctype html>
<html lang="pt-MZ">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $this->e($title ?? 'Erro') ?></title>
  <link rel="stylesheet" href="<?= $this->asset('css/app.css') ?>">
</head>
<body class="auth-page">
  <?= $content ?>
</body>
</html>
