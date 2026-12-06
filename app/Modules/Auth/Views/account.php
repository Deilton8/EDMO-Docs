<div class="page-head"><h1 class="page-head__title">A minha conta</h1></div>
<div class="grid grid--2">
  <section class="card">
    <h2 class="card__title">Dados</h2>
    <dl class="meta">
      <dt>Nome</dt><dd><?= $this->e($this->user()['name']) ?></dd>
      <dt>Utilizador</dt><dd><?= $this->e($this->user()['username']) ?></dd>
      <?php if (!empty($this->user()['email'])): ?><dt>E-mail</dt><dd><?= $this->e($this->user()['email']) ?></dd><?php endif; ?>
      <dt>Perfil</dt><dd><?= $this->isAdmin() ? 'Administrador' : 'Operador' ?></dd>
    </dl>
  </section>
  <form class="card" method="post" action="<?= $this->route('auth.password') ?>" novalidate data-lock-submit>
    <h2 class="card__title">Alterar palavra-passe</h2>
    <?= $this->csrfField() ?>
    <?php $this->partial('shared::partials/field', ['name' => 'current_password', 'label' => 'Palavra-passe actual', 'type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'password', 'label' => 'Nova palavra-passe', 'type' => 'password', 'required' => true, 'hint' => 'Mínimo ' . $minLength . ' caracteres, com letras e números.', 'attrs' => ['autocomplete' => 'new-password']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'password_confirmation', 'label' => 'Confirmar nova palavra-passe', 'type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password']]); ?>
    <button class="btn btn--primary" type="submit">Guardar palavra-passe</button>
  </form>
</div>
