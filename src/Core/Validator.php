<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /** @var array<string, list<string>> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     */
    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $ruleList = explode('|', $ruleString);

            foreach ($ruleList as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

                match ($name) {
                    'required' => $this->checkRequired($field, $value),
                    'email' => $this->checkEmail($field, $value),
                    'min' => $this->checkMin($field, $value, (int) $param),
                    'max' => $this->checkMax($field, $value, (int) $param),
                    'numeric' => $this->checkNumeric($field, $value),
                    'phone' => $this->checkPhone($field, $value),
                    'in' => $this->checkIn($field, $value, explode(',', (string) $param)),
                    'confirmed' => $this->checkConfirmed($field, $value, $data[$field . '_confirmation'] ?? null),
                    default => null,
                };
            }
        }

        return $this->errors === [];
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $messages) {
            if ($messages !== []) {
                return $messages[0];
            }
        }
        return null;
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    private function checkRequired(string $field, mixed $value): void
    {
        if ($value === null || (is_string($value) && trim($value) === '') || $value === []) {
            $this->addError($field, "Le champ {$field} est obligatoire.");
        }
    }

    private function checkEmail(string $field, mixed $value): void
    {
        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "L'adresse email est invalide.");
        }
    }

    private function checkMin(string $field, mixed $value, int $min): void
    {
        if (is_string($value) && $value !== '' && mb_strlen($value) < $min) {
            $this->addError($field, "Le champ {$field} doit contenir au moins {$min} caractères.");
        }
    }

    private function checkMax(string $field, mixed $value, int $max): void
    {
        if (is_string($value) && mb_strlen($value) > $max) {
            $this->addError($field, "Le champ {$field} ne doit pas dépasser {$max} caractères.");
        }
    }

    private function checkNumeric(string $field, mixed $value): void
    {
        if ($value !== null && $value !== '' && !is_numeric($value)) {
            $this->addError($field, "Le champ {$field} doit être numérique.");
        }
    }

    private function checkPhone(string $field, mixed $value): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }

        $raw = trim((string) $value);
        if (preg_match('/^\+?[0-9\s\-().]+$/', $raw) !== 1) {
            $this->addError($field, 'Le numéro de téléphone ne doit contenir que des chiffres (et un + optionnel).');
            return;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        $len = strlen($digits);
        if ($len < 8 || $len > 15) {
            $this->addError($field, 'Le numéro de téléphone doit contenir entre 8 et 15 chiffres.');
        }
    }

    public static function normalizePhone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if ($digits === '') {
            return null;
        }

        return ($hasPlus ? '+' : '') . $digits;
    }

    /**
     * @param list<string> $allowed
     */
    private function checkIn(string $field, mixed $value, array $allowed): void
    {
        if ($value !== null && $value !== '' && !in_array((string) $value, $allowed, true)) {
            $this->addError($field, "La valeur du champ {$field} n'est pas autorisée.");
        }
    }

    private function checkConfirmed(string $field, mixed $value, mixed $confirmation): void
    {
        if ($value !== $confirmation) {
            $this->addError($field, "La confirmation du champ {$field} ne correspond pas.");
        }
    }
}
