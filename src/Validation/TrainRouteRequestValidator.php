<?php

declare(strict_types=1);

namespace App\Validation;

use App\Exceptions\ValidationException;
use App\Support\ErrorMessages;

/**
 * Валидация и нормализация параметров запроса маршрута.
 */
final class TrainRouteRequestValidator
{
    /**
     * Формат номера поезда после нормализации, например «016А», «020У».
     *
     * @var string
     */
    private const string TRAIN_PATTERN = '/^[0-9]{1,4}[А-ЯЁ]{0,3}$/u';

    /**
     * Латинские буквы, неотличимые от кириллических.
     *
     * Поезда в базе — с кириллицей (016А), а пользователь легко вводит латиницу.
     * Остальные латинские буквы двойников не имеют и отклоняются.
     *
     * @var array
     */
    public const array LATIN_TO_CYRILLIC = [
        'A' => 'А', 'B' => 'В', 'C' => 'С', 'E' => 'Е', 'H' => 'Н', 'K' => 'К',
        'M' => 'М', 'O' => 'О', 'P' => 'Р', 'T' => 'Т', 'X' => 'Х', 'Y' => 'У',
    ];

    /**
     * Формат кода станции, например 2000000 (Москва), 2004000 (Санкт-Петербург).
     *
     * @var string
     */
    private const string STATION_PATTERN = '/^[0-9]{4,8}$/';

    /**
     * Минимальный день месяца.
     *
     * @var int
     */
    private const int MIN_DAY = 1;

    /**
     * Максимальный день месяца.
     *
     * @var int
     */
    private const int MAX_DAY = 31;

    /**
     * Минимальный номер месяца.
     *
     * @var int
     */
    private const int MIN_MONTH = 1;

    /**
     * Максимальный номер месяца.
     *
     * @var int
     */
    private const int MAX_MONTH = 12;

    /**
     * Год для проверки существования даты.
     *
     * Сервис принимает только день и месяц, поэтому берётся високосный год,
     * чтобы 29 февраля считалось существующей датой.
     *
     * @var int
     */
    private const int LEAP_YEAR = 2024;

    /**
     * Проверяет входные данные и возвращает нормализованные значения.
     *
     * Номер поезда приводится к верхнему регистру, латинские двойники заменяются кириллицей.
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

        $train = self::normalizeTrain($train);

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

        if ($day === null || $day < self::MIN_DAY || $day > self::MAX_DAY) {
            $errors['day'] = ErrorMessages::DAY_INVALID;
        }

        if ($month === null || $month < self::MIN_MONTH || $month > self::MAX_MONTH) {
            $errors['month'] = ErrorMessages::MONTH_INVALID;
        }

        if ($day !== null && $month !== null && !isset($errors['day']) && !isset($errors['month'])) {
            if (!checkdate($month, $day, self::LEAP_YEAR)) {
                $errors['day'] = ErrorMessages::DATE_NOT_EXISTS;
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'train' => $train,
            'from' => $from,
            'to' => $to,
            'day' => $day,
            'month' => $month,
        ];
    }

    /**
     * Приводит номер поезда к верхнему регистру и заменяет латинские двойники кириллическими буквами.
     */
    private static function normalizeTrain(string $train): string
    {
        return strtr(mb_strtoupper($train), self::LATIN_TO_CYRILLIC);
    }

    /**
     * Приводит скалярное значение к обрезанной строке; для не-скаляров возвращает пустую строку.
     */
    private static function str(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string) $value);
    }

    /**
     * Приводит значение к целому числу или возвращает null, если это не целое.
     */
    private static function int(mixed $value): ?int
    {
        $int = filter_var(is_string($value) ? trim($value) : $value, FILTER_VALIDATE_INT);

        return $int === false ? null : $int;
    }
}
