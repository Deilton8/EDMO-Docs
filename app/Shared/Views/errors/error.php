<main class="auth auth--wide" id="main">
  <div class="card error-card">
    <p class="error-card__code"><?= (int) $status ?></p>
    <h1><?= $this->e($title) ?></h1>
    <p><?= $this->e($message) ?></p>
<?php if (!empty($detail)): ?>
    <pre class="error-card__detail"><?= $this->e($detail) ?></pre>
<?php endif; ?>
    <p><a class="btn btn--primary" href="<?= $this->url('/') ?>">Voltar ao início</a></p>
  </div>
</main>
