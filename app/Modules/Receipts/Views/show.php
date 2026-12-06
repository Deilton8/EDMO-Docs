<?php
use App\Support\Money;
$cur = $doc['currency'];
$data = $doc['data'];
$phones = trim($doc['party_mobile'] . ($doc['party_mobile'] !== '' && $doc['party_phone'] !== '' ? ' / ' : '') . $doc['party_phone']);
$addressLine = trim($doc['party_address'] . ($doc['party_address'] !== '' && $doc['party_city'] !== '' ? ', ' : '') . $doc['party_city']);
$extraRows = static fn (array $extras): array => array_map(static fn (array $e): array => [$e['label'], $e['value']], $extras);
?>
<?php $this->partial('Documents::partials/toolbar', ['type' => $type, 'doc' => $doc, 'status' => $status, 'via' => $via, 'viaOptions' => $viaOptions]); ?>

<div class="sheet-wrap">
<article class="sheet sheet--receipt" aria-label="Recibo">
  <?php $this->partial('Documents::partials/sheet-watermark', ['status' => $status, 'type' => $type]); ?>
  <header class="sheet__head sheet__head--plain">
    <?php $this->partial('Documents::partials/sheet-company', ['company' => $company]); ?>
  </header>

  <div class="sheet__band">
    <h2 class="sheet__band-title">R E C I B O</h2>
    <p class="sheet__band-number">Nº <?= $this->e($doc['number_label'] ?? '—') ?></p>
  </div>

  <section class="sheet__row">
    <div class="sheet__box">
      <h3 class="sheet__box-title">Recebido de</h3>
      <?php $this->partial('Documents::partials/kv', ['rows' => array_merge([
          ['Empresa', $doc['party_name']], ['NUIT', $doc['party_nuit']], ['Telefone', $phones], ['E-mail', $doc['party_email']], ['Endereço', $addressLine],
      ], $extraRows($data['extra_party'] ?? []))]); ?>
    </div>
    <div class="sheet__box">
      <h3 class="sheet__box-title">Detalhes do recibo</h3>
      <?php $this->partial('Documents::partials/kv', ['rows' => array_merge([
          ['Recibo', (string) ($doc['number_label'] ?? '')], ['Data', $this->date($doc['issue_date'])],
          ['Ref. factura', (string) ($data['invoice_ref'] ?? '')],
          ['Pagamento', trim(($data['payment_method'] ?? '') . (($data['payment_reference'] ?? '') !== '' ? ' — ' . $data['payment_reference'] : ''))],
          ['Emitido por', (string) ($data['issued_by_name'] ?? '')],
      ], $extraRows($data['extra_detail'] ?? []))]); ?>
    </div>
  </section>

  <section class="sheet__amount">
    <div>
      <span class="sheet__label">A quantia de</span>
      <p class="sheet__words"><?= $this->e($data['amount_words'] ?? '') ?></p>
    </div>
<?php if (trim((string) ($data['referente_a'] ?? '')) !== ''): ?>
    <div>
      <span class="sheet__label">Referente a</span>
      <p><?= nl2br($this->e($data['referente_a'])) ?></p>
    </div>
<?php endif; ?>
  </section>

  <table class="sheet__table">
    <thead><tr><th class="c-qty">Item</th><th>Descrição</th><th class="c-qty">Qtd.</th><th class="c-num">Preço unit. (<?= $this->e($cur) ?>)</th><th class="c-num">Total (<?= $this->e($cur) ?>)</th></tr></thead>
    <tbody>
<?php foreach ($items as $i => $item): ?>
      <tr>
        <td class="c-qty"><?= $i + 1 ?></td>
        <td><?= $this->e($item['description']) ?></td>
        <td class="c-qty"><?= $this->e(Money::formatQuantity($item['quantity'])) ?></td>
        <td class="c-num"><?= $this->money($item['unit_price']) ?></td>
        <td class="c-num"><?= $this->money($item['line_total']) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>

  <section class="sheet__row sheet__row--totals">
    <div></div>
    <div class="sheet__totals">
      <div><span>SUB</span><span><?= $this->money($doc['subtotal']) ?></span></div>
      <div><span>IVA (<?= $this->e(Money::formatRate((int) $doc['vat_rate_bp'])) ?>%)</span><span><?= $this->money($doc['vat_amount']) ?></span></div>
      <div class="sheet__grand"><span>TOTAL RECEBIDO <?= $this->e($cur) ?></span><span><?= $this->money($doc['total']) ?></span></div>
    </div>
  </section>

<?php if (trim((string) ($data['confirmation_note'] ?? '')) !== ''): ?>
  <p class="sheet__note"><?= nl2br($this->e($data['confirmation_note'])) ?></p>
<?php endif; ?>

  <section class="sheet__signatures">
    <div><span class="sheet__sign-line"></span><p>Recebi</p></div>
    <div><span class="sheet__sign-box"></span><p>Carimbo da empresa</p></div>
  </section>

  <?php $this->partial('Documents::partials/sheet-footer', ['company' => $company, 'legal' => false]); ?>
</article>
</div>

<?php if (!empty($invoice)): ?>
<p class="muted no-print">Factura associada: <a href="<?= $this->route('invoices.show', ['id' => $invoice['id']]) ?>"><?= $this->e($invoice['number_label']) ?></a></p>
<?php endif; ?>
