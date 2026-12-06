<div class="page-head">
  <h1 class="page-head__title">Clientes</h1>
  <div class="page-head__actions"><a class="btn btn--primary" href="<?= $this->route('clients.create') ?>"><?= $this->icon('plus') ?> Novo cliente</a></div>
</div>

<form class="toolbar" method="get" action="<?= $this->route('clients.index') ?>" role="search">
  <label class="sr-only" for="q">Pesquisar clientes</label>
  <input type="search" id="q" name="q" value="<?= $this->e($search) ?>" placeholder="Pesquisar por nome, NUIT, e-mail ou telemóvel…">
  <button class="btn btn--ghost" type="submit"><?= $this->icon('search') ?> Pesquisar</button>
</form>

<div class="card card--flush">
<?php if ($clients === []): ?>
  <div class="empty">
    <p><?= $search !== '' ? 'Nenhum cliente encontrado para esta pesquisa.' : 'Ainda não tem clientes guardados.' ?></p>
    <a class="btn btn--primary" href="<?= $this->route('clients.create') ?>">Adicionar cliente</a>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table table--stack">
      <thead><tr><th>Nome</th><th>NUIT</th><th>Contacto</th><th>Cidade</th><th class="col-actions"></th></tr></thead>
      <tbody>
<?php foreach ($clients as $c): ?>
        <tr>
          <td data-label="Nome"><strong><?= $this->e($c['name']) ?></strong></td>
          <td data-label="NUIT"><?= $this->e($c['nuit'] ?: '—') ?></td>
          <td data-label="Contacto"><?= $this->e(trim($c['mobile'] . ' ' . $c['email']) ?: '—') ?></td>
          <td data-label="Cidade"><?= $this->e($c['city'] ?: '—') ?></td>
          <td class="col-actions"><a class="btn btn--ghost btn--sm" href="<?= $this->route('clients.edit', ['id' => $c['id']]) ?>"><?= $this->icon('edit', 16) ?> Editar</a></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</div>
<?php $this->partial('shared::partials/pagination', ['paginator' => $paginator, 'query' => $query, 'baseUrl' => $this->route('clients.index')]); ?>
