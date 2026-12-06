<?php
/** Estado de pagamento de uma factura emitida (calculado a partir dos recibos emitidos). */
$total = (int) $doc['total'];
$paid = (int) ($doc['paid_total'] ?? 0);
$overdue = !empty($doc['due_date']) && $doc['due_date'] < date('Y-m-d');

if ($total > 0 && $paid >= $total) { [$tone, $label] = ['success', 'Paga']; }
elseif ($paid > 0)               { [$tone, $label] = ['warning', 'Pagamento parcial']; }
elseif ($overdue)                { [$tone, $label] = ['danger', 'Vencida']; }
else                             { [$tone, $label] = ['info', 'Por pagar']; }
?>
<span class="badge badge--<?= $tone ?>"><?= $label ?></span>
