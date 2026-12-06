<?php /** Marca de água para rascunhos e documentos anulados. Parâmetros: status (DocumentStatus), type */
use App\Modules\Documents\Enums\DocumentStatus;
if ($status === DocumentStatus::Draft): ?>
<div class="sheet__watermark sheet__watermark--draft" aria-hidden="true">RASCUNHO</div>
<?php elseif ($status === DocumentStatus::Cancelled): ?>
<div class="sheet__watermark sheet__watermark--cancelled" aria-hidden="true"><?= $this->e(mb_strtoupper($type->gender('Anulada', 'Anulado'))) ?></div>
<?php endif; ?>
