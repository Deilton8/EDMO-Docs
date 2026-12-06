<?php
/**
 * Campo de formulário com rótulo, ajuda e erro.
 * Parâmetros: name, label, value, type (text|textarea|select|email|date|password|...), required,
 *             hint, attrs (array), options (select), rows, class, id.
 */
$type = $type ?? 'text';
$value = $value ?? '';
$attrs = $attrs ?? [];
$id = $id ?? 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
$error = $this->error($name);
$describedBy = trim(($error ? $id . '-error ' : '') . (!empty($hint) ? $id . '-hint' : ''));
$common = $attrs + [
    'id'               => $id,
    'name'             => $name,
    'class'            => $error ? 'is-invalid' : null,
    'aria-invalid'     => $error ? 'true' : null,
    'aria-describedby' => $describedBy !== '' ? $describedBy : null,
    'required'         => !empty($required),
];
?>
<div class="field<?= !empty($class) ? ' ' . $this->e($class) : '' ?>">
  <label class="field__label" for="<?= $this->e($id) ?>"><?= $this->e($label) ?><?php if (!empty($required)): ?> <span class="req" title="obrigatório">*</span><?php endif; ?></label>
<?php if ($type === 'textarea'): ?>
  <textarea rows="<?= (int) ($rows ?? 3) ?>"<?= $this->attributes($common) ?>><?= $this->e($value) ?></textarea>
<?php elseif ($type === 'select'): ?>
  <select<?= $this->attributes($common) ?>>
<?php foreach (($options ?? []) as $optionValue => $optionLabel): ?>
    <option value="<?= $this->e($optionValue) ?>"<?= (string) $optionValue === (string) $value ? ' selected' : '' ?>><?= $this->e($optionLabel) ?></option>
<?php endforeach; ?>
  </select>
<?php else: ?>
  <input type="<?= $this->e($type) ?>" value="<?= $this->e($value) ?>"<?= $this->attributes($common) ?>>
<?php endif; ?>
<?php if (!empty($hint)): ?>
  <p class="field__hint" id="<?= $this->e($id) ?>-hint"><?= $this->e($hint) ?></p>
<?php endif; ?>
<?php if ($error): ?>
  <p class="field__error" id="<?= $this->e($id) ?>-error"><?= $this->e($error) ?></p>
<?php endif; ?>
</div>
