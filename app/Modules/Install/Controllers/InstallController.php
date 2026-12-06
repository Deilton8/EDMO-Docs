<?php

declare(strict_types=1);

namespace App\Modules\Install\Controllers;

use App\Core\Config;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Auth\Services\PasswordPolicy;
use App\Modules\Install\Services\Installer;
use App\Modules\Users\Services\UserService;

final class InstallController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        UrlGenerator $url,
        private Installer $installer,
        private Config $config,
        private PasswordPolicy $policy
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        $this->guard();

        return $this->render('Install::index', [
            'layout'       => 'shared::layouts/auth',
            'title'        => 'Instalação',
            'requirements' => $this->installer->requirements(),
            'ready'        => $this->installer->requirementsMet(),
            'minLength'    => $this->policy->minLength(),
            'values'       => $this->withOldInput([
                'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '',
                'admin_name' => '', 'admin_username' => 'admin', 'admin_email' => '',
            ]),
        ]);
    }

    public function store(Request $request): Response
    {
        $this->guard();
        if (!$this->installer->requirementsMet()) {
            throw ValidationException::field('requirements', 'Resolva primeiro os requisitos assinalados a vermelho.');
        }

        $input = $request->post();
        $data = Validator::make($input, [
            'db_host'     => 'required|string|max:190',
            'db_port'     => 'required|int',
            'db_name'     => 'required|string|max:64',
            'db_user'     => 'required|string|max:64',
            'admin_name'  => 'required|string|max:120',
            'admin_username' => ['required', UserService::usernameRule()],
            'admin_email' => 'email|max:190',
        ], ['db_host' => 'anfitrião', 'db_port' => 'porta', 'db_name' => 'base de dados', 'db_user' => 'utilizador da base de dados', 'admin_name' => 'nome', 'admin_username' => 'nome de utilizador', 'admin_email' => 'e-mail']);

        $errors = $data->errors();
        $password = (string) $request->input('admin_password', '');
        if (($message = $this->policy->check($password)) !== null) {
            $errors['admin_password'][] = $message;
        } elseif ($password !== (string) $request->input('admin_password_confirmation', '')) {
            $errors['admin_password_confirmation'][] = 'A confirmação não coincide.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $v = $data->validated();
        $this->installer->install(
            ['host' => (string) $v['db_host'], 'port' => (int) $v['db_port'], 'name' => (string) $v['db_name'], 'user' => (string) $v['db_user'], 'pass' => (string) $request->input('db_pass', '')],
            ['name' => (string) $v['admin_name'], 'username' => (string) $v['admin_username'], 'email' => (string) $v['admin_email'], 'password' => $password],
            $this->policy->hash(...)
        );

        $this->success('Instalação concluída! Inicie sessão com a conta de administrador que acabou de criar.');

        return $this->redirect('auth.login');
    }

    /** Depois de instalado, o instalador desaparece (404). */
    private function guard(): void
    {
        if ($this->config->isInstalled()) {
            throw new HttpException(404);
        }
    }
}
