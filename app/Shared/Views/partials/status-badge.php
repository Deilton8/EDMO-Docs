<?php /** @var \App\Modules\Documents\Enums\DocumentStatus $status @var \App\Modules\Documents\Enums\DocumentType $type */ ?>
<span class="badge badge--<?= $status->tone() ?>"><?= $this->e($status->label($type)) ?></span>
