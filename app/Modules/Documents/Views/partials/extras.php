<?php
/** Campos adicionais rótulo/valor. Parâmetros: values, prefix, title, hint, placeholderLabel */
$labels = array_values((array) ($values[$prefix . '_label'] ?? []));
$vals = array_values((array) ($values[$prefix . '_value'] ?? []));
$count = max(count($labels), count($vals));
?>
<div class="extras" data-repeater>
  <h3 class="extras__title"><?= $this->e($title) ?></h3>
  <div data-repeater-rows class="stack stack--tight">
<?php for ($i = 0; $i < $count; $i++): ?>
    <div class="repeater-row" data-repeater-row>
      <input name="<?= $prefix ?>_label[]" value="<?= $this->e($labels[$i] ?? '') ?>" placeholder="Rótulo" maxlength="60" aria-label="Rótulo">
      <input name="<?= $prefix ?>_value[]" value="<?= $this->e($vals[$i] ?? '') ?>" placeholder="Valor" maxlength="255" aria-label="Valor">
      <button type="button" class="btn btn--icon" data-repeater-remove aria-label="Remover campo"><?= $this->icon('x', 16) ?></button>
    </div>
<?php endfor; ?>
  </div>
  <template data-repeater-template>
    <div class="repeater-row" data-repeater-row>
      <input name="<?= $prefix ?>_label[]" placeholder="Rótulo" maxlength="60" aria-label="Rótulo">
      <input name="<?= $prefix ?>_value[]" placeholder="Valor" maxlength="255" aria-label="Valor">
      <button type="button" class="btn btn--icon" data-repeater-remove aria-label="Remover campo"><?= $this->icon('x', 16) ?></button>
    </div>
  </template>
  <button type="button" class="btn btn--ghost btn--sm" data-repeater-add><?= $this->icon('plus', 16) ?> Campo adicional</button>
</div>
