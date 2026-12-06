<?php

declare(strict_types=1);

namespace App\Modules\Documents\Controllers;

use App\Core\Exceptions\HttpException;
use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Modules\Documents\Contracts\DocumentTypeHandler;
use App\Modules\Documents\Enums\DocumentStatus;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentContext;
use App\Support\Paginator;

/**
 * Acções comuns a Facturas, Recibos e Notas de Entrega (listar, criar, editar, emitir,
 * anular, eliminar, duplicar, ver/imprimir). As subclasses só dizem QUAL é o tipo.
 */
abstract class DocumentController extends Controller
{
    private const PER_PAGE = 15;
    private const VIA_OPTIONS = ['ORIGINAL', 'DUPLICADO', 'TRIPLICADO'];

    public function __construct(protected DocumentContext $ctx, protected DocumentTypeHandler $handler)
    {
        parent::__construct($ctx->view, $ctx->session, $ctx->url);
    }

    /** Nome do módulo das views específicas (ex.: "Invoices" => Invoices::form / Invoices::show). */
    abstract protected function module(): string;

    /**
     * Valores iniciais de um documento novo. Subclasses podem pré-preencher (ex.: a partir de uma factura).
     *
     * @return array<string,mixed>
     */
    protected function newFormValues(Request $request): array
    {
        return $this->handler->defaults($this->actor());
    }

    /**
     * Dados extra para a página de detalhe.
     *
     * @param array<string,mixed> $document
     * @return array<string,mixed>
     */
    protected function showExtras(array $document): array
    {
        return [];
    }

    final protected function type(): DocumentType
    {
        return $this->handler->type();
    }

    public function index(Request $request): Response
    {
        $filters = ['q' => $request->queryString('q'), 'status' => $request->queryString('status')];
        $total = $this->ctx->documents->count($this->type(), $filters);
        $paginator = new Paginator($total, self::PER_PAGE, (int) $request->query('page', 1));

        return $this->render('Documents::index', [
            'title'     => $this->type()->plural(),
            'type'      => $this->type(),
            'documents' => $this->ctx->documents->page($this->type(), $filters, self::PER_PAGE, $paginator->offset()),
            'paginator' => $paginator,
            'filters'   => $filters,
            'query'     => array_filter($filters),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->renderForm($this->withOldInput($this->newFormValues($request)), null);
    }

    public function store(Request $request): Response
    {
        $issue = $request->string('action') === 'issue';
        $id = $this->ctx->service->create($this->handler, $request->post(), $this->actor(), $issue);

        $this->success($issue
            ? $this->type()->singular() . ' ' . $this->type()->gender('emitida', 'emitido') . ' com sucesso.'
            : 'Rascunho guardado.');

        return $this->redirect($this->type()->routeBase() . ($issue ? '.show' : '.edit'), ['id' => $id]);
    }

    public function show(Request $request): Response
    {
        $document = $this->findOrFail($request);
        $items = $this->ctx->documents->items((int) $document['id']);

        $via = strtoupper($request->queryString('via', 'ORIGINAL'));

        return $this->render($this->module() . '::show', [
            'title'    => $this->type()->singular() . ' ' . ($document['number_label'] ?? 'Rascunho'),
            // O navegador sugere o <title> como nome do ficheiro ao "Guardar como PDF".
            'pageTitle' => $this->fileName($document),
            'type'     => $this->type(),
            'doc'      => $document,
            'items'    => $items,
            'status'   => DocumentStatus::from((string) $document['status']),
            'company'  => $this->ctx->settings->all(),
            'banks'    => $this->ctx->settings->banks(),
            'via'      => in_array($via, self::VIA_OPTIONS, true) ? $via : 'ORIGINAL',
            'viaOptions' => self::VIA_OPTIONS,
            'styles'   => ['css/document.css'],
            'scripts'  => [],
        ] + $this->showExtras($document));
    }

    public function edit(Request $request): Response
    {
        $document = $this->findOrFail($request);
        if ($document['status'] !== DocumentStatus::Draft->value) {
            $this->warning('Documentos emitidos não podem ser editados. Pode duplicá-lo para criar um novo rascunho.');

            return $this->redirect($this->type()->routeBase() . '.show', ['id' => $document['id']]);
        }

        $values = $this->handler->toFormValues($document, $this->ctx->documents->items((int) $document['id']));

        return $this->renderForm($this->withOldInput($values), $document);
    }

    public function update(Request $request): Response
    {
        $id = $request->paramInt('id');
        $issue = $request->string('action') === 'issue';
        $this->ctx->service->update($this->handler, $id, $request->post(), $this->actor(), $issue);

        if ($issue) {
            $this->success($this->type()->singular() . ' ' . $this->type()->gender('emitida', 'emitido') . ' com sucesso.');

            return $this->redirect($this->type()->routeBase() . '.show', ['id' => $id]);
        }

        $this->success('Alterações guardadas.');

        return $this->redirect($this->type()->routeBase() . '.edit', ['id' => $id]);
    }

    public function issue(Request $request): Response
    {
        $id = $this->findOrFail($request)['id'];
        $this->ctx->service->issue($this->handler, (int) $id, $this->actor());
        $this->success($this->type()->singular() . ' ' . $this->type()->gender('emitida', 'emitido') . ' com sucesso.');

        return $this->redirect($this->type()->routeBase() . '.show', ['id' => $id]);
    }

    public function cancel(Request $request): Response
    {
        $id = (int) $this->findOrFail($request)['id'];
        $this->ctx->service->cancel($id, $request->string('reason'), $this->actor());
        $this->success($this->type()->singular() . ' ' . $this->type()->gender('anulada', 'anulado') . '.');

        return $this->redirect($this->type()->routeBase() . '.show', ['id' => $id]);
    }

    public function destroy(Request $request): Response
    {
        $id = (int) $this->findOrFail($request)['id'];
        $this->ctx->service->delete($id, $this->actor());
        $this->success('Rascunho eliminado.');

        return $this->redirect($this->type()->routeBase() . '.index');
    }

    public function duplicate(Request $request): Response
    {
        $id = (int) $this->findOrFail($request)['id'];
        $newId = $this->ctx->service->duplicate($this->handler, $id, $this->actor());
        $this->success('Criado um novo rascunho a partir deste documento.');

        return $this->redirect($this->type()->routeBase() . '.edit', ['id' => $newId]);
    }

    // ---------------------------------------------------------------

    /**
     * Nome de ficheiro para impressão/PDF: "Factura 113-2026", "Recibo EDMOREC00001".
     * Caracteres inválidos em nomes de ficheiro (como "/") são substituídos por "-".
     *
     * @param array<string,mixed> $document
     */
    final protected function fileName(array $document): string
    {
        $number = $document['number_label'] ?? null;
        $name = $number !== null
            ? $this->type()->singular() . ' ' . $number
            : $this->type()->singular() . ' rascunho ' . $document['id'];

        return trim((string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/', '-', $name));
    }

    /** @return array<string,mixed> */
    final protected function actor(): array
    {
        return $this->ctx->auth->user() ?? throw new HttpException(403);
    }

    /** @return array<string,mixed> */
    final protected function findOrFail(Request $request): array
    {
        return $this->ctx->documents->find($request->paramInt('id'), $this->type()) ?? throw new HttpException(404);
    }

    /**
     * @param array<string,mixed> $values
     * @param array<string,mixed>|null $document
     */
    private function renderForm(array $values, ?array $document): Response
    {
        $isNew = $document === null;

        return $this->render($this->module() . '::form', [
            'title'    => $isNew ? $this->type()->gender('Nova ', 'Novo ') . $this->type()->singular() : 'Editar rascunho',
            'type'     => $this->type(),
            'doc'      => $document,
            'values'   => $values,
            'settings' => $this->ctx->settings->all(),
            'scripts'  => ['js/doc-editor.js'],
            'invoices' => $this->type() === DocumentType::Invoice ? [] : $this->ctx->documents->issuedInvoices(),
        ]);
    }
}
