<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Simple server-side input validator returning Vietnamese field errors.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        $str = is_string($value) ? trim($value) : (string) ($value ?? '');
        if ($str === '') {
            $this->errors[$field] = "{$label} không được để trống.";
        }
        return $this;
    }

    public function email(string $field, string $value, string $label = 'Email'): self
    {
        $v = trim($value);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "{$label} không đúng định dạng.";
        }
        return $this;
    }

    public function minLength(string $field, string $value, int $min, string $label): self
    {
        if (mb_strlen($value, 'UTF-8') < $min) {
            $this->errors[$field] = "{$label} phải có ít nhất {$min} ký tự.";
        }
        return $this;
    }

    public function maxLength(string $field, string $value, int $max, string $label): self
    {
        if (mb_strlen($value, 'UTF-8') > $max) {
            $this->errors[$field] = "{$label} không được vượt quá {$max} ký tự.";
        }
        return $this;
    }

    public function positiveNumber(string $field, mixed $value, string $label): self
    {
        if (!is_numeric($value) || (float) $value <= 0) {
            $this->errors[$field] = "{$label} phải lớn hơn 0.";
        }
        return $this;
    }

    public function nonNegativeNumber(string $field, mixed $value, string $label): self
    {
        if (!is_numeric($value) || (float) $value < 0) {
            $this->errors[$field] = "{$label} không được nhỏ hơn 0.";
        }
        return $this;
    }

    /**
     * @param string[] $allowed
     */
    public function inArray(string $field, string $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "{$label} không hợp lệ.";
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
