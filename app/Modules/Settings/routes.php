<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Settings\Controllers\LogoController;
use App\Modules\Settings\Controllers\SettingsController;

return static function (Router $router): void {
    $router->get('/media/logo', [LogoController::class, 'show'])->name('media.logo');

    $router->group(['prefix' => '/definicoes', 'middleware' => ['auth', 'role:admin']], function (Router $r): void {
        $r->get('', [SettingsController::class, 'index'])->name('settings.index');
        $r->post('', [SettingsController::class, 'update'])->name('settings.update');
    });
};
