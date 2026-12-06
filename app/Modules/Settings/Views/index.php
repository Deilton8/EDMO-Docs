<div class="page-head"><h1 class="page-head__title">Definições</h1></div>

<form method="post" action="<?= $this->route('settings.update') ?>" enctype="multipart/form-data" novalidate data-lock-submit class="stack">
  <?= $this->csrfField() ?>

  <section class="card">
    <h2 class="card__title">Dados da empresa</h2>
    <p class="muted">Aparecem no cabeçalho de todos os documentos.</p>
    <div class="grid grid--2">
      <?php $this->partial('shared::partials/field', ['name' => 'company_name', 'label' => 'Nome da empresa', 'value' => $values['company_name'], 'required' => true, 'class' => 'field--span-2']); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'company_address', 'label' => 'Morada', 'value' => $values['company_address'], 'class' => 'field--span-2']); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'company_phone', 'label' => 'Telefones', 'value' => $values['company_phone']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'company_email', 'label' => 'E-mail', 'type' => 'email', 'value' => $values['company_email']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'company_website', 'label' => 'Website', 'value' => $values['company_website']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'company_nuit', 'label' => 'NUIT', 'value' => $values['company_nuit']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'company_alvara', 'label' => 'Alvará Nº', 'value' => $values['company_alvara']]); ?>
      <div class="field">
        <label class="field__label" for="f-logo">Logótipo</label>
        <div class="logo-field">
          <img src="<?= $this->route('media.logo') ?>?t=<?= time() ?>" alt="Logótipo actual" height="48">
          <input type="file" id="f-logo" name="logo" accept="image/png,image/jpeg"<?= $this->hasError('logo') ? ' class="is-invalid"' : '' ?>>
        </div>
        <p class="field__hint">PNG ou JPEG, até 1 MB. Deixe vazio para manter o actual.</p>
        <?php if ($this->error('logo')): ?><p class="field__error"><?= $this->e($this->error('logo')) ?></p><?php endif; ?>
      </div>
    </div>
  </section>

  <section class="card">
    <h2 class="card__title">Documentos</h2>
    <div class="grid grid--4">
      <?php $this->partial('shared::partials/field', ['name' => 'currency', 'label' => 'Moeda (símbolo)', 'value' => $values['currency'], 'required' => true, 'hint' => 'Ex.: MT']); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'vat_rate', 'label' => 'IVA por defeito (%)', 'value' => $values['vat_rate'], 'required' => true, 'attrs' => ['inputmode' => 'decimal']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'due_days', 'label' => 'Vencimento (dias)', 'value' => $values['due_days'], 'required' => true, 'attrs' => ['inputmode' => 'numeric']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'number_padding', 'label' => 'Dígitos do número', 'value' => $values['number_padding'], 'required' => true, 'hint' => 'Recibos e notas: 5 → 00001']); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'receipt_prefix', 'label' => 'Prefixo dos recibos', 'value' => $values['receipt_prefix']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'delivery_prefix', 'label' => 'Prefixo das notas de entrega', 'value' => $values['delivery_prefix']]); ?>
    </div>
    <div class="grid grid--2">
      <?php $this->partial('shared::partials/field', ['name' => 'receipt_note', 'label' => 'Nota de confirmação (recibos)', 'type' => 'textarea', 'rows' => 2, 'value' => $values['receipt_note']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'delivery_note', 'label' => 'Nota de aviso (notas de entrega)', 'type' => 'textarea', 'rows' => 2, 'value' => $values['delivery_note']]); ?>
    </div>
  </section>

  <section class="card">
    <h2 class="card__title">Numeração</h2>
    <p class="muted">Os números são atribuídos automaticamente ao <strong>emitir</strong>. Se já emitiu documentos noutro sistema, defina aqui o próximo número a usar. Nunca pode ser inferior ao último emitido.</p>
    <div class="grid grid--3">
      <?php $this->partial('shared::partials/field', ['name' => 'next_invoice', 'label' => 'Próxima factura (' . $year . ')', 'value' => $values['next_invoice'] ?? $next['invoice'], 'attrs' => ['inputmode' => 'numeric']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'next_receipt', 'label' => 'Próximo recibo', 'value' => $values['next_receipt'] ?? $next['receipt'], 'attrs' => ['inputmode' => 'numeric']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'next_delivery', 'label' => 'Próxima nota de entrega', 'value' => $values['next_delivery'] ?? $next['delivery'], 'attrs' => ['inputmode' => 'numeric']]); ?>
    </div>
  </section>

  <section class="card" data-repeater>
    <h2 class="card__title">Dados bancários</h2>
    <p class="muted">Aparecem no fim das facturas. Deixe o nome do banco vazio para remover uma linha.</p>
    <div data-repeater-rows class="stack stack--tight">
<?php foreach ($banks as $bank): ?>
      <div class="repeater-row repeater-row--bank" data-repeater-row>
        <input name="bank_name[]" value="<?= $this->e($bank['name']) ?>" placeholder="Banco" aria-label="Banco">
        <input name="bank_holder[]" value="<?= $this->e($bank['holder']) ?>" placeholder="Titular" aria-label="Titular">
        <input name="bank_account[]" value="<?= $this->e($bank['account']) ?>" placeholder="Nº de conta" aria-label="Número de conta">
        <input name="bank_nib[]" value="<?= $this->e($bank['nib']) ?>" placeholder="NIB" aria-label="NIB">
        <button type="button" class="btn btn--icon" data-repeater-remove aria-label="Remover banco"><?= $this->icon('x', 16) ?></button>
      </div>
<?php endforeach; ?>
    </div>
    <template data-repeater-template>
      <div class="repeater-row repeater-row--bank" data-repeater-row>
        <input name="bank_name[]" placeholder="Banco" aria-label="Banco">
        <input name="bank_holder[]" placeholder="Titular" aria-label="Titular">
        <input name="bank_account[]" placeholder="Nº de conta" aria-label="Número de conta">
        <input name="bank_nib[]" placeholder="NIB" aria-label="NIB">
        <button type="button" class="btn btn--icon" data-repeater-remove aria-label="Remover banco"><?= $this->icon('x', 16) ?></button>
      </div>
    </template>
    <button type="button" class="btn btn--ghost btn--sm" data-repeater-add><?= $this->icon('plus', 16) ?> Adicionar banco</button>
  </section>

  <section class="card">
    <h2 class="card__title">Rodapé legal das facturas</h2>
    <div class="alert alert--warning alert--static" role="note">
      <span><strong>Atenção:</strong> a menção “Documento Processado por Computador” está associada à autorização da Autoridade Tributária ao software de facturação em uso. Antes de emitir facturas fiscais a partir deste sistema, confirme com a AT o texto e o software a mencionar.</span>
    </div>
    <div class="grid grid--2">
      <?php $this->partial('shared::partials/field', ['name' => 'legal_line1', 'label' => 'Linha 1', 'value' => $values['legal_line1']]); ?>
      <?php $this->partial('shared::partials/field', ['name' => 'legal_line2', 'label' => 'Linha 2', 'value' => $values['legal_line2']]); ?>
    </div>
  </section>

  <div class="form-actions form-actions--sticky">
    <button class="btn btn--primary" type="submit">Guardar definições</button>
  </div>
</form>
