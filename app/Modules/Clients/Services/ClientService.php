<?php

declare(strict_types=1);

namespace App\Modules\Clients\Services;

use App\Core\Validator;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Clients\Repositories\ClientRepository;

final class ClientService
{
    public function __construct(private ClientRepository $clients, private AuditLogger $audit)
    {
    }

    /** @param array<string,mixed> $input */
    public function create(array $input): int
    {
        $id = $this->clients->create($this->validate($input));
        $this->audit->log('client_create', 'client', $id, (string) ($input['name'] ?? ''));

        return $id;
    }

    /** @param array<string,mixed> $input */
    public function update(int $id, array $input): void
    {
        $this->clients->update($id, $this->validate($input));
        $this->audit->log('client_update', 'client', $id, (string) ($input['name'] ?? ''));
    }

    public function delete(int $id): void
    {
        $client = $this->clients->find($id);
        $this->clients->delete($id);
        $this->audit->log('client_delete', 'client', $id, (string) ($client['name'] ?? ''));
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,string>
     */
    private function validate(array $input): array
    {
        $data = Validator::validate($input, [
            'name'    => 'required|string|max:190',
            'nuit'    => 'string|max:30',
            'address' => 'string|max:255',
            'city'    => 'string|max:100',
            'mobile'  => 'string|max:40',
            'phone'   => 'string|max:40',
            'email'   => 'email|max:190',
            'notes'   => 'string|max:500',
        ], [
            'name' => 'nome', 'nuit' => 'NUIT', 'address' => 'endereço', 'city' => 'cidade',
            'mobile' => 'telemóvel', 'phone' => 'telefone', 'email' => 'e-mail', 'notes' => 'notas',
        ]);

        return array_map(static fn ($v): string => (string) $v, $data);
    }
}
