<div class="page-head">
  <h1 class="page-head__title">Utilizadores</h1>
  <div class="page-head__actions"><a class="btn btn--primary" href="<?= $this->route('users.create') ?>"><?= $this->icon('plus') ?> Novo utilizador</a></div>
</div>
<div class="card card--flush">
  <div class="table-wrap">
    <table class="table table--stack">
      <thead><tr><th>Nome</th><th>Utilizador</th><th>Perfil</th><th>Estado</th><th>Último acesso</th><th class="col-actions"></th></tr></thead>
      <tbody>
<?php foreach ($users as $u): ?>
        <tr>
          <td data-label="Nome"><strong><?= $this->e($u['name']) ?></strong></td>
          <td data-label="Utilizador"><code><?= $this->e($u['username']) ?></code></td>
          <td data-label="Perfil"><?= $u['role'] === 'admin' ? 'Administrador' : 'Operador' ?></td>
          <td data-label="Estado"><span class="badge badge--<?= (int) $u['is_active'] === 1 ? 'success' : 'neutral' ?>"><?= (int) $u['is_active'] === 1 ? 'Activo' : 'Inactivo' ?></span></td>
          <td data-label="Último acesso"><?= $u['last_login_at'] ? $this->e($this->dateTime($u['last_login_at'])) : '—' ?></td>
          <td class="col-actions"><a class="btn btn--ghost btn--sm" href="<?= $this->route('users.edit', ['id' => $u['id']]) ?>"><?= $this->icon('edit', 16) ?> Editar</a></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
