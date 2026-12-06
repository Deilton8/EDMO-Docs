<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentRoutes;
use App\Modules\Invoices\Controllers\InvoiceController;

return static function (Router $router): void {
    DocumentRoutes::register($router, DocumentType::Invoice, InvoiceController::class);
};
