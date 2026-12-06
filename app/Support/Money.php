<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aritmética monetária em inteiros (nunca floats), para evitar erros de arredondamento.
 *
 *  - valores em CENTAVOS        (1.234,56 MT  => 123456)
 *  - quantidades em MILÉSIMOS   (1,5 unidades => 1500)
 *  - taxas em PONTOS-BASE       (16,00 %      => 1600)
 *
 * O formato de entrada/saída é o moçambicano: milhares com ".", decimais com ",".
 */
final class Money
{
    /** Limites que garantem que nenhum cálculo ultrapassa PHP_INT_MAX nem as colunas DECIMAL. */
    public const MAX_PRICE_CENTS = 9_999_999_999;      // 99.999.999,99
    public const MAX_QUANTITY_MILLI = 99_999_999;      // 99.999,999
    public const MAX_TOTAL_CENTS = 99_999_999_999_999; // ~1 bilião

    /** Converte texto digitado em centavos; null se inválido. Vazio => null. */
    public static function parse(mixed $text): ?int
    {
        return self::parseScaled($text, 2);
    }

    /** Converte texto digitado em milésimos; null se inválido. */
    public static function parseQuantity(mixed $text): ?int
    {
        return self::parseScaled($text, 3);
    }

    /** Converte "16", "16,5" ou "16.50" em pontos-base (0–10000); null se inválido. */
    public static function parseRate(mixed $text): ?int
    {
        $basis = self::parseScaled($text, 2);

        return ($basis !== null && $basis <= 10_000) ? $basis : null;
    }

    /** 123456 => "1.234,56" */
    public static function format(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign . number_format(intdiv($cents, 100), 0, '', '.') . ',' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /** 1500 => "1,5"; 2000 => "2"; 1250 => "1,25" */
    public static function formatQuantity(int $milli): string
    {
        $whole = number_format(intdiv(abs($milli), 1000), 0, '', '.');
        $fraction = rtrim(str_pad((string) (abs($milli) % 1000), 3, '0', STR_PAD_LEFT), '0');

        return ($milli < 0 ? '-' : '') . $whole . ($fraction !== '' ? ',' . $fraction : '');
    }

    /** 1600 => "16,00" */
    public static function formatRate(int $basisPoints): string
    {
        return intdiv($basisPoints, 100) . ',' . str_pad((string) ($basisPoints % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Valor DECIMAL do MySQL ("1234.50") => centavos. */
    public static function fromDb(string|int|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return self::parseScaled(str_replace('.', ',', (string) $value), 2, true) ?? 0;
    }

    /** Centavos => texto DECIMAL do MySQL. */
    public static function toDb(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign . intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Milésimos => texto DECIMAL(12,3) do MySQL. */
    public static function quantityToDb(int $milli): string
    {
        return intdiv($milli, 1000) . '.' . str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT);
    }

    /** Valor DECIMAL(12,3) do MySQL => milésimos. */
    public static function quantityFromDb(string|int|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return self::parseScaled(str_replace('.', ',', (string) $value), 3, true) ?? 0;
    }

    /** Total de uma linha: quantidade × preço, arredondado ao centavo (meio para cima). */
    public static function lineTotal(int $quantityMilli, int $priceCents): int
    {
        return intdiv($quantityMilli * $priceCents + 500, 1000);
    }

    /** Percentagem de um valor (ex.: IVA), arredondada ao centavo. */
    public static function percentOf(int $cents, int $basisPoints): int
    {
        return intdiv($cents * $basisPoints + 5000, 10_000);
    }

    /**
     * @param bool $dbFormat true para texto "1234.567" vindo da base de dados (ponto = decimal)
     */
    private static function parseScaled(mixed $text, int $scale, bool $dbFormat = false): ?int
    {
        if (is_int($text)) {
            return $text >= 0 ? $text * (10 ** $scale) : null;
        }
        if (!is_string($text)) {
            return null;
        }

        $value = str_replace(["\u{00A0}", ' '], '', trim($text));
        if ($value === '' || preg_match('/^\d[\d.,]*$/', $value) !== 1) {
            return null;
        }

        if (str_contains($value, ',')) {
            // A vírgula é sempre o separador decimal; os pontos são milhares.
            if (substr_count($value, ',') > 1) {
                return null;
            }
            [$integer, $fraction] = explode(',', $value);
            $integer = str_replace('.', '', $integer);
        } elseif (str_contains($value, '.')) {
            // Só pontos: "12.5" é decimal; "1.234" e "1.234.567" são milhares.
            $groups = explode('.', $value);
            $looksDecimal = count($groups) === 2 && (strlen($groups[1]) <= 2 || $dbFormat);
            if ($looksDecimal) {
                [$integer, $fraction] = $groups;
            } else {
                $integer = implode('', $groups);
                $fraction = '';
            }
        } else {
            $integer = $value;
            $fraction = '';
        }

        if ($integer === '' || strlen($integer) > 12 || !ctype_digit($integer) || ($fraction !== '' && !ctype_digit($fraction))) {
            return null;
        }

        $padded = str_pad($fraction, $scale + 1, '0');
        $result = (int) ($integer . substr($padded, 0, $scale));
        if ((int) $padded[$scale] >= 5) {
            $result++;
        }

        return $result;
    }
}
