<?php
$types = ['success' => 'status', 'warning' => 'status', 'error' => 'alert'];
foreach ($types as $type => $role):
    $message = $this->flash($type);
    if ($message === null) { continue; }
?>
<div class="alert alert--<?= $type ?>" role="<?= $role ?>" data-flash>
  <span><?= $this->e($message) ?></span>
  <button type="button" class="alert__close" data-flash-close aria-label="Fechar aviso"><?= $this->icon('x', 16) ?></button>
</div>
<?php endforeach; ?>
