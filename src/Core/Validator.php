<?php
declare(strict_types=1);

namespace App\Core;

/** Junta los errores de un formulario: el primero de cada campo es el que se muestra. */
final class Validator
{
    private array $errors = [];

    public function check(string $field, bool $isValid, string $message): self
    {
        if (!$isValid && !isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public static function isEmail(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isPhone(string $value): bool
    {
        return strlen(digits($value)) >= 8 && strlen($value) <= 40;
    }

    public static function isDni(string $value): bool
    {
        return preg_match('/^\d{7,8}$/', $value) === 1;
    }
}
