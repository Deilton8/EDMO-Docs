<?php
use App\Modules\Documents\Enums\DocumentStatus;
use App\Modules\Documents\Enums\DocumentType;
$currency = 'MT';
?>
<div class="page-head">
  <div>
    <h1 class="page-head__title">Olá, <?= $this->e(explode(' ', (string) $this->user()['name'])[0]) ?></h1>
    <p class="muted">Que documento quer preparar?</p>
  </div>
</div>

<nav class="tiles" aria-label="Criar documento">
  <a class="tile" href="<?= $this->route('invoices.create') ?>">
    <span class="tile__icon"><?= $this->icon('invoice', 26) ?></span>
    <h2>Nova Factura</h2>
    <p>Documento fiscal com IVA, para venda de bens ou serviços.</p>
  </a>
  <a class="tile" href="<?= $this->route('receipts.create') ?>">
    <span class="tile__icon"><?= $this->icon('receipt', 26) ?></span>
    <h2>Novo Recibo</h2>
    <p>Comprovativo de um pagamento recebido do cliente.</p>
  </a>
  <a class="tile" href="<?= $this->route('deliveries.create') ?>">
    <span class="tile__icon"><?= $this->icon('delivery', 26) ?></span>
    <h2>Nova Nota de Entrega</h2>
    <p>Registo dos bens entregues, sem valores monetários.</p>
  </a>
</nav>

<section aria-labelledby="kpi-title">
  <h2 id="kpi-title" class="section-title">Este mês</h2>
  <div class="kpis">
    <div class="kpi"><span class="kpi__label">Facturado</span><strong class="kpi__value"><?= $this->money($indicators['invoiced']) ?> <small><?= $currency ?></small></strong></div>
    <div class="kpi"><span class="kpi__label">Recebido</span><strong class="kpi__value"><?= $this->money($indicators['received']) ?> <small><?= $currency ?></small></strong></div>
    <div class="kpi kpi--warn"><span class="kpi__label">Por receber (total)</span><strong class="kpi__value"><?= $this->money($indicators['outstanding']) ?> <small><?= $currency ?></small></strong></div>
    <div class="kpi<?= $indicators['overdue'] > 0 ? ' kpi--danger' : '' ?>"><span class="kpi__label">Facturas vencidas</span><strong class="kpi__value"><?= (int) $indicators['overdue'] ?></strong></div>
  </div>
<?php if ($indicators['drafts'] > 0): ?>
  <p class="muted"><?= $this->icon('clock', 16) ?> Tem <?= (int) $indicators['drafts'] ?> rascunho(s) por concluir.</p>
<?php endif; ?>
</section>

<section aria-labelledby="recent-title">
  <h2 id="recent-title" class="section-title">Actividade recente</h2>
  <div class="card card--flush">
<?php if ($recent === []): ?>
    <div class="empty"><p>Ainda não há documentos. Comece por criar uma factura.</p></div>
<?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack">
        <thead><tr><th>Tipo</th><th>Nº</th><th>Cliente</th><th>Data</th><th class="num">Total</th><th>Estado</th></tr></thead>
        <tbody>
<?php foreach ($recent as $d):
    $type = DocumentType::from($d['doc_type']);
    $status = DocumentStatus::from($d['status']); ?>
          <tr>
            <td data-label="Tipo"><?= $this->e($type->singular()) ?></td>
            <td data-label="Nº"><a href="<?= $this->route($type->routeBase() . '.show', ['id' => $d['id']]) ?>"><?= $this->e($d['number_label'] ?: 'Rascunho') ?></a></td>
            <td data-label="Cliente"><?= $this->e($d['party_name'] ?: '—') ?></td>
            <td data-label="Data"><?= $this->e($this->date($d['issue_date'])) ?></td>
            <td data-label="Total" class="num"><?= $type->hasValues() ? $this->money(\App\Support\Money::fromDb($d['total'])) : '—' ?></td>
            <td data-label="Estado"><?php $this->partial('shared::partials/status-badge', ['status' => $status, 'type' => $type]); ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php endif; ?>
  </div>
</section>
