<?php /** Barra de acções fixa no fundo do formulário. Parâmetros: type, doc */
$base = $type->routeBase(); ?>
<div class="form-actions form-actions--sticky">
  <a class="btn btn--ghost" href="<?= $this->route($base . '.index') ?>">Cancelar</a>
  <span class="form-actions__spacer"></span>
  <button class="btn btn--ghost" type="submit" name="action" value="save"><?= $this->icon('check', 16) ?> Guardar rascunho</button>
  <button class="btn btn--primary" type="submit" name="action" value="issue"
          data-confirm="Emitir <?= $this->e($type->gender('esta ', 'este ') . mb_strtolower($type->singular())) ?>? Será atribuído o número oficial e o documento deixará de poder ser editado.">
    <?= $this->icon('send', 16) ?> Emitir <?= $this->e(mb_strtolower($type->singular())) ?>
  </button>
</div>
