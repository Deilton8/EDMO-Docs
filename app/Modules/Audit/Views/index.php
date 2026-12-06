<div class="page-head"><h1 class="page-head__title">Registo de actividade</h1></div>
<p class="muted">Histórico de acções relevantes (quem emitiu, anulou, alterou…).</p>
<div class="card card--flush">
  <div class="table-wrap">
    <table class="table table--stack">
      <thead><tr><th>Data</th><th>Utilizador</th><th>Acção</th><th>Detalhes</th><th>IP</th></tr></thead>
      <tbody>
<?php foreach ($entries as $row): ?>
        <tr>
          <td data-label="Data"><?= $this->e($this->dateTime($row['created_at'])) ?></td>
          <td data-label="Utilizador"><?= $this->e($row['user_name'] ?: '—') ?></td>
          <td data-label="Acção"><code><?= $this->e($row['action']) ?></code> <?= $this->e($row['entity']) ?><?= $row['entity_id'] ? ' #' . (int) $row['entity_id'] : '' ?></td>
          <td data-label="Detalhes"><?= $this->e($row['details']) ?></td>
          <td data-label="IP"><?= $this->e($row['ip']) ?></td>
        </tr>
<?php endforeach; ?>
<?php if ($entries === []): ?>
        <tr><td colspan="5" class="muted">Sem registos.</td></tr>
<?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $this->partial('shared::partials/pagination', ['paginator' => $paginator, 'query' => $query, 'baseUrl' => $this->route('audit.index')]); ?>
