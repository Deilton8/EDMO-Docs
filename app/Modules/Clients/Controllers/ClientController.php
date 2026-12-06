<?php

declare(strict_types=1);

namespace App\Modules\Clients\Controllers;

use App\Core\Exceptions\HttpException;
use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\View;
use App\Modules\Clients\Repositories\ClientRepository;
use App\Modules\Clients\Services\ClientService;
use App\Support\Paginator;

final class ClientController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        UrlGenerator $url,
        private ClientRepository $clients,
        private ClientService $service
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        $search = $request->queryString('q');
        $paginator = new Paginator($this->clients->count($search), 15, (int) $request->query('page', 1));

        return $this->render('Clients::index', [
            'title'     => 'Clientes',
            'clients'   => $this->clients->page($search, $paginator->perPage, $paginator->offset()),
            'paginator' => $paginator,
            'search'    => $search,
            'query'     => array_filter(['q' => $search]),
        ]);
    }

    public function create(Request $request): Response
    {
        $blank = ['name' => '', 'nuit' => '', 'address' => '', 'city' => 'Maputo', 'mobile' => '', 'phone' => '', 'email' => '', 'notes' => ''];

        return $this->render('Clients::form', ['title' => 'Novo cliente', 'client' => null, 'values' => $this->withOldInput($blank)]);
    }

    public function store(Request $request): Response
    {
        $this->service->create($request->post());
        $this->success('Cliente criado.');

        return $this->redirect('clients.index');
    }

    public function edit(Request $request): Response
    {
        $client = $this->find($request);

        return $this->render('Clients::form', [
            'title'  => 'Editar cliente',
            'client' => $client,
            'values' => $this->withOldInput($client),
            'documents' => $this->clients->documentCount((int) $client['id']),
        ]);
    }

    public function update(Request $request): Response
    {
        $client = $this->find($request);
        $this->service->update((int) $client['id'], $request->post());
        $this->success('Cliente actualizado.');

        return $this->redirect('clients.index');
    }

    public function destroy(Request $request): Response
    {
        $client = $this->find($request);
        $this->service->delete((int) $client['id']);
        $this->success('Cliente eliminado. Os documentos já emitidos mantêm os dados que tinham.');

        return $this->redirect('clients.index');
    }

    /** Autocompletar (JSON) usado nos formulários de documentos. */
    public function suggest(Request $request): Response
    {
        $term = $request->queryString('q');

        return $this->json(['results' => mb_strlen($term) < 2 ? [] : $this->clients->suggest($term)]);
    }

    /** @return array<string,mixed> */
    private function find(Request $request): array
    {
        return $this->clients->find($request->paramInt('id')) ?? throw new HttpException(404);
    }
}
