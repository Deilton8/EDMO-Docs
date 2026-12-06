<?php $action = $doc === null ? $this->route('invoices.store') : $this->route('invoices.update', ['id' => $doc['id']]); ?>
<div class="page-head">
  <h1 class="page-head__title"><?= $this->e($title) ?></h1>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= $this->route('invoices.index') ?>"><?= $this->icon('back') ?> Voltar</a></div>
</div>

<form method="post" action="<?= $action ?>" class="doc-form" novalidate data-doc-form data-lock-submit data-currency="<?= $this->e($settings['currency']) ?>">
  <?= $this->csrfField() ?>
  <div class="doc-form__grid">
    <div class="doc-form__main">
      <?php $this->partial('Documents::partials/party', ['values' => $values, 'title' => 'Cliente']); ?>
      <?php $this->partial('Documents::partials/items', ['values' => $values, 'withPrice' => true, 'withUnit' => false, 'descLabel' => 'Designação']); ?>
      <section class="card">
        <?php $this->partial('shared::partials/field', ['name' => 'notes', 'label' => 'Observações (aparecem na factura)', 'type' => 'textarea', 'rows' => 3, 'value' => $values['notes'], 'attrs' => ['maxlength' => 2000]]); ?>
      </section>
    </div>

    <aside class="doc-form__side">
      <section class="card">
        <h2 class="card__title">Documento</h2>
        <?php $this->partial('shared::partials/field', ['name' => 'issue_date', 'label' => 'Data da factura', 'type' => 'date', 'value' => $values['issue_date'], 'required' => true]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'due_date', 'label' => 'Vencimento', 'type' => 'date', 'value' => $values['due_date']]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'payment_terms', 'label' => 'Condições de pagamento', 'value' => $values['payment_terms'], 'attrs' => ['maxlength' => 120, 'placeholder' => 'Ex.: 30 dias, transferência']]); ?>
      </section>

      <section class="card summary" aria-labelledby="sum-title">
        <h2 class="card__title" id="sum-title">Totais</h2>
        <dl class="summary__list">
          <div class="summary__row"><dt>Subtotal</dt><dd><output data-out="subtotal">0,00</output></dd></div>
          <div class="summary__row summary__row--input">
            <dt><label for="f-discount-commercial">Desconto comercial</label></dt>
            <dd><input id="f-discount-commercial" name="discount_commercial" value="<?= $this->e($values['discount_commercial']) ?>" class="num<?= $this->hasError('discount_commercial') ? ' is-invalid' : '' ?>" inputmode="decimal" data-discount></dd>
          </div>
<?php if ($this->error('discount_commercial')): ?><p class="field__error"><?= $this->e($this->error('discount_commercial')) ?></p><?php endif; ?>
          <div class="summary__row summary__row--input">
            <dt><label for="f-discount-financial">Desconto financeiro</label></dt>
            <dd><input id="f-discount-financial" name="discount_financial" value="<?= $this->e($values['discount_financial']) ?>" class="num<?= $this->hasError('discount_financial') ? ' is-invalid' : '' ?>" inputmode="decimal" data-discount></dd>
          </div>
<?php if ($this->error('discount_financial')): ?><p class="field__error"><?= $this->e($this->error('discount_financial')) ?></p><?php endif; ?>
          <div class="summary__row"><dt>Base de incidência</dt><dd><output data-out="base">0,00</output></dd></div>
          <div class="summary__row summary__row--input">
            <dt><label for="f-vat-rate">IVA (%)</label></dt>
            <dd><input id="f-vat-rate" name="vat_rate" value="<?= $this->e($values['vat_rate']) ?>" class="num<?= $this->hasError('vat_rate') ? ' is-invalid' : '' ?>" inputmode="decimal" data-vat-rate></dd>
          </div>
<?php if ($this->error('vat_rate')): ?><p class="field__error"><?= $this->e($this->error('vat_rate')) ?></p><?php endif; ?>
          <div class="summary__row"><dt>Valor do IVA</dt><dd><output data-out="vat">0,00</output></dd></div>
          <div class="summary__row summary__row--total"><dt>Total (<?= $this->e($settings['currency']) ?>)</dt><dd><output data-out="total">0,00</output></dd></div>
        </dl>
      </section>
    </aside>
  </div>
  <?php $this->partial('Documents::partials/form-actions', ['type' => $type, 'doc' => $doc]); ?>
</form>
