<?php
use App\Modules\Receipts\Services\ReceiptHandler;
$action = $doc === null ? $this->route('receipts.store') : $this->route('receipts.update', ['id' => $doc['id']]);
$invoiceOptions = ['' => 'Sem factura associada'];
foreach ($invoices as $inv) {
    $invoiceOptions[$inv['id']] = $inv['number_label'] . ' — ' . $inv['party_name'] . ' — ' . $this->money($inv['total']) . ' ' . $settings['currency'];
}
$methods = array_combine(ReceiptHandler::PAYMENT_METHODS, ReceiptHandler::PAYMENT_METHODS);
?>
<div class="page-head">
  <h1 class="page-head__title"><?= $this->e($title) ?></h1>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= $this->route('receipts.index') ?>"><?= $this->icon('back') ?> Voltar</a></div>
</div>

<form method="post" action="<?= $action ?>" class="doc-form" novalidate data-doc-form data-lock-submit data-currency="<?= $this->e($settings['currency']) ?>">
  <?= $this->csrfField() ?>
  <div class="doc-form__grid">
    <div class="doc-form__main">
      <?php $this->partial('Documents::partials/party', ['values' => $values, 'title' => 'Recebido de', 'nameLabel' => 'Empresa / Nome']); ?>
      <section class="card">
        <?php $this->partial('Documents::partials/extras', ['values' => $values, 'prefix' => 'extra_party', 'title' => 'Campos adicionais de “Recebido de”']); ?>
      </section>
      <?php $this->partial('Documents::partials/items', ['values' => $values, 'withPrice' => true, 'withUnit' => false, 'descLabel' => 'Descrição']); ?>
      <section class="card">
        <?php $this->partial('shared::partials/field', ['name' => 'referente_a', 'label' => 'Referente a', 'type' => 'textarea', 'rows' => 2, 'value' => $values['referente_a'], 'attrs' => ['maxlength' => 500, 'placeholder' => 'Ex.: Pagamento da factura Nº 12/2026']]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'confirmation_note', 'label' => 'Nota de confirmação', 'type' => 'textarea', 'rows' => 2, 'value' => $values['confirmation_note'], 'attrs' => ['maxlength' => 500]]); ?>
      </section>
    </div>

    <aside class="doc-form__side">
      <section class="card">
        <h2 class="card__title">Detalhes do recibo</h2>
        <?php $this->partial('shared::partials/field', ['name' => 'issue_date', 'label' => 'Data', 'type' => 'date', 'value' => $values['issue_date'], 'required' => true]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'related_id', 'label' => 'Factura associada', 'type' => 'select', 'value' => $values['related_id'], 'options' => $invoiceOptions, 'hint' => 'Permite marcar a factura como paga.']); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'invoice_ref', 'label' => 'Ou referência manual', 'value' => $values['invoice_ref'], 'attrs' => ['maxlength' => 60, 'placeholder' => 'Ex.: PHC 123/2026']]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'payment_method', 'label' => 'Forma de pagamento', 'type' => 'select', 'value' => $values['payment_method'], 'options' => $methods]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'payment_reference', 'label' => 'Referência do pagamento', 'value' => $values['payment_reference'], 'attrs' => ['maxlength' => 120, 'placeholder' => 'Nº da transferência, cheque…']]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'issued_by_name', 'label' => 'Emitido por', 'value' => $values['issued_by_name'], 'attrs' => ['maxlength' => 120]]); ?>
        <?php $this->partial('Documents::partials/extras', ['values' => $values, 'prefix' => 'extra_detail', 'title' => 'Campos adicionais']); ?>
      </section>

      <section class="card summary" aria-labelledby="sum-title">
        <h2 class="card__title" id="sum-title">Totais</h2>
        <dl class="summary__list">
          <div class="summary__row"><dt>Subtotal</dt><dd><output data-out="subtotal">0,00</output></dd></div>
          <div class="summary__row summary__row--input">
            <dt><label for="f-vat-rate">IVA (%)</label></dt>
            <dd><input id="f-vat-rate" name="vat_rate" value="<?= $this->e($values['vat_rate']) ?>" class="num<?= $this->hasError('vat_rate') ? ' is-invalid' : '' ?>" inputmode="decimal" data-vat-rate></dd>
          </div>
<?php if ($this->error('vat_rate')): ?><p class="field__error"><?= $this->e($this->error('vat_rate')) ?></p><?php endif; ?>
          <div class="summary__row"><dt>Valor do IVA</dt><dd><output data-out="vat">0,00</output></dd></div>
          <div class="summary__row summary__row--total"><dt>Total recebido (<?= $this->e($settings['currency']) ?>)</dt><dd><output data-out="total">0,00</output></dd></div>
        </dl>
        <p class="words" aria-live="polite"><span class="words__label">Por extenso</span> <span data-words data-url="<?= $this->url('/recibos/extenso') ?>">—</span></p>
      </section>
    </aside>
  </div>
  <?php $this->partial('Documents::partials/form-actions', ['type' => $type, 'doc' => $doc]); ?>
</form>
