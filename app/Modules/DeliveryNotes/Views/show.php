<?php
use App\Support\Money;
$data = $doc['data'];
$phones = trim($doc['party_mobile'] . ($doc['party_mobile'] !== '' && $doc['party_phone'] !== '' ? ' / ' : '') . $doc['party_phone']);
$addressLine = trim($doc['party_address'] . ($doc['party_address'] !== '' && $doc['party_city'] !== '' ? ', ' : '') . $doc['party_city']);
$extraRows = static fn (array $extras): array => array_map(static fn (array $e): array => [$e['label'], $e['value']], $extras);
?>
<?php $this->partial('Documents::partials/toolbar', ['type' => $type, 'doc' => $doc, 'status' => $status, 'via' => $via, 'viaOptions' => $viaOptions]); ?>

<div class="sheet-wrap">
<article class="sheet sheet--delivery" aria-label="Nota de entrega">
  <?php $this->partial('Documents::partials/sheet-watermark', ['status' => $status, 'type' => $type]); ?>
  <header class="sheet__head sheet__head--plain">
    <?php $this->partial('Documents::partials/sheet-company', ['company' => $company]); ?>
  </header>

  <div class="sheet__band">
    <h2 class="sheet__band-title">NOTA DE ENTREGA</h2>
    <p class="sheet__band-number">Nº <?= $this->e($doc['number_label'] ?? '—') ?></p>
  </div>

  <section class="sheet__row">
    <div class="sheet__box">
      <h3 class="sheet__box-title">Cliente</h3>
      <?php $this->partial('Documents::partials/kv', ['rows' => array_merge([
          ['Nome da empresa', $doc['party_name']], ['NUIT', $doc['party_nuit']], ['Nr. PO', (string) ($data['po_number'] ?? '')],
          ['Telefone', $phones], ['E-mail', $doc['party_email']], ['Endereço', $addressLine],
      ], $extraRows($data['extra_party'] ?? []))]); ?>
    </div>
    <div class="sheet__box">
      <h3 class="sheet__box-title">Detalhes da entrega</h3>
      <?php $this->partial('Documents::partials/kv', ['rows' => array_merge([
          ['Nota Nº', (string) ($doc['number_label'] ?? '')], ['Data', $this->date($doc['issue_date'])],
          ['Local', (string) ($data['delivery_place'] ?? '')], ['Por', (string) ($data['delivered_by'] ?? '')],
          ['Ref. factura', (string) ($data['invoice_ref'] ?? '')],
      ], $extraRows($data['extra_detail'] ?? []))]); ?>
    </div>
  </section>

  <table class="sheet__table">
    <thead><tr><th class="c-qty">Item</th><th class="c-qty">Qtd.</th><th>Descrição</th></tr></thead>
    <tbody>
<?php foreach ($items as $i => $item): ?>
      <tr>
        <td class="c-qty"><?= $i + 1 ?></td>
        <td class="c-qty"><?= $this->e(Money::formatQuantity($item['quantity'])) ?><?= $item['unit'] !== '' ? ' ' . $this->e($item['unit']) : '' ?></td>
        <td><?= $this->e($item['description']) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>

<?php if (trim((string) ($data['notice_text'] ?? '')) !== ''): ?>
  <p class="sheet__note"><?= nl2br($this->e($data['notice_text'])) ?></p>
<?php endif; ?>

  <section class="sheet__signatures sheet__signatures--three">
    <div><span class="sheet__sign-line"></span><p>Entreguei</p></div>
    <div><span class="sheet__sign-line"></span><p>Recebi</p></div>
    <div><span class="sheet__sign-box"></span><p>Carimbo do cliente</p></div>
  </section>

  <?php $this->partial('Documents::partials/sheet-footer', ['company' => $company, 'legal' => false]); ?>
</article>
</div>

<?php if (!empty($invoice)): ?>
<p class="muted no-print">Factura associada: <a href="<?= $this->route('invoices.show', ['id' => $invoice['id']]) ?>"><?= $this->e($invoice['number_label']) ?></a></p>
<?php endif; ?>
