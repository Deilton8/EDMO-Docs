<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Dashboard\Controllers\DashboardController;

return static function (Router $router): void {
    $router->get('/', [DashboardController::class, 'root'])->name('home');
    $router->group(['middleware' => ['auth']], function (Router $r): void {
        $r->get('/painel', [DashboardController::class, 'index'])->name('dashboard');
    });
};
