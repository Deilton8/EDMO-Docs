<?php

declare(strict_types=1);

namespace App\Modules\Settings\Controllers;

use App\Core\Config;
use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\View;
use App\Modules\Settings\Services\SettingsService;

/** Serve o logótipo configurado (ou o padrão). Público: aparece também no ecrã de login. */
final class LogoController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        UrlGenerator $url,
        private SettingsService $settings,
        private Config $config
    ) {
        parent::__construct($view, $session, $url);
    }

    public function show(Request $request): Response
    {
        $file = basename($this->settings->get('logo_file'));
        $custom = $this->config->storagePath('uploads/' . $file);

        if ($file !== '' && is_file($custom)) {
            $mime = str_ends_with($file, '.png') ? 'image/png' : 'image/jpeg';

            return Response::file($custom, $mime, 3600);
        }

        return Response::file($this->config->path('public/assets/img/logo.jpg'), 'image/jpeg', 3600);
    }
}
