<?php

declare(strict_types=1);

namespace App\Modules\Users\Services;

use App\Core\Exceptions\ValidationException;
use App\Core\Validator;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Auth\Services\PasswordPolicy;
use App\Modules\Users\Repositories\UserRepository;

final class UserService
{
    public function __construct(
        private UserRepository $users,
        private PasswordPolicy $policy,
        private AuditLogger $audit
    ) {
    }

    /** @param array<string,mixed> $input */
    public function create(array $input): int
    {
        $data = $this->validate($input, null, true);
        $id = $this->users->create($data['name'], $data['username'], $data['email'], $this->policy->hash($data['password']), $data['role'], $data['is_active']);
        $this->audit->log('user_create', 'user', $id, $data['username']);

        return $id;
    }

    /** @param array<string,mixed> $input */
    public function update(int $id, int $actingUserId, array $input): void
    {
        $data = $this->validate($input, $id, false);

        if ($id === $actingUserId && (!$data['is_active'] || $data['role'] !== 'admin')) {
            throw ValidationException::field('role', 'Não pode desactivar nem retirar o perfil de administrador a si próprio.');
        }
        if (($data['role'] !== 'admin' || !$data['is_active']) && $this->users->countActiveAdmins($id) === 0) {
            throw ValidationException::field('role', 'Tem de existir pelo menos um administrador activo.');
        }

        $this->users->update($id, $data['name'], $data['username'], $data['email'], $data['role'], $data['is_active']);
        if ($data['password'] !== '') {
            $this->users->updatePassword($id, $this->policy->hash($data['password']));
        }
        $this->audit->log('user_update', 'user', $id, $data['username']);
    }

    /**
     * @param array<string,mixed> $input
     * @return array{name:string,username:string,email:string,role:string,is_active:bool,password:string}
     */
    private function validate(array $input, ?int $id, bool $passwordRequired): array
    {
        $rules = [
            'name'  => 'required|string|max:120',
            'username' => ['required', self::usernameRule(), fn ($v): ?string => $this->users->usernameTaken((string) $v, $id) ? 'Este nome de utilizador já está em uso.' : null],
            'email' => ['email', 'max:190', fn ($v): ?string => ($v !== '' && $this->users->emailTaken((string) $v, $id)) ? 'Este e-mail já está em uso.' : null],
            'role'  => 'required|in:admin,operator',
        ];
        $data = Validator::validate($input, $rules, ['name' => 'nome', 'username' => 'nome de utilizador', 'email' => 'e-mail', 'role' => 'perfil']);

        $password = (string) ($input['password'] ?? '');
        if ($passwordRequired || $password !== '') {
            $message = $this->policy->check($password);
            if ($message !== null) {
                throw ValidationException::field('password', $message);
            }
        }

        return [
            'name'      => (string) $data['name'],
            'username'  => mb_strtolower((string) $data['username']),
            'email'     => mb_strtolower((string) $data['email']),
            'role'      => (string) $data['role'],
            'is_active' => !empty($input['is_active']),
            'password'  => $password,
        ];
    }

    /** Nome de utilizador: 3–30 caracteres; letras minúsculas, números, ponto, hífen e sublinhado. */
    public static function usernameRule(): \Closure
    {
        return static fn (mixed $value): ?string => preg_match('/^[a-z0-9][a-z0-9._-]{2,29}$/', mb_strtolower((string) $value)) === 1
            ? null
            : 'O nome de utilizador deve ter 3 a 30 caracteres: letras, números, ponto, hífen ou sublinhado (sem espaços nem acentos).';
    }
}
