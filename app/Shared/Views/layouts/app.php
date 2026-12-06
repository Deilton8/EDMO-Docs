<!doctype html>
<html lang="pt-MZ">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="color-scheme" content="light">
  <title><?= $this->e($pageTitle ?? (($title ?? '') . ' · ' . $this->appName())) ?></title>
  <link rel="icon" href="<?= $this->route('media.logo') ?>">
  <link rel="stylesheet" href="<?= $this->asset('css/app.css') ?>">
<?php foreach (($styles ?? []) as $css): ?>
  <link rel="stylesheet" href="<?= $this->asset($css) ?>">
<?php endforeach; ?>
  <script src="<?= $this->asset('js/app.js') ?>" defer></script>
<?php foreach (($scripts ?? []) as $js): ?>
  <script src="<?= $this->asset($js) ?>" defer></script>
<?php endforeach; ?>
</head>
<body class="<?= $this->e($bodyClass ?? '') ?>">
  <a class="skip-link" href="#main">Saltar para o conteúdo</a>

  <header class="topbar">
    <div class="topbar__inner">
      <a class="topbar__brand" href="<?= $this->route('dashboard') ?>" aria-label="<?= $this->e($this->appName()) ?> — Painel">
        <img src="<?= $this->route('media.logo') ?>" alt="" class="topbar__logo" height="30">
        <span class="topbar__name"><?= $this->e($this->appName()) ?></span>
      </a>

      <button class="topbar__toggle" type="button" aria-expanded="false" aria-controls="main-nav" data-nav-toggle>
        <?= $this->icon('menu', 22) ?><span class="sr-only">Menu</span>
      </button>

      <nav class="nav" id="main-nav" aria-label="Navegação principal">
<?php
$items = [
    ['/painel', 'home', 'Painel'],
    ['/facturas', 'invoice', 'Facturas'],
    ['/recibos', 'receipt', 'Recibos'],
    ['/entregas', 'delivery', 'Entregas'],
    ['/clientes', 'users', 'Clientes'],
];
foreach ($items as [$path, $icon, $label]): ?>
        <a class="nav__link<?= $this->isActive($path) ? ' is-active' : '' ?>" href="<?= $this->url($path) ?>"<?= $this->isActive($path) ? ' aria-current="page"' : '' ?>>
          <?= $this->icon($icon, 18) ?><span><?= $label ?></span>
        </a>
<?php endforeach; ?>
      </nav>

<?php if ($this->user() !== null): ?>
      <details class="usermenu">
        <summary class="usermenu__trigger">
          <?= $this->icon('user', 18) ?>
          <span class="usermenu__name"><?= $this->e($this->user()['name']) ?></span>
          <?= $this->icon('chevron', 16) ?>
        </summary>
        <div class="usermenu__panel">
          <p class="usermenu__role"><?= $this->isAdmin() ? 'Administrador' : 'Operador' ?></p>
          <a href="<?= $this->route('auth.account') ?>"><?= $this->icon('lock', 16) ?> A minha conta</a>
<?php if ($this->isAdmin()): ?>
          <a href="<?= $this->route('users.index') ?>"><?= $this->icon('users', 16) ?> Utilizadores</a>
          <a href="<?= $this->route('settings.index') ?>"><?= $this->icon('settings', 16) ?> Definições</a>
          <a href="<?= $this->route('audit.index') ?>"><?= $this->icon('shield', 16) ?> Actividade</a>
<?php endif; ?>
          <form method="post" action="<?= $this->route('auth.logout') ?>">
            <?= $this->csrfField() ?>
            <button type="submit" class="usermenu__logout"><?= $this->icon('logout', 16) ?> Terminar sessão</button>
          </form>
        </div>
      </details>
<?php endif; ?>
    </div>
  </header>

  <main id="main" class="container" tabindex="-1">
    <?php $this->partial('shared::partials/flash'); ?>
    <?= $content ?>
  </main>

  <dialog class="dialog" id="confirm-dialog" aria-labelledby="confirm-title">
    <form method="dialog" class="dialog__body">
      <h2 id="confirm-title" class="dialog__title">Confirmar</h2>
      <p id="confirm-text" class="dialog__text"></p>
      <div class="dialog__actions">
        <button class="btn btn--ghost" value="cancel" autofocus>Cancelar</button>
        <button class="btn btn--primary" value="ok" id="confirm-ok">Confirmar</button>
      </div>
    </form>
  </dialog>
</body>
</html>
