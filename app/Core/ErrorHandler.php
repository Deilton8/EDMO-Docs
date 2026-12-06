<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Core\Http\Response;
use ErrorException;
use Throwable;

/**
 * Converte erros PHP em excepções, regista falhas e produz páginas de erro.
 * Em produção nunca expõe detalhes técnicos ao utilizador.
 */
final class ErrorHandler
{
    private const TITLES = [
        403 => ['Acesso negado', 'Não tem permissão para aceder a esta página.'],
        404 => ['Página não encontrada', 'O endereço que procura não existe ou foi removido.'],
        405 => ['Método não permitido', 'Esta acção não é permitida neste endereço.'],
        419 => ['Sessão expirada', 'O formulário expirou por segurança. Volte atrás, actualize a página e tente novamente.'],
        500 => ['Algo correu mal', 'Ocorreu um erro inesperado. A equipa técnica já foi notificada através do registo do sistema.'],
    ];

    public function __construct(private Config $config, private Logger $logger)
    {
    }

    public function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', $this->config->isDebug() ? '1' : '0');
        ini_set('log_errors', '0');

        set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
            if ((error_reporting() & $level) === 0) {
                return false;
            }
            throw new ErrorException($message, 0, $level, $file, $line);
        });

        register_shutdown_function(function (): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                $this->logger->error('Erro fatal: ' . $error['message'], ['file' => $error['file'] . ':' . $error['line']]);
            }
        });
    }

    public function toResponse(Throwable $e, ?View $view = null): Response
    {
        $status = $e instanceof HttpException ? $e->status() : 500;

        if ($status >= 500) {
            $this->logger->exception($e);
        }

        [$title, $message] = self::TITLES[$status] ?? self::TITLES[500];
        $detail = $this->config->isDebug() && $status >= 500
            ? $e::class . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString()
            : null;

        if ($view !== null) {
            try {
                return Response::html($view->render('shared::errors/error', [
                    'layout'  => 'shared::layouts/plain',
                    'status'  => $status,
                    'title'   => $title,
                    'message' => $message,
                    'detail'  => $detail,
                ]), self::httpStatus($status));
            } catch (Throwable $renderFailure) {
                $this->logger->exception($renderFailure);
            }
        }

        return Response::html(
            '<!doctype html><meta charset="utf-8"><title>' . e($title) . '</title>'
            . '<h1>' . e($title) . '</h1><p>' . e($message) . '</p>',
            self::httpStatus($status)
        );
    }

    /**
     * Código HTTP real enviado ao cliente. O 419 (sessão expirada) não é padrão e servidores
     * Apache transformam-no em 500, por isso é enviado como 403.
     */
    private static function httpStatus(int $status): int
    {
        return $status === 419 ? 403 : $status;
    }
}
