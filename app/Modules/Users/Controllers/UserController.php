<?php

declare(strict_types=1);

namespace App\Modules\Users\Controllers;

use App\Core\Exceptions\HttpException;
use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\PasswordPolicy;
use App\Modules\Users\Repositories\UserRepository;
use App\Modules\Users\Services\UserService;

final class UserController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        UrlGenerator $url,
        private UserRepository $users,
        private UserService $service,
        private AuthService $auth,
        private PasswordPolicy $policy
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        return $this->render('Users::index', ['title' => 'Utilizadores', 'users' => $this->users->all()]);
    }

    public function create(Request $request): Response
    {
        return $this->render('Users::form', [
            'title'     => 'Novo utilizador',
            'user'      => null,
            'values'    => $this->withOldInput(['name' => '', 'username' => '', 'email' => '', 'role' => 'operator', 'is_active' => '1']),
            'minLength' => $this->policy->minLength(),
        ]);
    }

    public function store(Request $request): Response
    {
        $this->service->create($request->post());
        $this->success('Utilizador criado.');

        return $this->redirect('users.index');
    }

    public function edit(Request $request): Response
    {
        $user = $this->find($request);

        return $this->render('Users::form', [
            'title'     => 'Editar utilizador',
            'user'      => $user,
            'values'    => $this->withOldInput([
                'name' => $user['name'], 'username' => $user['username'], 'email' => (string) $user['email'], 'role' => $user['role'],
                'is_active' => (int) $user['is_active'] === 1 ? '1' : '',
            ]),
            'minLength' => $this->policy->minLength(),
        ]);
    }

    public function update(Request $request): Response
    {
        $user = $this->find($request);
        $this->service->update((int) $user['id'], (int) $this->auth->id(), $request->post());
        $this->success('Utilizador actualizado.');

        return $this->redirect('users.index');
    }

    /** @return array<string,mixed> */
    private function find(Request $request): array
    {
        return $this->users->find($request->paramInt('id')) ?? throw new HttpException(404);
    }
}
