<?php

declare(strict_types=1);

namespace App\Helpers;

final class Validation
{
    public static function clean(?string $value): string
    {
        return trim((string) ($value ?? ''));
    }

    public static function isValidLrn(string $lrn): bool
    {
        return (bool) preg_match('/^\d{12}$/', trim($lrn));
    }

    public static function isValidEmail(?string $email): bool
    {
        if ($email === null || trim($email) === '') {
            return false;
        }
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isValidYear(mixed $year, int $min = 1990, int $max = 2040): bool
    {
        if (!is_numeric($year)) {
            return false;
        }
        $yr = (int) $year;
        return $yr >= $min && $yr <= $max;
    }

    public static function isValidExitLevel(string $exitLevel): bool
    {
        return in_array($exitLevel, ['JHS_Completer', 'SHS_Graduate'], true);
    }

    public static function isValidK12Exit(string $exit): bool
    {
        return in_array($exit, [
            'Higher_Education',
            'Employment',
            'Entrepreneurship',
            'Middle_Level_Skills',
            'Unemployed',
        ], true);
    }

    public static function isValidPhone(?string $phone): bool
    {
        if ($phone === null || trim($phone) === '') {
            return true;
        }
        return (bool) preg_match('/^[0-9+\-\s()]{7,25}$/', trim($phone));
    }

    public static function isValidDate(?string $date): bool
    {
        if ($date === null || trim($date) === '') {
            return false;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', trim($date));
        return $dt !== false && $dt->format('Y-m-d') === trim($date);
    }
}
