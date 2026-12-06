<?php
/** Dados do cliente + pesquisa de clientes guardados. Parâmetros: values, title, nameLabel */
$title = $title ?? 'Cliente';
?>
<section class="card" data-party>
  <h2 class="card__title"><?= $this->icon('users', 18) ?> <?= $this->e($title) ?></h2>

  <div class="field search-field">
    <label class="field__label" for="client-search">Procurar nos clientes guardados</label>
    <input type="search" id="client-search" autocomplete="off" placeholder="Escreva o nome ou o NUIT…"
           data-client-search data-url="<?= $this->route('clients.suggest') ?>" aria-controls="client-results" aria-autocomplete="list">
    <ul class="suggestions" id="client-results" role="listbox" hidden></ul>
  </div>
  <input type="hidden" name="client_id" value="<?= $this->e($values['client_id']) ?>" data-client-id>

  <div class="grid grid--2">
    <?php $this->partial('shared::partials/field', ['name' => 'party_name', 'label' => $nameLabel ?? 'Nome / Empresa', 'value' => $values['party_name'], 'required' => true, 'class' => 'field--span-2', 'attrs' => ['maxlength' => 190, 'autocomplete' => 'off']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'party_nuit', 'label' => 'NUIT', 'value' => $values['party_nuit'], 'attrs' => ['maxlength' => 30, 'inputmode' => 'numeric']]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'party_email', 'label' => 'E-mail', 'type' => 'email', 'value' => $values['party_email'], 'attrs' => ['maxlength' => 190]]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'party_address', 'label' => 'Endereço', 'value' => $values['party_address'], 'attrs' => ['maxlength' => 255]]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'party_city', 'label' => 'Cidade', 'value' => $values['party_city'], 'attrs' => ['maxlength' => 100]]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'party_mobile', 'label' => 'Telemóvel', 'type' => 'tel', 'value' => $values['party_mobile'], 'attrs' => ['maxlength' => 40]]); ?>
    <?php $this->partial('shared::partials/field', ['name' => 'party_phone', 'label' => 'Telefone', 'type' => 'tel', 'value' => $values['party_phone'], 'attrs' => ['maxlength' => 40]]); ?>
  </div>
  <label class="check" data-save-client<?= $values['client_id'] !== '' && $values['client_id'] !== null ? ' hidden' : '' ?>>
    <input type="checkbox" name="save_client" value="1"<?= !empty($values['save_client']) ? ' checked' : '' ?>> Guardar este cliente na lista de clientes
  </label>
</section>
