<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Users\Controllers\UserController;

return static function (Router $router): void {
    $router->group(['prefix' => '/utilizadores', 'middleware' => ['auth', 'role:admin']], function (Router $r): void {
        $r->get('', [UserController::class, 'index'])->name('users.index');
        $r->get('/novo', [UserController::class, 'create'])->name('users.create');
        $r->post('', [UserController::class, 'store'])->name('users.store');
        $r->get('/{id}/editar', [UserController::class, 'edit'])->name('users.edit');
        $r->post('/{id}', [UserController::class, 'update'])->name('users.update');
    });
};
