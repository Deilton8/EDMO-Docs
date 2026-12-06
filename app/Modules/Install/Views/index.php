<form class="card auth__card auth__card--wide" method="post" action="<?= $this->route('install.store') ?>" novalidate data-lock-submit>
  <h1 class="auth__title">Instalação</h1>
  <p class="auth__lead">Prepare o sistema em três passos rápidos.</p>
  <?= $this->csrfField() ?>

  <h2 class="step-title"><span class="step-no">1</span> Requisitos do servidor</h2>
  <ul class="checklist">
<?php foreach ($requirements as $r): ?>
    <li class="checklist__item checklist__item--<?= $r['ok'] ? 'ok' : 'fail' ?>">
      <?= $this->icon($r['ok'] ? 'check' : 'x', 16) ?>
      <span><?= $this->e($r['label']) ?><?php if (!$r['ok']): ?><small><?= $this->e($r['hint']) ?></small><?php endif; ?></span>
    </li>
<?php endforeach; ?>
  </ul>
<?php if ($this->error('requirements')): ?><p class="field__error"><?= $this->e($this->error('requirements')) ?></p><?php endif; ?>

  <h2 class="step-title"><span class="step-no">2</span> Base de dados MySQL</h2>
  <p class="muted">Crie a base e o utilizador no cPanel (“Bancos de dados MySQL”) e preencha abaixo.</p>
  <div class="grid grid--2">
    <?php $this->partial('shared::partials/field', ['name' => 'db_host', 'label' => 'Anfitrião', 'value' => $values['db_host'], 'required' => true, 'hint' => 'Na HostGator é quase sempre “localhost”.']); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'db_port', 'label' => 'Porta', 'value' => $values['db_port'], 'required' => true]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'db_name', 'label' => 'Nome da base de dados', 'value' => $values['db_name'], 'required' => true, 'hint' => 'Com o prefixo da conta, ex.: conta_edmo']); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'db_user', 'label' => 'Utilizador da base', 'value' => $values['db_user'], 'required' => true, 'attrs' => ['autocomplete' => 'off']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'db_pass', 'label' => 'Palavra-passe da base', 'type' => 'password', 'class' => 'field--span-2', 'attrs' => ['autocomplete' => 'off']]); ?>
  </div>

  <h2 class="step-title"><span class="step-no">3</span> Conta de administrador</h2>
  <div class="grid grid--2">
    <?php $this->partial('shared::partials/field', ['name' => 'admin_name', 'label' => 'Nome', 'value' => $values['admin_name'], 'required' => true]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'admin_username', 'label' => 'Nome de utilizador (para entrar)', 'value' => $values['admin_username'], 'required' => true, 'hint' => 'Letras minúsculas, números, ponto, hífen ou sublinhado. Ex.: admin', 'attrs' => ['autocapitalize' => 'none', 'spellcheck' => 'false', 'autocomplete' => 'off']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'admin_email', 'label' => 'E-mail (opcional)', 'type' => 'email', 'value' => $values['admin_email']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'admin_password', 'label' => 'Palavra-passe', 'type' => 'password', 'required' => true, 'hint' => 'Mínimo ' . $minLength . ' caracteres, com letras e números.', 'attrs' => ['autocomplete' => 'new-password']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'admin_password_confirmation', 'label' => 'Confirmar palavra-passe', 'type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password']]); ?>
  </div>

  <button class="btn btn--primary btn--block"<?= $ready ? '' : ' disabled' ?> type="submit">Instalar sistema</button>
</form>
