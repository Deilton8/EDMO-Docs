<?php

declare(strict_types=1);

namespace App\Modules\Audit\Services;

use App\Core\Http\Request;
use App\Core\Logger;
use App\Core\Session;
use App\Modules\Audit\Repositories\AuditRepository;
use Throwable;

/** Regista quem fez o quê. Uma falha no registo nunca interrompe a operação principal. */
final class AuditLogger
{
    public function __construct(
        private AuditRepository $repository,
        private Session $session,
        private Request $request,
        private Logger $logger
    ) {
    }

    public function log(string $action, string $entity = '', ?int $entityId = null, string $details = ''): void
    {
        try {
            $userId = $this->session->get('user_id');
            $this->repository->add(
                is_int($userId) ? $userId : null,
                (string) $this->session->get('user_name', ''),
                $action,
                $entity,
                $entityId,
                $details,
                $this->request->ip()
            );
        } catch (Throwable $e) {
            $this->logger->exception($e);
        }
    }

    /** Regista com um utilizador explícito (ex.: login, antes de a sessão ter dados). */
    public function logAs(int $userId, string $userName, string $action, string $details = ''): void
    {
        try {
            $this->repository->add($userId, $userName, $action, 'user', $userId, $details, $this->request->ip());
        } catch (Throwable $e) {
            $this->logger->exception($e);
        }
    }
}
