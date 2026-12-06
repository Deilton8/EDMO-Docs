<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Session;
use App\Core\View;

/**
 * Base dos controladores: renderização, redirecionamentos e mensagens flash.
 */
abstract class Controller
{
    public function __construct(
        protected View $view,
        protected Session $session,
        protected UrlGenerator $url
    ) {
    }

    /** @param array<string,mixed> $data */
    protected function render(string $template, array $data = [], int $status = 200): Response
    {
        return Response::html($this->view->render($template, $data), $status);
    }

    /**
     * @param array<string,scalar> $params
     * @param array<string,scalar|null> $query
     */
    protected function redirect(string $routeName, array $params = [], array $query = []): Response
    {
        return Response::redirect($this->url->route($routeName, $params, $query));
    }

    protected function redirectTo(string $path): Response
    {
        return Response::redirect($this->url->to($path));
    }

    /** @param array<mixed> $data */
    protected function json(array $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function success(string $message): void
    {
        $this->session->flash('success', $message);
    }

    protected function warning(string $message): void
    {
        $this->session->flash('warning', $message);
    }

    protected function failure(string $message): void
    {
        $this->session->flash('error', $message);
    }

    /**
     * Sobrepõe valores base com os dados digitados antes de um erro de validação.
     *
     * @param array<string,mixed> $base
     * @return array<string,mixed>
     */
    protected function withOldInput(array $base): array
    {
        $old = $this->session->flashed('old');

        return is_array($old) ? array_replace($base, $old) : $base;
    }
}
