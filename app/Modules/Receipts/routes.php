<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentRoutes;
use App\Modules\Receipts\Controllers\ReceiptController;

return static function (Router $router): void {
    $router->group(['middleware' => ['auth']], function (Router $r): void {
        $r->get('/recibos/extenso', [ReceiptController::class, 'words'])->name('receipts.words');
    });
    DocumentRoutes::register($router, DocumentType::Receipt, ReceiptController::class);
};
