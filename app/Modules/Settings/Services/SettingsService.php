<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Repositories\SettingRepository;

/**
 * Definições da empresa e dos documentos (guardadas na base de dados), com valores
 * por defeito extraídos dos modelos originais da EDMO Africa Trading.
 */
final class SettingsService
{
    /** @var array<string,string> */
    public const DEFAULTS = [
        'company_name'    => 'EDMO Africa Trading, Lda',
        'company_address' => 'Av. Marginal, Nº 9149A, Triunfo, Cowork7, Maputo',
        'company_phone'   => '+258 84 486 2630 & +277 3577 6411',
        'company_email'   => 'geral@edmoafricatrading.com',
        'company_website' => 'www.edmoafricatrading.com',
        'company_nuit'    => '401586644',
        'company_alvara'  => '54896/11/01/GR/2023',
        'currency'        => 'MT',
        'vat_rate'        => '16,00',
        'due_days'        => '30',
        'receipt_prefix'  => 'EDMOREC',
        'delivery_prefix' => 'EDMOENT',
        'number_padding'  => '5',
        'legal_line1'     => 'Documento Processado por Computador',
        'legal_line2'     => 'Sistema de Facturação EDMO Africa Trading',
        'receipt_note'    => 'Este recibo confirma a recepção do valor acima indicado e não substitui a factura correspondente.',
        'delivery_note'   => 'Por favor confirme a quantidade e o estado dos artigos no acto da entrega. Qualquer divergência deve ser assinalada abaixo antes da assinatura.',
        'banks'           => '[{"name":"BCI","holder":"EDMO AFRICA TRADING LDA","account":"24694279510001","nib":"000800004694279510113"},{"name":"FNB","holder":"EDMO AFRICA TRADING LDA","account":"4670022710001","nib":"001400004670022710185"}]',
        'logo_file'       => '',
    ];

    /** @var array<string,string>|null */
    private ?array $cache = null;

    public function __construct(private SettingRepository $repository)
    {
    }

    /** @return array<string,string> */
    public function all(): array
    {
        return $this->cache ??= array_replace(self::DEFAULTS, $this->repository->all());
    }

    public function get(string $key): string
    {
        return $this->all()[$key] ?? '';
    }

    /** @return list<array{name:string,holder:string,account:string,nib:string}> */
    public function banks(): array
    {
        $decoded = json_decode($this->get('banks'), true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /** @param array<string,string> $values */
    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS)) {
                $this->repository->set($key, $value);
            }
        }
        $this->cache = null;
    }

    /** Valores por defeito do instalador. */
    public function seedDefaults(): void
    {
        $this->save(self::DEFAULTS);
    }
}
