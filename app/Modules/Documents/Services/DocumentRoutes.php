<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Core\Http\Router;
use App\Modules\Documents\Enums\DocumentType;

/** Regista o conjunto padrão de rotas de um tipo de documento. */
final class DocumentRoutes
{
    /** @param class-string $controller */
    public static function register(Router $router, DocumentType $type, string $controller): void
    {
        $name = $type->routeBase();
        $createPath = $type->gender('/nova', '/novo');

        $router->group(['prefix' => $type->path(), 'middleware' => ['auth']], function (Router $r) use ($controller, $name, $createPath): void {
            $r->get('', [$controller, 'index'])->name("{$name}.index");
            $r->get($createPath, [$controller, 'create'])->name("{$name}.create");
            $r->post('', [$controller, 'store'])->name("{$name}.store");
            $r->get('/{id}', [$controller, 'show'])->name("{$name}.show");
            $r->get('/{id}/editar', [$controller, 'edit'])->name("{$name}.edit");
            $r->post('/{id}', [$controller, 'update'])->name("{$name}.update");
            $r->post('/{id}/emitir', [$controller, 'issue'])->name("{$name}.issue");
            $r->post('/{id}/eliminar', [$controller, 'destroy'])->name("{$name}.destroy");
            $r->post('/{id}/duplicar', [$controller, 'duplicate'])->name("{$name}.duplicate");
        });

        // Anular é uma acção reservada a administradores.
        $router->group(['prefix' => $type->path(), 'middleware' => ['auth', 'role:admin']], function (Router $r) use ($controller, $name): void {
            $r->post('/{id}/anular', [$controller, 'cancel'])->name("{$name}.cancel");
        });
    }
}
