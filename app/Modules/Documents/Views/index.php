<?php
use App\Modules\Documents\Enums\DocumentStatus;
use App\Modules\Documents\Enums\DocumentType;
/** @var DocumentType $type */
$isInvoice = $type === DocumentType::Invoice;
$base = $type->routeBase();
$statusOptions = ['' => 'Todos os estados', 'draft' => 'Rascunhos', 'issued' => $type->gender('Emitidas', 'Emitidos'), 'cancelled' => $type->gender('Anuladas', 'Anulados')];
?>
<div class="page-head">
  <h1 class="page-head__title"><?= $this->e($type->plural()) ?></h1>
  <div class="page-head__actions">
    <a class="btn btn--primary" href="<?= $this->route($base . '.create') ?>"><?= $this->icon('plus') ?> <?= $this->e($type->gender('Nova ', 'Novo ') . $type->singular()) ?></a>
  </div>
</div>

<form class="toolbar" method="get" action="<?= $this->route($base . '.index') ?>" role="search">
  <label class="sr-only" for="q">Pesquisar</label>
  <input type="search" id="q" name="q" value="<?= $this->e($filters['q']) ?>" placeholder="Pesquisar por número, cliente ou NUIT…">
  <label class="sr-only" for="status">Estado</label>
  <select id="status" name="status" data-autosubmit>
<?php foreach ($statusOptions as $value => $label): ?>
    <option value="<?= $this->e($value) ?>"<?= $filters['status'] === (string) $value ? ' selected' : '' ?>><?= $this->e($label) ?></option>
<?php endforeach; ?>
  </select>
  <button class="btn btn--ghost" type="submit"><?= $this->icon('search') ?> Filtrar</button>
</form>

<div class="card card--flush">
<?php if ($documents === []): ?>
  <div class="empty">
    <p><?= ($filters['q'] !== '' || $filters['status'] !== '') ? 'Nenhum documento corresponde ao filtro.' : 'Ainda não existem ' . mb_strtolower($type->plural()) . '.' ?></p>
    <a class="btn btn--primary" href="<?= $this->route($base . '.create') ?>"><?= $this->e($type->gender('Criar a primeira ', 'Criar o primeiro ') . mb_strtolower($type->singular())) ?></a>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table table--stack">
      <thead>
        <tr>
          <th>Nº</th><th>Cliente</th><th>Data</th>
<?php if ($isInvoice): ?><th>Vencimento</th><?php endif; ?>
<?php if ($type->hasValues()): ?><th class="num">Total (MT)</th><?php endif; ?>
          <th>Estado</th><th class="col-actions"></th>
        </tr>
      </thead>
      <tbody>
<?php foreach ($documents as $d):
    $status = DocumentStatus::from((string) $d['status']); ?>
        <tr>
          <td data-label="Nº"><a href="<?= $this->route($base . '.show', ['id' => $d['id']]) ?>"><strong><?= $this->e($d['number_label'] ?? 'Rascunho') ?></strong></a></td>
          <td data-label="Cliente"><?= $this->e($d['party_name'] !== '' ? $d['party_name'] : '—') ?></td>
          <td data-label="Data"><?= $this->e($this->date($d['issue_date'])) ?></td>
<?php if ($isInvoice): ?>
          <td data-label="Vencimento"><?= $this->e($this->date($d['due_date'])) ?: '—' ?></td>
<?php endif; ?>
<?php if ($type->hasValues()): ?>
          <td data-label="Total" class="num"><?= $this->money((int) $d['total']) ?></td>
<?php endif; ?>
          <td data-label="Estado">
            <?php $this->partial('shared::partials/status-badge', ['status' => $status, 'type' => $type]); ?>
<?php if ($isInvoice && $status === DocumentStatus::Issued): ?>
            <?php $this->partial('Documents::partials/payment-badge', ['doc' => $d]); ?>
<?php endif; ?>
          </td>
          <td class="col-actions">
            <a class="btn btn--ghost btn--sm" href="<?= $this->route($base . '.show', ['id' => $d['id']]) ?>">Ver</a>
<?php if ($status === DocumentStatus::Draft): ?>
            <a class="btn btn--ghost btn--sm" href="<?= $this->route($base . '.edit', ['id' => $d['id']]) ?>"><?= $this->icon('edit', 16) ?> Editar</a>
<?php endif; ?>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</div>
<?php $this->partial('shared::partials/pagination', ['paginator' => $paginator, 'query' => $query, 'baseUrl' => $this->route($base . '.index')]); ?>
