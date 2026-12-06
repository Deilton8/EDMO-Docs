<?php
use App\Modules\Documents\Enums\DocumentStatus;
$cur = $doc['currency'];
$party = $doc;
$phones = trim($doc['party_mobile'] . ($doc['party_mobile'] !== '' && $doc['party_phone'] !== '' ? ' / ' : '') . $doc['party_phone']);
$addressLine = trim($doc['party_address'] . ($doc['party_address'] !== '' && $doc['party_city'] !== '' ? ', ' : '') . $doc['party_city']);
?>
<?php $this->partial('Documents::partials/toolbar', ['type' => $type, 'doc' => $doc, 'status' => $status, 'via' => $via, 'viaOptions' => $viaOptions, 'paid' => $paid]); ?>

<div class="sheet-wrap">
<article class="sheet sheet--invoice" aria-label="Factura">
  <?php $this->partial('Documents::partials/sheet-watermark', ['status' => $status, 'type' => $type]); ?>

  <header class="sheet__head">
    <?php $this->partial('Documents::partials/sheet-company', ['company' => $company]); ?>
    <div class="sheet__title-box">
      <h2 class="sheet__title">FACTURA</h2>
      <p class="sheet__number">Nº <?= $this->e($doc['number_label'] ?? '—') ?></p>
      <p class="sheet__via"><?= $this->e($via) ?></p>
    </div>
  </header>

  <section class="sheet__row">
    <div class="sheet__box">
      <h3 class="sheet__box-title">Cliente</h3>
      <p class="sheet__strong"><?= $this->e($doc['party_name'] ?: '—') ?></p>
      <?php $this->partial('Documents::partials/kv', ['rows' => [
          ['NUIT', $doc['party_nuit']], ['Endereço', $addressLine], ['Telefone', $phones], ['E-mail', $doc['party_email']],
      ]]); ?>
    </div>
    <div class="sheet__box">
      <h3 class="sheet__box-title">Dados da factura</h3>
      <?php $this->partial('Documents::partials/kv', ['rows' => [
          ['Data', $this->date($doc['issue_date'])],
          ['Vencimento', $this->date($doc['due_date'])],
          ['Pagamento', (string) ($doc['data']['payment_terms'] ?? '')],
          ['Moeda', $cur],
      ]]); ?>
    </div>
  </section>

  <table class="sheet__table">
    <thead>
      <tr><th class="c-qty">Quant.</th><th>Designação</th><th class="c-num">Preço unit. (<?= $this->e($cur) ?>)</th><th class="c-num">Total (<?= $this->e($cur) ?>)</th></tr>
    </thead>
    <tbody>
<?php foreach ($items as $item): ?>
      <tr>
        <td class="c-qty"><?= $this->e(\App\Support\Money::formatQuantity($item['quantity'])) ?></td>
        <td><?= $this->e($item['description']) ?></td>
        <td class="c-num"><?= $this->money($item['unit_price']) ?></td>
        <td class="c-num"><?= $this->money($item['line_total']) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>

  <section class="sheet__row sheet__row--totals">
    <div class="sheet__box sheet__box--vat">
      <h3 class="sheet__box-title">Resumo de IVA</h3>
      <table class="sheet__mini">
        <thead><tr><th>Taxa</th><th class="c-num">Incidência</th><th class="c-num">IVA</th></tr></thead>
        <tbody><tr><td><?= $this->e(\App\Support\Money::formatRate((int) $doc['vat_rate_bp'])) ?>%</td><td class="c-num"><?= $this->money($doc['tax_base']) ?></td><td class="c-num"><?= $this->money($doc['vat_amount']) ?></td></tr></tbody>
      </table>
    </div>
    <div class="sheet__totals">
      <div><span>Subtotal</span><span><?= $this->money($doc['subtotal']) ?></span></div>
<?php if ($doc['discount_commercial'] > 0): ?><div><span>Desconto comercial</span><span>− <?= $this->money($doc['discount_commercial']) ?></span></div><?php endif; ?>
<?php if ($doc['discount_financial'] > 0): ?><div><span>Desconto financeiro</span><span>− <?= $this->money($doc['discount_financial']) ?></span></div><?php endif; ?>
      <div><span>Base de incidência</span><span><?= $this->money($doc['tax_base']) ?></span></div>
      <div><span>IVA (<?= $this->e(\App\Support\Money::formatRate((int) $doc['vat_rate_bp'])) ?>%)</span><span><?= $this->money($doc['vat_amount']) ?></span></div>
      <div class="sheet__grand"><span>TOTAL <?= $this->e($cur) ?></span><span><?= $this->money($doc['total']) ?></span></div>
    </div>
  </section>

<?php if (trim((string) $doc['notes']) !== ''): ?>
  <section class="sheet__notes">
    <h3 class="sheet__box-title">Observações</h3>
    <p><?= nl2br($this->e($doc['notes'])) ?></p>
  </section>
<?php endif; ?>

<?php if ($banks !== []): ?>
  <section class="sheet__banks">
    <h3 class="sheet__box-title">Dados bancários</h3>
    <table class="sheet__mini">
      <thead><tr><th>Banco</th><th>Titular</th><th>Nº de conta</th><th>NIB</th></tr></thead>
      <tbody>
<?php foreach ($banks as $bank): ?>
        <tr><td><?= $this->e($bank['name']) ?></td><td><?= $this->e($bank['holder']) ?></td><td><?= $this->e($bank['account']) ?></td><td><?= $this->e($bank['nib']) ?></td></tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </section>
<?php endif; ?>

  <?php $this->partial('Documents::partials/sheet-footer', ['company' => $company, 'legal' => true]); ?>
</article>
</div>

<?php if ($receipts !== [] || $deliveries !== []): ?>
<section class="card no-print linked">
  <h2 class="card__title">Documentos associados</h2>
  <ul class="linked__list">
<?php foreach ($receipts as $r): ?>
    <li><?= $this->icon('receipt', 16) ?> <a href="<?= $this->route('receipts.show', ['id' => $r['id']]) ?>">Recibo <?= $this->e($r['number_label'] ?? '(rascunho)') ?></a> — <?= $this->money($r['total']) ?> <?= $this->e($cur) ?> (<?= $r['status'] === 'issued' ? 'emitido' : ($r['status'] === 'draft' ? 'rascunho' : 'anulado') ?>)</li>
<?php endforeach; ?>
<?php foreach ($deliveries as $n): ?>
    <li><?= $this->icon('delivery', 16) ?> <a href="<?= $this->route('deliveries.show', ['id' => $n['id']]) ?>">Nota de entrega <?= $this->e($n['number_label'] ?? '(rascunho)') ?></a></li>
<?php endforeach; ?>
  </ul>
<?php if ($status === DocumentStatus::Issued): ?>
  <p class="muted">Já recebido: <strong><?= $this->money($paid) ?> <?= $this->e($cur) ?></strong> de <?= $this->money($doc['total']) ?> <?= $this->e($cur) ?>.</p>
<?php endif; ?>
</section>
<?php endif; ?>
