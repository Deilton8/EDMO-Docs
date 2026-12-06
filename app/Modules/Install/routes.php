<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Install\Controllers\InstallController;

return static function (Router $router): void {
    $router->get('/instalar', [InstallController::class, 'index'])->name('install.index');
    $router->post('/instalar', [InstallController::class, 'store'])->name('install.store');
};
