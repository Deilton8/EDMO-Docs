<?php

declare(strict_types=1);

namespace App\Modules\Documents\Contracts;

use App\Core\Exceptions\ValidationException;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\DocumentData;

/**
 * Regras específicas de cada espécie de documento (factura, recibo, nota de entrega).
 * O DocumentService trata do ciclo de vida comum; o handler trata do que é diferente.
 */
interface DocumentTypeHandler
{
    public function type(): DocumentType;

    /**
     * Valores iniciais do formulário de um documento novo.
     *
     * @param array<string,mixed> $actor utilizador autenticado
     * @return array<string,mixed>
     */
    public function defaults(array $actor): array;

    /**
     * Valida e normaliza os dados do formulário.
     *
     * @param array<string,mixed> $input
     * @param array<string,mixed> $actor
     * @throws ValidationException
     */
    public function build(array $input, array $actor): DocumentData;

    /**
     * Exigências adicionais para EMITIR (um rascunho pode estar incompleto).
     *
     * @throws ValidationException
     */
    public function assertIssuable(DocumentData $data): void;

    /**
     * Converte um documento guardado em valores de formulário (para edição).
     *
     * @param array<string,mixed> $document
     * @param list<array<string,mixed>> $items
     * @return array<string,mixed>
     */
    public function toFormValues(array $document, array $items): array;
}
