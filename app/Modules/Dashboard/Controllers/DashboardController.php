<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Controllers;

use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Dashboard\Services\DashboardService;

final class DashboardController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        UrlGenerator $url,
        private DashboardService $dashboard,
        private AuthService $auth
    ) {
        parent::__construct($view, $session, $url);
    }

    public function root(Request $request): Response
    {
        return $this->redirectTo($this->auth->check() ? '/painel' : '/entrar');
    }

    public function index(Request $request): Response
    {
        return $this->render('Dashboard::index', [
            'title'      => 'Painel',
            'indicators' => $this->dashboard->indicators(),
            'recent'     => $this->dashboard->recent(),
        ]);
    }
}
