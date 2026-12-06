<?php /** Rodapé das folhas. Parâmetros: company, legal (bool) */ ?>
<footer class="sheet__footer">
<?php if (!empty($legal)): ?>
<?php if ($company['legal_line1'] !== ''): ?><p><?= $this->e($company['legal_line1']) ?></p><?php endif; ?>
<?php if ($company['legal_line2'] !== ''): ?><p><?= $this->e($company['legal_line2']) ?></p><?php endif; ?>
<?php endif; ?>
  <p class="sheet__end">— Fim de Impressão —</p>
</footer>
