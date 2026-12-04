<?php

declare(strict_types=1);

namespace Farmtech\Core;

use DateTimeImmutable;

final class Validator
{
    public const DETAIL_LIMIT = 50;

    public static function uuid(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/iD', $value) === 1;
    }

    public static function date(mixed $value): bool
    {
        if (!is_string($value) || preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $value) !== 1) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public static function fields(array $fields, array $input): array
    {
        $values = [];
        $errors = [];
        foreach ($fields as $name => $field) {
            $raw = $input[$name] ?? '';
            $value = is_string($raw) ? trim($raw) : '';
            $values[$name] = $value === '' ? null : $value;
            if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8') || str_contains($raw, "\0")) {
                $errors[$name] = 'Nilai tidak valid.';
                continue;
            }
            if ($value === '') {
                if ($field['required']) {
                    $errors[$name] = 'Kolom ini wajib diisi.';
                }
                continue;
            }
            $error = match ($field['type']) {
                'date' => self::date($value) ? null : 'Masukkan tanggal yang valid.',
                'select' => self::validOption($value, $field) ? null : 'Pilih nilai yang tersedia.',
                'number' => self::numberError($value, $field),
                default => mb_strlen($value) <= self::textLimit($field['type'])
                    ? null : 'Teks terlalu panjang atau berisi karakter tidak valid.',
            };
            if ($error !== null) {
                $errors[$name] = $error;
            }
        }

        return [$values, $errors];
    }

    public static function textLimit(string $type): int
    {
        return $type === 'textarea' ? 2000 : 250;
    }

    private static function validOption(string $value, array $field): bool
    {
        return isset($field['options']) ? array_key_exists($value, $field['options']) : self::uuid($value);
    }

    private static function numberError(string $value, array $field): ?string
    {
        $scale = $field['scale'];
        $format = '/^\d{1,' . $field['digits'] . '}' . ($scale ? '(?:\.\d{1,' . $scale . '})?' : '') . '$/D';
        if (preg_match($format, $value) !== 1 || ($scale === 0 && (int) $value > 2147483647)) {
            return $scale ? "Masukkan angka dengan maksimal {$scale} desimal dalam batas yang diizinkan." : 'Masukkan bilangan bulat yang valid.';
        }
        if ($field['positive'] && trim($value, '0.') === '') {
            return 'Nilai harus lebih dari nol.';
        }
        return null;
    }
}
