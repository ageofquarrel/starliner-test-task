<?php

declare(strict_types=1);

namespace App\Validation;

use App\Support\ErrorMessages;

final class TrainRouteRequestValidator
{
    // Russian/Belarusian train numbers are 1-4 digits with an optional 1-3 letter suffix, e.g. "016А", "020У".
    private const TRAIN_PATTERN = '/^[0-9]{1,4}[A-ZА-ЯЁ]{0,3}$/ui';

    // Station codes as used by the Nexta rail service, e.g. 2000000 (Moscow), 2004000 (Saint Petersburg).
    private const STATION_PATTERN = '/^[0-9]{4,8}$/';

    /**
     * @param array<string, mixed> $input
     * @return array{train: string, from: string, to: string, day: int, month: int}
     *
     * @throws ValidationException
     */
    public static function validate(array $input): array
    {
        $errors = [];

        $train = self::str($input['train'] ?? null);
        $from = self::str($input['from'] ?? null);
        $to = self::str($input['to'] ?? null);
        $day = self::int($input['day'] ?? null);
        $month = self::int($input['month'] ?? null);

        if ($train === '') {
            $errors['train'] = ErrorMessages::TRAIN_REQUIRED;
        } elseif (!preg_match(self::TRAIN_PATTERN, $train)) {
            $errors['train'] = ErrorMessages::TRAIN_INVALID;
        }

        if ($from === '') {
            $errors['from'] = ErrorMessages::FROM_REQUIRED;
        } elseif (!preg_match(self::STATION_PATTERN, $from)) {
            $errors['from'] = ErrorMessages::FROM_INVALID;
        }

        if ($to === '') {
            $errors['to'] = ErrorMessages::TO_REQUIRED;
        } elseif (!preg_match(self::STATION_PATTERN, $to)) {
            $errors['to'] = ErrorMessages::TO_INVALID;
        }

        if ($from !== '' && $to !== '' && $from === $to && !isset($errors['from']) && !isset($errors['to'])) {
            $errors['to'] = ErrorMessages::STATIONS_EQUAL;
        }

        if ($day === null || $day < 1 || $day > 31) {
            $errors['day'] = ErrorMessages::DAY_INVALID;
        }

        if ($month === null || $month < 1 || $month > 12) {
            $errors['month'] = ErrorMessages::MONTH_INVALID;
        }

        if ($day !== null && $month !== null && !isset($errors['day']) && !isset($errors['month'])) {
            if (!checkdate($month, $day, 2024)) {
                $errors['day'] = ErrorMessages::DATE_NOT_EXISTS;
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'train' => mb_strtoupper($train),
            'from' => $from,
            'to' => $to,
            'day' => $day,
            'month' => $month,
        ];
    }

    private static function str(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string) $value);
    }

    private static function int(mixed $value): ?int
    {
        $int = filter_var(is_string($value) ? trim($value) : $value, FILTER_VALIDATE_INT);

        return $int === false ? null : $int;
    }
}
