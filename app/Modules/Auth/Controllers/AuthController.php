<?php

declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Exceptions\ValidationException;
use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\View;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\LoginThrottle;
use App\Modules\Auth\Services\PasswordPolicy;
use App\Modules\Users\Repositories\UserRepository;

final class AuthController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        UrlGenerator $url,
        private AuthService $auth,
        private LoginThrottle $throttle,
        private PasswordPolicy $policy,
        private UserRepository $users,
        private AuditLogger $audit
    ) {
        parent::__construct($view, $session, $url);
    }

    public function showLogin(Request $request): Response
    {
        return $this->render('Auth::login', [
            'layout' => 'shared::layouts/auth',
            'title'  => 'Entrar',
            'username' => (string) $this->session->flashed('login_username', ''),
        ]);
    }

    public function login(Request $request): Response
    {
        $username = mb_strtolower($request->string('username'));
        $password = (string) $request->input('password', '');

        [$result, $user] = $this->auth->attempt($username, $password, $request->ip());

        if ($result === AuthService::RESULT_BLOCKED) {
            $this->failure('Demasiadas tentativas falhadas. Aguarde ' . $this->throttle->windowMinutes() . ' minutos e tente novamente.');
            $this->session->flash('login_username', $username);

            return $this->redirect('auth.login');
        }

        if ($result !== AuthService::RESULT_OK || $user === null) {
            $this->failure('Utilizador ou palavra-passe incorrectos.');
            $this->session->flash('login_username', $username);

            return $this->redirect('auth.login');
        }

        $intended = (string) $this->session->get('intended', '');
        $this->auth->login($user);
        $this->session->forget('intended');
        $this->audit->logAs((int) $user['id'], (string) $user['name'], 'login');

        $safe = preg_match('#^/(?!/)[A-Za-z0-9/_\-]*$#', $intended) === 1 && $intended !== '/entrar';

        return $this->redirectTo($safe ? $intended : '/painel');
    }

    public function logout(Request $request): Response
    {
        $this->audit->log('logout');
        $this->auth->logout();

        return $this->redirect('auth.login');
    }

    public function account(Request $request): Response
    {
        return $this->render('Auth::account', ['title' => 'A minha conta', 'minLength' => $this->policy->minLength()]);
    }

    public function updatePassword(Request $request): Response
    {
        $user = $this->users->find((int) $this->auth->id());
        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('password', '');

        $errors = [];
        if ($user === null || !password_verify($current, (string) $user['password_hash'])) {
            $errors['current_password'][] = 'A palavra-passe actual está incorrecta.';
        }
        if (($message = $this->policy->check($new)) !== null) {
            $errors['password'][] = $message;
        } elseif ($new !== (string) $request->input('password_confirmation', '')) {
            $errors['password_confirmation'][] = 'A confirmação não coincide.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $this->users->updatePassword((int) $user['id'], $this->policy->hash($new));
        $this->session->regenerate();
        $this->audit->log('password_change', 'user', (int) $user['id']);
        $this->success('Palavra-passe alterada com sucesso.');

        return $this->redirect('auth.account');
    }
}
