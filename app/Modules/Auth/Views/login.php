<form class="card auth__card" method="post" action="<?= $this->route('auth.attempt') ?>" novalidate data-lock-submit>
  <h1 class="auth__title">Entrar</h1>
  <p class="auth__lead">Sistema de documentos da empresa.</p>
  <?= $this->csrfField() ?>
  <?php $this->partial('shared::partials/field', ['name' => 'username', 'label' => 'Utilizador', 'value' => $username, 'required' => true, 'attrs' => ['autocomplete' => 'username', 'autofocus' => true, 'autocapitalize' => 'none', 'spellcheck' => 'false']]); ?>
  <?php $this->partial('shared::partials/field', ['name' => 'password', 'label' => 'Palavra-passe', 'type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]); ?>
  <button class="btn btn--primary btn--block" type="submit">Entrar</button>
</form>
