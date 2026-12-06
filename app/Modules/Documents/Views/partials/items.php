<?php
/**
 * Tabela editável de itens.
 * Parâmetros: values, withPrice (bool), withUnit (bool), descLabel
 */
$withPrice = $withPrice ?? true;
$withUnit = $withUnit ?? false;
$descLabel = $descLabel ?? 'Designação';
$rows = max(1, count((array) ($values['item_description'] ?? [''])));

$row = function (string $desc, string $qty, string $unit, string $price) use ($withPrice, $withUnit, $descLabel): void { ?>
        <tr class="items__row" data-item-row>
          <td data-label="Quant."><input name="item_quantity[]" value="<?= $this->e($qty) ?>" class="num" inputmode="decimal" aria-label="Quantidade" data-item-qty></td>
<?php if ($withUnit): ?>
          <td data-label="Un."><input name="item_unit[]" value="<?= $this->e($unit) ?>" maxlength="20" list="unit-list" aria-label="Unidade" placeholder="un"></td>
<?php endif; ?>
          <td data-label="<?= $this->e($descLabel) ?>"><input name="item_description[]" value="<?= $this->e($desc) ?>" maxlength="500" aria-label="<?= $this->e($descLabel) ?>" data-item-desc></td>
<?php if ($withPrice): ?>
          <td data-label="Preço unit."><input name="item_price[]" value="<?= $this->e($price) ?>" class="num" inputmode="decimal" aria-label="Preço unitário" data-item-price></td>
          <td data-label="Total" class="items__total num"><output data-line-total>0,00</output></td>
<?php endif; ?>
          <td class="items__remove"><button type="button" class="btn btn--icon" data-remove-row aria-label="Remover linha"><?= $this->icon('x', 16) ?></button></td>
        </tr>
<?php };
?>
<section class="card" data-items data-with-price="<?= $withPrice ? '1' : '0' ?>">
  <h2 class="card__title"><?= $this->icon($withPrice ? 'invoice' : 'delivery', 18) ?> Itens</h2>
<?php if ($this->error('items')): ?>
  <div class="alert alert--error alert--static" role="alert"><span><?= $this->e($this->error('items')) ?></span></div>
<?php endif; ?>
  <div class="table-wrap">
    <table class="table items">
      <thead>
        <tr>
          <th class="items__qty">Quant.</th>
<?php if ($withUnit): ?><th class="items__unit">Un.</th><?php endif; ?>
          <th><?= $this->e($descLabel) ?></th>
<?php if ($withPrice): ?><th class="items__price num">Preço unit.</th><th class="items__sum num">Total</th><?php endif; ?>
          <th class="items__remove"><span class="sr-only">Remover</span></th>
        </tr>
      </thead>
      <tbody data-items-body>
<?php for ($i = 0; $i < $rows; $i++) {
    $row(
        (string) ($values['item_description'][$i] ?? ''),
        (string) ($values['item_quantity'][$i] ?? '1'),
        (string) ($values['item_unit'][$i] ?? ''),
        (string) ($values['item_price'][$i] ?? '')
    );
} ?>
      </tbody>
    </table>
  </div>
  <template data-item-template><?php $row('', '1', '', ''); ?></template>
  <?php if ($withUnit): ?>
  <datalist id="unit-list"><option value="un"><option value="cx"><option value="kg"><option value="m"><option value="m²"><option value="l"><option value="pç"><option value="par"><option value="saco"></datalist>
  <?php endif; ?>
  <div class="items__foot">
    <button type="button" class="btn btn--ghost btn--sm" data-add-row><?= $this->icon('plus', 16) ?> Adicionar linha</button>
    <span class="muted">Dica: prima <kbd>Enter</kbd> na última linha para adicionar outra.</span>
  </div>
</section>
