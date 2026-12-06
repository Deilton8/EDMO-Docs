<?php $action = $user === null ? $this->route('users.store') : $this->route('users.update', ['id' => $user['id']]); ?>
<div class="page-head">
  <h1 class="page-head__title"><?= $this->e($title) ?></h1>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= $this->route('users.index') ?>"><?= $this->icon('back') ?> Voltar</a></div>
</div>
<form class="card form-narrow" method="post" action="<?= $action ?>" novalidate data-lock-submit>
  <?= $this->csrfField() ?>
  <?php $this->partial('shared::partials/field', ['name' => 'name', 'label' => 'Nome', 'value' => $values['name'], 'required' => true]); ?>
  <?php $this->partial('shared::partials/field', ['name' => 'username', 'label' => 'Nome de utilizador (para entrar)', 'value' => $values['username'], 'required' => true, 'hint' => '3 a 30 caracteres: letras minúsculas, números, ponto, hífen ou sublinhado. Ex.: maria.silva', 'attrs' => ['autocapitalize' => 'none', 'spellcheck' => 'false', 'maxlength' => 30, 'autocomplete' => 'off']]); ?>
  <?php $this->partial('shared::partials/field', ['name' => 'email', 'label' => 'E-mail (opcional)', 'type' => 'email', 'value' => $values['email'], 'attrs' => ['maxlength' => 190]]); ?>
  <?php $this->partial('shared::partials/field', ['name' => 'role', 'label' => 'Perfil', 'type' => 'select', 'value' => $values['role'], 'options' => ['operator' => 'Operador — cria e emite documentos', 'admin' => 'Administrador — também anula documentos e gere o sistema']]); ?>
  <?php $this->partial('shared::partials/field', [
      'name' => 'password', 'label' => $user === null ? 'Palavra-passe' : 'Nova palavra-passe (opcional)', 'type' => 'password',
      'required' => $user === null, 'hint' => ($user === null ? '' : 'Deixe em branco para manter a actual. ') . 'Mínimo ' . $minLength . ' caracteres, com letras e números.',
      'attrs' => ['autocomplete' => 'new-password'],
  ]); ?>
  <label class="check"><input type="checkbox" name="is_active" value="1"<?= !empty($values['is_active']) ? ' checked' : '' ?>> Utilizador activo</label>
  <div class="form-actions">
    <button class="btn btn--primary" type="submit">Guardar</button>
    <a class="btn btn--ghost" href="<?= $this->route('users.index') ?>">Cancelar</a>
  </div>
</form>
