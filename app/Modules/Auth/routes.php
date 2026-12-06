<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Auth\Controllers\AuthController;
use App\Modules\Auth\Middleware\Authenticate;
use App\Modules\Auth\Middleware\RedirectIfAuthenticated;
use App\Modules\Auth\Middleware\RequireRole;

return static function (Router $router): void {
    $router->alias('auth', Authenticate::class);
    $router->alias('guest', RedirectIfAuthenticated::class);
    $router->alias('role', RequireRole::class);

    $router->group(['middleware' => ['guest']], function (Router $r): void {
        $r->get('/entrar', [AuthController::class, 'showLogin'])->name('auth.login');
        $r->post('/entrar', [AuthController::class, 'login'])->name('auth.attempt');
    });

    $router->group(['middleware' => ['auth']], function (Router $r): void {
        $r->post('/sair', [AuthController::class, 'logout'])->name('auth.logout');
        $r->get('/conta', [AuthController::class, 'account'])->name('auth.account');
        $r->post('/conta', [AuthController::class, 'updatePassword'])->name('auth.password');
    });
};
