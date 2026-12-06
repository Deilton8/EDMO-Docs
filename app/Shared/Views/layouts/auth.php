<!doctype html>
<html lang="pt-MZ">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $this->e($title ?? '') ?> · <?= $this->e($this->appName()) ?></title>
  <link rel="stylesheet" href="<?= $this->asset('css/app.css') ?>">
  <script src="<?= $this->asset('js/app.js') ?>" defer></script>
</head>
<body class="auth-page">
  <main class="auth" id="main">
    <div class="auth__brand">
      <img src="<?= $this->url('/media/logo') ?>" alt="<?= $this->e($this->appName()) ?>" class="auth__logo" height="64">
    </div>
    <?php $this->partial('shared::partials/flash'); ?>
    <?= $content ?>
    <p class="auth__foot"><?= $this->e($this->appName()) ?> · acesso reservado</p>
  </main>
</body>
</html>
