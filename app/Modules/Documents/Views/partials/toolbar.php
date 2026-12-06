<?php
use App\Modules\Documents\Enums\DocumentStatus;
use App\Modules\Documents\Enums\DocumentType;
/**
 * Barra de acções da página de detalhe (não é impressa).
 * Parâmetros: type, doc, status, via, viaOptions, paid (facturas)
 */
$base = $type->routeBase();
$id = (int) $doc['id'];
$isInvoice = $type === DocumentType::Invoice;
$isDraft = $status === DocumentStatus::Draft;
$isIssued = $status === DocumentStatus::Issued;
?>
<div class="doc-toolbar no-print">
  <div class="doc-toolbar__title">
    <a class="btn btn--ghost btn--sm" href="<?= $this->route($base . '.index') ?>"><?= $this->icon('back', 16) ?> <?= $this->e($type->plural()) ?></a>
    <h1><?= $this->e($type->singular()) ?> <?= $this->e($doc['number_label'] ?? '') ?></h1>
    <?php $this->partial('shared::partials/status-badge', ['status' => $status, 'type' => $type]); ?>
<?php if ($isInvoice && $isIssued): ?>
    <?php $this->partial('Documents::partials/payment-badge', ['doc' => $doc + ['paid_total' => $paid ?? 0]]); ?>
<?php endif; ?>
  </div>

  <div class="doc-toolbar__actions">
<?php if ($isInvoice): ?>
    <form method="get" action="<?= $this->route($base . '.show', ['id' => $id]) ?>" class="inline-form">
      <label class="sr-only" for="via">Via</label>
      <select id="via" name="via" data-autosubmit>
<?php foreach ($viaOptions as $option): ?>
        <option value="<?= $this->e($option) ?>"<?= $via === $option ? ' selected' : '' ?>><?= $this->e(ucfirst(mb_strtolower($option))) ?></option>
<?php endforeach; ?>
      </select>
    </form>
<?php endif; ?>
    <button type="button" class="btn btn--primary" data-print><?= $this->icon('printer') ?> Imprimir / PDF</button>

<?php if ($isDraft): ?>
    <a class="btn btn--ghost" href="<?= $this->route($base . '.edit', ['id' => $id]) ?>"><?= $this->icon('edit') ?> Editar</a>
    <form method="post" action="<?= $this->route($base . '.issue', ['id' => $id]) ?>" class="inline-form"
          data-confirm="Emitir <?= $this->e($type->gender('esta ', 'este ') . mb_strtolower($type->singular())) ?>? Será atribuído o número oficial e deixará de poder ser editado.">
      <?= $this->csrfField() ?>
      <button class="btn btn--success" type="submit"><?= $this->icon('send') ?> Emitir</button>
    </form>
<?php endif; ?>

<?php if ($isIssued && $isInvoice): ?>
    <a class="btn btn--ghost" href="<?= $this->route('receipts.create', [], ['factura' => $id]) ?>"><?= $this->icon('receipt') ?> Criar recibo</a>
    <a class="btn btn--ghost" href="<?= $this->route('deliveries.create', [], ['factura' => $id]) ?>"><?= $this->icon('delivery') ?> Criar nota de entrega</a>
<?php endif; ?>

    <form method="post" action="<?= $this->route($base . '.duplicate', ['id' => $id]) ?>" class="inline-form">
      <?= $this->csrfField() ?>
      <button class="btn btn--ghost" type="submit"><?= $this->icon('copy') ?> Duplicar</button>
    </form>

<?php if ($isIssued && $this->isAdmin()): ?>
    <button type="button" class="btn btn--ghost btn--danger-text" data-dialog-open="cancel-dialog"><?= $this->icon('ban') ?> Anular</button>
<?php endif; ?>
<?php if ($isDraft): ?>
    <form method="post" action="<?= $this->route($base . '.destroy', ['id' => $id]) ?>" class="inline-form"
          data-confirm="Eliminar este rascunho? Esta acção não pode ser desfeita.">
      <?= $this->csrfField() ?>
      <button class="btn btn--ghost btn--danger-text" type="submit"><?= $this->icon('trash') ?> Eliminar</button>
    </form>
<?php endif; ?>
  </div>
</div>

<?php if ($status === DocumentStatus::Cancelled): ?>
<div class="alert alert--error alert--static no-print" role="note">
  <span><strong><?= $this->e($type->singular()) ?> <?= $this->e($type->gender('anulada', 'anulado')) ?></strong> em <?= $this->e($this->dateTime($doc['cancelled_at'])) ?>. Motivo: <?= $this->e($doc['cancel_reason']) ?></span>
</div>
<?php elseif ($isDraft): ?>
<div class="alert alert--warning alert--static no-print" role="note">
  <span>Este documento é um <strong>rascunho</strong>: ainda não tem número oficial nem valor legal. Emita-o para o poder usar.</span>
</div>
<?php endif; ?>

<?php if ($isIssued && $this->isAdmin()): ?>
<dialog class="dialog" id="cancel-dialog" aria-labelledby="cancel-title" data-open-if-error>
  <form method="post" action="<?= $this->route($base . '.cancel', ['id' => $id]) ?>" class="dialog__body">
    <?= $this->csrfField() ?>
    <h2 id="cancel-title" class="dialog__title">Anular <?= $this->e(mb_strtolower($type->singular())) ?> <?= $this->e($doc['number_label']) ?></h2>
    <p class="dialog__text">O número não será reutilizado e o documento ficará marcado como anulado. Esta acção não pode ser desfeita.</p>
    <div class="field">
      <label class="field__label" for="cancel-reason">Motivo da anulação <span class="req">*</span></label>
      <textarea id="cancel-reason" name="reason" rows="3" minlength="5" maxlength="255" required<?= $this->hasError('reason') ? ' class="is-invalid"' : '' ?>></textarea>
<?php if ($this->error('reason')): ?>
      <p class="field__error"><?= $this->e($this->error('reason')) ?></p>
<?php endif; ?>
    </div>
    <div class="dialog__actions">
      <button type="button" class="btn btn--ghost" data-dialog-close>Voltar</button>
      <button type="submit" class="btn btn--danger">Anular documento</button>
    </div>
  </form>
</dialog>
<?php endif; ?>
