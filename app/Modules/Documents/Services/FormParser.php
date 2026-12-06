<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Core\Exceptions\ValidationException;
use App\Core\Validator;
use App\Support\Format;
use App\Support\Money;

/**
 * Leitura e validação dos campos de formulário comuns aos documentos.
 * Acumula erros e lança uma única ValidationException em throwIfFailed().
 */
final class FormParser
{
    public const MAX_ITEMS = 200;

    /** @var array<string,list<string>> */
    private array $errors = [];

    /** @param array<string,mixed> $input */
    public function __construct(private array $input)
    {
    }

    public function error(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function throwIfFailed(): void
    {
        if ($this->errors !== []) {
            throw new ValidationException($this->errors);
        }
    }

    public function raw(string $key): mixed
    {
        return $this->input[$key] ?? null;
    }

    public function text(string $key, int $max, string $label, bool $required = false, bool $multiline = false): string
    {
        $value = Validator::clean($this->input[$key] ?? '');
        $value = is_string($value) ? $value : '';
        $value = $multiline ? str_replace("\r\n", "\n", $value) : Format::squish($value);

        if ($required && $value === '') {
            $this->error($key, "Indique {$label}.");
        } elseif (mb_strlen($value) > $max) {
            $this->error($key, "{$label} não pode ter mais de {$max} caracteres.");
        }

        return $value;
    }

    public function email(string $key, string $label = 'o e-mail'): string
    {
        $value = $this->text($key, 190, $label);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->error($key, 'Indique um e-mail válido.');
        }

        return $value;
    }

    public function date(string $key, string $label, bool $required = true): ?string
    {
        $value = $this->text($key, 10, $label);
        if ($value === '') {
            if ($required) {
                $this->error($key, "Indique {$label}.");
            }

            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value || (int) $date->format('Y') < 2000) {
            $this->error($key, "{$label} não é uma data válida.");

            return null;
        }

        return $value;
    }

    /** Valor monetário opcional (vazio => 0), em centavos. */
    public function money(string $key, string $label): int
    {
        $text = trim((string) ($this->input[$key] ?? ''));
        if ($text === '') {
            return 0;
        }

        $cents = Money::parse($text);
        if ($cents === null || $cents > Money::MAX_PRICE_CENTS) {
            $this->error($key, "{$label} não é um valor válido.");

            return 0;
        }

        return $cents;
    }

    /** Taxa em pontos-base (0–100 %). */
    public function rate(string $key, string $label, int $default): int
    {
        $text = trim((string) ($this->input[$key] ?? ''));
        if ($text === '') {
            return $default;
        }

        $rate = Money::parseRate($text);
        if ($rate === null) {
            $this->error($key, "{$label} deve estar entre 0 e 100.");

            return $default;
        }

        return $rate;
    }

    /** @param list<string> $allowed */
    public function choice(string $key, array $allowed, string $default, string $label): string
    {
        $value = trim((string) ($this->input[$key] ?? ''));
        if ($value === '') {
            return $default;
        }
        if (!in_array($value, $allowed, true)) {
            $this->error($key, "{$label} inválido.");

            return $default;
        }

        return $value;
    }

    public function positiveInt(string $key): ?int
    {
        $value = $this->input[$key] ?? '';
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? null : $int;
    }

    /**
     * Dados da contraparte (cliente) copiados para o documento.
     *
     * @return array<string,mixed>
     */
    public function party(bool $nameRequired = false): array
    {
        return [
            'client_id'     => $this->positiveInt('client_id'),
            'party_name'    => $this->text('party_name', 190, 'o nome do cliente', $nameRequired),
            'party_nuit'    => $this->text('party_nuit', 30, 'o NUIT'),
            'party_address' => $this->text('party_address', 255, 'o endereço'),
            'party_city'    => $this->text('party_city', 100, 'a cidade'),
            'party_mobile'  => $this->text('party_mobile', 40, 'o telemóvel'),
            'party_phone'   => $this->text('party_phone', 40, 'o telefone'),
            'party_email'   => $this->email('party_email'),
        ];
    }

    /**
     * Linhas de itens a partir de arrays paralelos: item_description[], item_quantity[], item_unit[], item_price[].
     * Linhas totalmente vazias são ignoradas.
     *
     * @return list<array{description:string,quantity:int,unit:string,unit_price:int,line_total:int}>
     */
    public function items(bool $withPrice, bool $withUnit): array
    {
        $descriptions = $this->list('item_description');
        $quantities = $this->list('item_quantity');
        $units = $this->list('item_unit');
        $prices = $this->list('item_price');

        if (count($descriptions) > self::MAX_ITEMS) {
            $this->error('items', 'Demasiadas linhas (máximo ' . self::MAX_ITEMS . ').');

            return [];
        }

        $items = [];
        foreach ($descriptions as $index => $rawDescription) {
            $line = $index + 1;
            $description = Format::squish((string) Validator::clean($rawDescription));
            $quantityText = trim((string) ($quantities[$index] ?? ''));
            $unit = Format::squish((string) Validator::clean($units[$index] ?? ''));
            $priceText = trim((string) ($prices[$index] ?? ''));

            $blank = $description === '' && $unit === ''
                && ($priceText === '' || Money::parse($priceText) === 0)
                && in_array($quantityText, ['', '1'], true);
            if ($blank) {
                continue;
            }

            if ($description === '') {
                $this->error('items', "Linha {$line}: indique a descrição.");
                continue;
            }
            if (mb_strlen($description) > 500) {
                $this->error('items', "Linha {$line}: a descrição é demasiado longa.");
                continue;
            }

            $quantity = Money::parseQuantity($quantityText);
            if ($quantity === null || $quantity <= 0 || $quantity > Money::MAX_QUANTITY_MILLI) {
                $this->error('items', "Linha {$line}: quantidade inválida.");
                continue;
            }

            $price = 0;
            if ($withPrice && $priceText !== '') {
                $price = Money::parse($priceText);
                if ($price === null || $price > Money::MAX_PRICE_CENTS) {
                    $this->error('items', "Linha {$line}: preço inválido.");
                    continue;
                }
            }

            if ($unit !== '' && (!$withUnit || mb_strlen($unit) > 20)) {
                $unit = mb_substr($unit, 0, 20);
            }

            $items[] = [
                'description' => $description,
                'quantity'    => $quantity,
                'unit'        => $withUnit ? $unit : '',
                'unit_price'  => $price,
                'line_total'  => $withPrice ? Money::lineTotal($quantity, $price) : 0,
            ];
        }

        return $items;
    }

    /**
     * Campos adicionais rótulo/valor (ex.: "Nr. PO" → "123"), a partir de {prefix}_label[] e {prefix}_value[].
     *
     * @return list<array{label:string,value:string}>
     */
    public function extras(string $prefix): array
    {
        $labels = $this->list($prefix . '_label');
        $values = $this->list($prefix . '_value');
        $extras = [];

        foreach ($labels as $index => $label) {
            $label = mb_substr(Format::squish((string) Validator::clean($label)), 0, 60);
            $value = mb_substr(Format::squish((string) Validator::clean($values[$index] ?? '')), 0, 255);
            if ($label !== '' && $value !== '') {
                $extras[] = ['label' => $label, 'value' => $value];
            }
        }

        return array_slice($extras, 0, 12);
    }

    /** @return list<string> */
    private function list(string $key): array
    {
        $value = $this->input[$key] ?? [];

        return is_array($value) ? array_values(array_map(static fn ($v): string => is_scalar($v) ? (string) $v : '', $value)) : [];
    }
}
