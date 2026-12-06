<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\DeliveryNotes\Controllers\DeliveryNoteController;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentRoutes;

return static function (Router $router): void {
    DocumentRoutes::register($router, DocumentType::Delivery, DeliveryNoteController::class);
};
