<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Audit\Controllers\AuditController;

return static function (Router $router): void {
    $router->group(['middleware' => ['auth', 'role:admin']], function (Router $r): void {
        $r->get('/auditoria', [AuditController::class, 'index'])->name('audit.index');
    });
};
