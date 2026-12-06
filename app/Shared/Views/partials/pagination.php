<?php
/** @var \App\Support\Paginator $paginator  @var array $query  @var string $baseUrl */
if (!$paginator->hasPages()) { return; }
$link = static fn (int $page): string => $baseUrl . '?' . http_build_query($query + ['page' => $page]);
?>
<nav class="pagination" aria-label="Paginação">
<?php if ($paginator->page > 1): ?>
  <a class="btn btn--ghost btn--sm" href="<?= $this->e($link($paginator->page - 1)) ?>" rel="prev">← Anterior</a>
<?php endif; ?>
  <span class="pagination__info">Página <?= $paginator->page ?> de <?= $paginator->pages ?> · <?= $paginator->total ?> registos</span>
<?php if ($paginator->page < $paginator->pages): ?>
  <a class="btn btn--ghost btn--sm" href="<?= $this->e($link($paginator->page + 1)) ?>" rel="next">Seguinte →</a>
<?php endif; ?>
</nav>
