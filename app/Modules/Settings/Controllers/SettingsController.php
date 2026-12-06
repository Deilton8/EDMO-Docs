<?php

declare(strict_types=1);

namespace App\Modules\Settings\Controllers;

use App\Core\Config;
use App\Core\Exceptions\ValidationException;
use App\Core\Http\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Documents\Enums\DocumentType;
use App\Modules\Documents\Services\SequenceService;
use App\Modules\Settings\Services\SettingsService;
use App\Support\Format;
use App\Support\Money;

final class SettingsController extends Controller
{
    private const MAX_LOGO_BYTES = 1_048_576; // 1 MB

    public function __construct(
        View $view,
        Session $session,
        UrlGenerator $url,
        private SettingsService $settings,
        private SequenceService $sequences,
        private AuditLogger $audit,
        private Config $config
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        $values = $this->withOldInput($this->settings->all());
        $banks = $this->session->flashed('old') !== null ? $this->banksFromInput((array) $this->session->flashed('old')) : $this->settings->banks();

        return $this->render('Settings::index', [
            'title'    => 'Definições',
            'values'   => $values,
            'banks'    => $banks ?: [['name' => '', 'holder' => '', 'account' => '', 'nib' => '']],
            'year'     => (int) date('Y'),
            'next'     => [
                'invoice'  => $this->sequences->peek(DocumentType::Invoice, (int) date('Y')),
                'receipt'  => $this->sequences->peek(DocumentType::Receipt, (int) date('Y')),
                'delivery' => $this->sequences->peek(DocumentType::Delivery, (int) date('Y')),
            ],
        ]);
    }

    public function update(Request $request): Response
    {
        $input = $request->post();

        $data = Validator::make($input, [
            'company_name'    => 'required|string|max:190',
            'company_address' => 'string|max:255',
            'company_phone'   => 'string|max:120',
            'company_email'   => 'email|max:190',
            'company_website' => 'string|max:120',
            'company_nuit'    => 'string|max:30',
            'company_alvara'  => 'string|max:60',
            'currency'        => 'required|string|max:8',
            'vat_rate'        => ['required', fn ($v): ?string => Money::parseRate($v) === null ? 'A taxa de IVA deve estar entre 0 e 100.' : null],
            'due_days'        => ['required', fn ($v): ?string => (filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 365]]) === false) ? 'O prazo de vencimento deve estar entre 0 e 365 dias.' : null],
            'receipt_prefix'  => ['string', fn ($v): ?string => preg_match('/^[A-Za-z0-9_\-]{0,12}$/', (string) $v) === 1 ? null : 'O prefixo só pode ter letras, números, "-" e "_" (máx. 12).'],
            'delivery_prefix' => ['string', fn ($v): ?string => preg_match('/^[A-Za-z0-9_\-]{0,12}$/', (string) $v) === 1 ? null : 'O prefixo só pode ter letras, números, "-" e "_" (máx. 12).'],
            'number_padding'  => ['required', fn ($v): ?string => (filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]) === false) ? 'Use entre 1 e 10 dígitos.' : null],
            'legal_line1'     => 'string|max:120',
            'legal_line2'     => 'string|max:120',
            'receipt_note'    => 'string|max:600',
            'delivery_note'   => 'string|max:600',
        ], [
            'company_name' => 'nome da empresa', 'company_email' => 'e-mail', 'currency' => 'moeda', 'vat_rate' => 'taxa de IVA',
        ]);

        $errors = $data->errors();
        $values = $data->validated();

        $banks = $this->banksFromInput($input);
        $logo = $this->handleLogoUpload($request, $errors);
        $sequenceChanges = $this->readSequenceChanges($input, $errors);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $store = array_map(static fn ($v): string => (string) $v, $values);
        $store['vat_rate'] = Money::formatRate((int) Money::parseRate($values['vat_rate']));
        $store['banks'] = (string) json_encode($banks, JSON_UNESCAPED_UNICODE);
        if ($logo !== null) {
            $this->deleteLogo();
            $store['logo_file'] = $logo;
        }
        $this->settings->save($store);

        foreach ($sequenceChanges as [$type, $next]) {
            $this->sequences->setNext($type, (int) date('Y'), $next);
        }

        $this->audit->log('settings_update', 'settings', null);
        $this->success('Definições guardadas.');

        return $this->redirect('settings.index');
    }

    /**
     * @param array<string,mixed> $input
     * @return list<array{name:string,holder:string,account:string,nib:string}>
     */
    private function banksFromInput(array $input): array
    {
        $names = (array) ($input['bank_name'] ?? []);
        $banks = [];

        foreach ($names as $i => $name) {
            $row = [
                'name'    => mb_substr(Format::squish((string) Validator::clean($name)), 0, 60),
                'holder'  => mb_substr(Format::squish((string) Validator::clean(((array) ($input['bank_holder'] ?? []))[$i] ?? '')), 0, 120),
                'account' => mb_substr(Format::squish((string) Validator::clean(((array) ($input['bank_account'] ?? []))[$i] ?? '')), 0, 40),
                'nib'     => mb_substr(Format::squish((string) Validator::clean(((array) ($input['bank_nib'] ?? []))[$i] ?? '')), 0, 40),
            ];
            if ($row['name'] !== '') {
                $banks[] = $row;
            }
        }

        return array_slice($banks, 0, 6);
    }

    /**
     * @param array<string,list<string>> $errors
     * @return list<array{0:DocumentType,1:int}>
     */
    private function readSequenceChanges(array $input, array &$errors): array
    {
        $changes = [];
        $year = (int) date('Y');

        foreach (['invoice' => DocumentType::Invoice, 'receipt' => DocumentType::Receipt, 'delivery' => DocumentType::Delivery] as $key => $type) {
            $raw = trim((string) ($input['next_' . $key] ?? ''));
            if ($raw === '' || (int) $raw === $this->sequences->peek($type, $year)) {
                continue;
            }
            $next = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99_999_999]]);
            if ($next === false || $next < $this->sequences->peek($type, $year)) {
                $errors['next_' . $key][] = 'O próximo número não pode ser inferior ao último já emitido.';
                continue;
            }
            $changes[] = [$type, $next];
        }

        return $changes;
    }

    /**
     * Valida e guarda o logótipo (PNG/JPEG até 1 MB). Devolve o nome do ficheiro ou null.
     *
     * @param array<string,list<string>> $errors
     */
    private function handleLogoUpload(Request $request, array &$errors): ?string
    {
        $file = $request->file('logo');
        if ($file === null) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            $errors['logo'][] = 'Não foi possível carregar o ficheiro.';

            return null;
        }
        if ((int) $file['size'] > self::MAX_LOGO_BYTES) {
            $errors['logo'][] = 'O logótipo não pode ter mais de 1 MB.';

            return null;
        }

        $info = @getimagesize((string) $file['tmp_name']);
        $extensions = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'];
        if ($info === false || !isset($extensions[$info[2]]) || $info[0] > 3000 || $info[1] > 3000) {
            $errors['logo'][] = 'Use uma imagem PNG ou JPEG (até 3000 × 3000 píxeis).';

            return null;
        }

        $dir = $this->config->storagePath('uploads');
        $name = 'logo-' . bin2hex(random_bytes(8)) . '.' . $extensions[$info[2]];
        if (!is_dir($dir) || !move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            $errors['logo'][] = 'Não foi possível guardar o logótipo (verifique as permissões da pasta storage/uploads).';

            return null;
        }

        return $name;
    }

    private function deleteLogo(): void
    {
        $current = basename($this->settings->get('logo_file'));
        $path = $this->config->storagePath('uploads/' . $current);
        if ($current !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}
