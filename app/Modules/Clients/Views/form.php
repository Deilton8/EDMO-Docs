<?php $action = $client === null ? $this->route('clients.store') : $this->route('clients.update', ['id' => $client['id']]); ?>
<div class="page-head">
  <h1 class="page-head__title"><?= $this->e($title) ?></h1>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= $this->route('clients.index') ?>"><?= $this->icon('back') ?> Voltar</a></div>
</div>
<form class="card" method="post" action="<?= $action ?>" novalidate data-lock-submit>
  <?= $this->csrfField() ?>
  <div class="grid grid--2">
    <?php $this->partial('shared::partials/field', ['name' => 'name', 'label' => 'Nome / Empresa', 'value' => $values['name'], 'required' => true, 'class' => 'field--span-2']); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'nuit', 'label' => 'NUIT', 'value' => $values['nuit'], 'attrs' => ['inputmode' => 'numeric']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'email', 'label' => 'E-mail', 'type' => 'email', 'value' => $values['email']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'address', 'label' => 'Endereço', 'value' => $values['address']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'city', 'label' => 'Cidade', 'value' => $values['city']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'mobile', 'label' => 'Telemóvel', 'value' => $values['mobile'], 'type' => 'tel']); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'phone', 'label' => 'Telefone', 'value' => $values['phone'], 'type' => 'tel']); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'notes', 'label' => 'Notas internas', 'type' => 'textarea', 'value' => $values['notes'], 'class' => 'field--span-2', 'rows' => 2]); ?>
  </div>
  <div class="form-actions">
    <button class="btn btn--primary" type="submit">Guardar cliente</button>
    <a class="btn btn--ghost" href="<?= $this->route('clients.index') ?>">Cancelar</a>
  </div>
</form>

<?php if ($client !== null): ?>
<form class="card card--danger" method="post" action="<?= $this->route('clients.destroy', ['id' => $client['id']]) ?>"
      data-confirm="Eliminar o cliente “<?= $this->e($client['name']) ?>”? Os <?= (int) ($documents ?? 0) ?> documento(s) associados mantêm os dados que tinham. Esta acção não pode ser desfeita.">
  <?= $this->csrfField() ?>
  <h2 class="card__title">Zona de perigo</h2>
  <p class="muted">Eliminar remove o cliente da lista. Os documentos já criados não são alterados.</p>
  <button class="btn btn--danger" type="submit"><?= $this->icon('trash') ?> Eliminar cliente</button>
</form>
<?php endif; ?>
