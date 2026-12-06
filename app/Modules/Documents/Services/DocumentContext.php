<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Clients\Repositories\ClientRepository;
use App\Modules\Documents\Repositories\DocumentRepository;
use App\Modules\Settings\Services\SettingsService;

/**
 * Agrupa as dependências comuns dos controladores de documentos
 * (evita construtores com meia dúzia de parâmetros repetidos em cada módulo).
 */
final class DocumentContext
{
    public function __construct(
        public readonly View $view,
        public readonly Session $session,
        public readonly UrlGenerator $url,
        public readonly DocumentService $service,
        public readonly DocumentRepository $documents,
        public readonly ClientRepository $clients,
        public readonly SettingsService $settings,
        public readonly AuthService $auth
    ) {
    }
}
