<?php

declare(strict_types=1);

use App\Core\Http\Router;
use App\Modules\Clients\Controllers\ClientController;

return static function (Router $router): void {
    $router->group(['prefix' => '/clientes', 'middleware' => ['auth']], function (Router $r): void {
        $r->get('', [ClientController::class, 'index'])->name('clients.index');
        $r->get('/novo', [ClientController::class, 'create'])->name('clients.create');
        $r->get('/pesquisar', [ClientController::class, 'suggest'])->name('clients.suggest');
        $r->post('', [ClientController::class, 'store'])->name('clients.store');
        $r->get('/{id}/editar', [ClientController::class, 'edit'])->name('clients.edit');
        $r->post('/{id}', [ClientController::class, 'update'])->name('clients.update');
        $r->post('/{id}/eliminar', [ClientController::class, 'destroy'])->name('clients.destroy');
    });
};
