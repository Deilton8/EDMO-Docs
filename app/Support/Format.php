<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Formatação de datas e texto para apresentação (pt-MZ).
 */
final class Format
{
    /** "2026-03-07" => "07/03/2026" */
    public static function date(?string $isoDate): string
    {
        if ($isoDate === null || $isoDate === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($isoDate, 0, 10));

        return $date === false ? '' : $date->format('d/m/Y');
    }

    /** "2026-03-07 14:05:09" => "07/03/2026 14:05" */
    public static function dateTime(?string $isoDateTime): string
    {
        if ($isoDateTime === null || $isoDateTime === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $isoDateTime);

        return $date === false ? '' : $date->format('d/m/Y H:i');
    }

    public static function today(): string
    {
        return date('Y-m-d');
    }

    public static function addDays(string $isoDate, int $days): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $isoDate) ?: new \DateTimeImmutable('today');

        return $date->modify(sprintf('%+d days', $days))->format('Y-m-d');
    }

    /** Primeira letra maiúscula, compatível com UTF-8. */
    public static function ucfirst(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }

    /** Une espaços repetidos e apara. */
    public static function squish(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
