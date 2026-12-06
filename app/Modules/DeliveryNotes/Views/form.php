<?php
$action = $doc === null ? $this->route('deliveries.store') : $this->route('deliveries.update', ['id' => $doc['id']]);
$invoiceOptions = ['' => 'Sem factura associada'];
foreach ($invoices as $inv) {
    $invoiceOptions[$inv['id']] = $inv['number_label'] . ' — ' . $inv['party_name'];
}
?>
<div class="page-head">
  <h1 class="page-head__title"><?= $this->e($title) ?></h1>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= $this->route('deliveries.index') ?>"><?= $this->icon('back') ?> Voltar</a></div>
</div>

<form method="post" action="<?= $action ?>" class="doc-form" novalidate data-doc-form data-lock-submit>
  <?= $this->csrfField() ?>
  <div class="doc-form__grid">
    <div class="doc-form__main">
      <?php $this->partial('Documents::partials/party', ['values' => $values, 'title' => 'Cliente', 'nameLabel' => 'Nome da empresa']); ?>
      <section class="card">
        <?php $this->partial('shared::partials/field', ['name' => 'po_number', 'label' => 'Nr. PO (ordem de compra do cliente)', 'value' => $values['po_number'], 'attrs' => ['maxlength' => 60]]); ?>
        <?php $this->partial('Documents::partials/extras', ['values' => $values, 'prefix' => 'extra_party', 'title' => 'Campos adicionais do cliente']); ?>
      </section>
      <?php $this->partial('Documents::partials/items', ['values' => $values, 'withPrice' => false, 'withUnit' => true, 'descLabel' => 'Descrição']); ?>
      <section class="card">
        <?php $this->partial('shared::partials/field', ['name' => 'notice_text', 'label' => 'Nota de aviso (aparece no documento)', 'type' => 'textarea', 'rows' => 3, 'value' => $values['notice_text'], 'attrs' => ['maxlength' => 600]]); ?>
      </section>
    </div>

    <aside class="doc-form__side">
      <section class="card">
        <h2 class="card__title">Detalhes da entrega</h2>
        <?php $this->partial('shared::partials/field', ['name' => 'issue_date', 'label' => 'Data da entrega', 'type' => 'date', 'value' => $values['issue_date'], 'required' => true]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'delivery_place', 'label' => 'Local de entrega', 'value' => $values['delivery_place'], 'attrs' => ['maxlength' => 255]]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'delivered_by', 'label' => 'Entregue por', 'value' => $values['delivered_by'], 'attrs' => ['maxlength' => 120]]); ?>
        <?php $this->partial('shared::partials/field', ['name' => 'related_id', 'label' => 'Factura associada', 'type' => 'select', 'value' => $values['related_id'], 'options' => $invoiceOptions]); ?>
        <?php $this->partial('Documents::partials/extras', ['values' => $values, 'prefix' => 'extra_detail', 'title' => 'Campos adicionais']); ?>
      </section>
    </aside>
  </div>
  <?php $this->partial('Documents::partials/form-actions', ['type' => $type, 'doc' => $doc]); ?>
</form>
