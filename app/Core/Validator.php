<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\ValidationException;
use Closure;

/**
 * Validação declarativa. Regras: required, nullable, string, int, email,
 * date, max:N, min:N, in:a,b, confirmed, ou um Closure(value,data):?string.
 */
final class Validator
{
    /** @var array<string,list<string>> */
    private array $errors = [];

    /** @var array<string,mixed> */
    private array $clean = [];

    /**
     * @param array<string,mixed> $data
     * @param array<string,string|list<string|Closure>> $rules
     * @param array<string,string> $labels
     */
    private function __construct(private array $data, private array $rules, private array $labels)
    {
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,string|list<string|Closure>> $rules
     * @param array<string,string> $labels nomes legíveis dos campos para as mensagens
     */
    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self($data, $rules, $labels);
        $validator->run();

        return $validator;
    }

    /**
     * Valida e devolve os dados limpos, ou lança ValidationException.
     *
     * @param array<string,mixed> $data
     * @param array<string,string|list<string|Closure>> $rules
     * @param array<string,string> $labels
     * @return array<string,mixed>
     */
    public static function validate(array $data, array $rules, array $labels = []): array
    {
        $validator = self::make($data, $rules, $labels);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }

        return $validator->validated();
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string,list<string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string,mixed> */
    public function validated(): array
    {
        return $this->clean;
    }

    /** Remove caracteres de controlo e apara espaços. */
    public static function clean(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value));
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $definition) {
            $rules = is_string($definition) ? explode('|', $definition) : $definition;
            $value = self::clean($this->data[$field] ?? null);
            $this->clean[$field] = $value;

            $isEmpty = $value === null || $value === '';
            if ($isEmpty && !in_array('required', $rules, true)) {
                $this->clean[$field] = $value ?? '';
                continue;
            }

            foreach ($rules as $rule) {
                $message = $rule instanceof Closure
                    ? $rule($value, $this->data)
                    : $this->check((string) $rule, $field, $value);

                if ($message !== null) {
                    $this->errors[$field][] = $message;
                    break;
                }
            }
        }
    }

    private function check(string $rule, string $field, mixed $value): ?string
    {
        [$name, $argument] = array_pad(explode(':', $rule, 2), 2, '');
        $label = $this->labels[$field] ?? $field;
        $length = is_string($value) ? mb_strlen($value) : 0;

        return match ($name) {
            'required' => ($value === null || $value === '') ? "O campo {$label} é obrigatório." : null,
            'string'   => is_string($value) ? null : "O campo {$label} é inválido.",
            'int'      => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "O campo {$label} deve ser um número inteiro.",
            'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? null : "Indique um e-mail válido em {$label}.",
            'date'     => $this->isDate((string) $value) ? null : "Indique uma data válida em {$label}.",
            'max'      => $length > (int) $argument ? "O campo {$label} não pode ter mais de {$argument} caracteres." : null,
            'min'      => $length < (int) $argument ? "O campo {$label} deve ter pelo menos {$argument} caracteres." : null,
            'in'       => in_array((string) $value, explode(',', $argument), true) ? null : "O valor de {$label} não é permitido.",
            'confirmed' => ($this->data[$field . '_confirmation'] ?? null) === ($this->data[$field] ?? null)
                ? null : "A confirmação de {$label} não coincide.",
            default    => throw new \InvalidArgumentException("Regra desconhecida: {$name}"),
        };
    }

    private function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
