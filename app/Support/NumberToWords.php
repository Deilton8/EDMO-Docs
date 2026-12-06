<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Valor por extenso em português europeu (usado em Moçambique):
 * 123456 centavos => "Mil duzentos e trinta e quatro meticais e cinquenta e seis centavos".
 */
final class NumberToWords
{
    private const UNITS = [
        'zero', 'um', 'dois', 'três', 'quatro', 'cinco', 'seis', 'sete', 'oito', 'nove', 'dez',
        'onze', 'doze', 'treze', 'catorze', 'quinze', 'dezasseis', 'dezassete', 'dezoito', 'dezanove',
    ];

    private const TENS = [2 => 'vinte', 'trinta', 'quarenta', 'cinquenta', 'sessenta', 'setenta', 'oitenta', 'noventa'];

    private const HUNDREDS = [
        1 => 'cento', 'duzentos', 'trezentos', 'quatrocentos', 'quinhentos',
        'seiscentos', 'setecentos', 'oitocentos', 'novecentos',
    ];

    /** Maior valor suportado (em unidades inteiras): 999.999.999.999. */
    public const MAX = 999_999_999_999;

    public static function currency(
        int $cents,
        string $singular = 'metical',
        string $plural = 'meticais',
        string $minorSingular = 'centavo',
        string $minorPlural = 'centavos'
    ): string {
        $cents = max(0, $cents);
        $whole = intdiv($cents, 100);
        $fraction = $cents % 100;

        if ($whole > self::MAX) {
            return '';
        }

        $parts = [];
        if ($whole > 0 || $fraction === 0) {
            $connector = ($whole >= 1_000_000 && $whole % 1_000_000 === 0) ? ' de ' : ' ';
            $parts[] = self::integer($whole) . $connector . ($whole === 1 ? $singular : $plural);
        }
        if ($fraction > 0) {
            $parts[] = self::integer($fraction) . ' ' . ($fraction === 1 ? $minorSingular : $minorPlural);
        }

        return Format::ucfirst(implode(' e ', $parts));
    }

    public static function integer(int $number): string
    {
        if ($number === 0) {
            return self::UNITS[0];
        }

        // Cada bloco: [valor do bloco, texto, valor posicional completo]
        $chunks = [];
        $billions = intdiv($number, 1_000_000_000);
        $millions = intdiv($number % 1_000_000_000, 1_000_000);
        $thousands = intdiv($number % 1_000_000, 1_000);
        $rest = $number % 1_000;

        if ($billions > 0) {
            $chunks[] = [$billions * 1_000_000_000, ($billions === 1 ? 'mil' : self::belowThousand($billions) . ' mil') . ' milhões'];
        }
        if ($millions > 0) {
            $chunks[] = [$millions * 1_000_000, $millions === 1 ? 'um milhão' : self::belowThousand($millions) . ' milhões'];
        }
        if ($thousands > 0) {
            $chunks[] = [$thousands * 1_000, $thousands === 1 ? 'mil' : self::belowThousand($thousands) . ' mil'];
        }
        if ($rest > 0) {
            $chunks[] = [$rest, self::belowThousand($rest)];
        }

        $last = array_pop($chunks);
        $text = '';
        foreach ($chunks as [$value, $words]) {
            $text .= $words . ($value >= 1_000_000 ? ', ' : ' ');
        }

        if ($text === '') {
            return $last[1];
        }

        // Usa "e" antes do último bloco se este for < 100 ou múltiplo de 100.
        $takesAnd = $last[0] < 100 || $last[0] % 100 === 0;
        if ($takesAnd) {
            $text = rtrim($text, ', ') . ' e ';
        }

        return $text . $last[1];
    }

    private static function belowThousand(int $n): string
    {
        if ($n === 100) {
            return 'cem';
        }

        $hundreds = intdiv($n, 100);
        $rest = $n % 100;
        $parts = [];

        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds];
        }
        if ($rest > 0) {
            $parts[] = $rest < 20
                ? self::UNITS[$rest]
                : self::TENS[intdiv($rest, 10)] . ($rest % 10 > 0 ? ' e ' . self::UNITS[$rest % 10] : '');
        }

        return implode(' e ', $parts);
    }
}
