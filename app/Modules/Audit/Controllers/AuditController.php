<?php

declare(strict_types=1);

namespace App\Modules\Audit\Controllers;

use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Modules\Audit\Repositories\AuditRepository;
use App\Support\Paginator;

final class AuditController extends Controller
{
    public function __construct(
        \App\Core\View $view,
        \App\Core\Session $session,
        \App\Core\Http\UrlGenerator $url,
        private AuditRepository $repository
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        $paginator = new Paginator($this->repository->count(), 30, (int) $request->query('page', 1));

        return $this->render('Audit::index', [
            'title'     => 'Registo de actividade',
            'entries'   => $this->repository->page($paginator->perPage, $paginator->offset()),
            'paginator' => $paginator,
            'query'     => [],
        ]);
    }
}
