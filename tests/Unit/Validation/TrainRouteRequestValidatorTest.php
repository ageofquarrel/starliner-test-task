<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use App\Exceptions\ValidationException;
use App\Support\ErrorMessages;
use App\Validation\TrainRouteRequestValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Тесты валидации параметров запроса маршрута.
 */
final class TrainRouteRequestValidatorTest extends TestCase
{
    /**
     * Корректные данные нормализуются: пробелы обрезаются, номер в верхнем регистре, день и месяц — числа.
     */
    public function testValidInputIsNormalized(): void
    {
        $result = TrainRouteRequestValidator::validate([
            'train' => ' 016а ',
            'from' => '2000000',
            'to' => '2004000',
            'day' => '15',
            'month' => '6',
        ]);

        self::assertSame('016А', $result['train']);
        self::assertSame('2000000', $result['from']);
        self::assertSame('2004000', $result['to']);
        self::assertSame(15, $result['day']);
        self::assertSame(6, $result['month']);
    }

    /**
     * Об отсутствующих полях сообщается по каждому полю.
     */
    public function testMissingFieldsAreReported(): void
    {
        try {
            TrainRouteRequestValidator::validate([]);
            self::fail('Expected a ValidationException to be thrown.');
        } catch (ValidationException $e) {
            $errors = $e->errors();

            self::assertArrayHasKey('train', $errors);
            self::assertArrayHasKey('from', $errors);
            self::assertArrayHasKey('to', $errors);
            self::assertArrayHasKey('day', $errors);
            self::assertArrayHasKey('month', $errors);
        }
    }

    /**
     * Номер поезда неверного формата отклоняется.
     */
    public function testInvalidTrainNumberIsRejected(): void
    {
        try {
            TrainRouteRequestValidator::validate([
                'train' => 'not-a-train',
                'from' => '2000000',
                'to' => '2004000',
                'day' => '1',
                'month' => '1',
            ]);
            self::fail('Expected a ValidationException to be thrown.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('train', $e->errors());
        }
    }

    /**
     * Станции отправления и прибытия должны различаться.
     */
    public function testStationCodesMustDiffer(): void
    {
        try {
            TrainRouteRequestValidator::validate([
                'train' => '016А',
                'from' => '2000000',
                'to' => '2000000',
                'day' => '1',
                'month' => '1',
            ]);
            self::fail('Expected a ValidationException to be thrown.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('to', $e->errors());
        }
    }

    /**
     * Несуществующая дата отклоняется.
     */
    public function testImpossibleDateIsRejected(): void
    {
        try {
            TrainRouteRequestValidator::validate([
                'train' => '016А',
                'from' => '2000000',
                'to' => '2004000',
                'day' => '31',
                'month' => '2',
            ]);
            self::fail('Expected a ValidationException to be thrown.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('day', $e->errors());
        }
    }

    /**
     * День и месяц вне диапазона отклоняются.
     */
    public function testOutOfRangeDayAndMonthAreRejected(): void
    {
        try {
            TrainRouteRequestValidator::validate([
                'train' => '016А',
                'from' => '2000000',
                'to' => '2004000',
                'day' => '32',
                'month' => '13',
            ]);
            self::fail('Expected a ValidationException to be thrown.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('day', $e->errors());
            self::assertArrayHasKey('month', $e->errors());
        }
    }

    /**
     * 29 февраля принимается.
     */
    public function testLeapDayIsAccepted(): void
    {
        $result = TrainRouteRequestValidator::validate([
            'train' => '016А', 'from' => '2000000', 'to' => '2004000', 'day' => '29', 'month' => '2',
        ]);

        self::assertSame(29, $result['day']);
    }

    /**
     * Строки вроде «1e1» и «1.9» не принимаются как день и месяц.
     */
    public function testLooseNumericStringsAreRejected(): void
    {
        $this->expectException(ValidationException::class);

        TrainRouteRequestValidator::validate([
            'train' => '016А', 'from' => '2000000', 'to' => '2004000', 'day' => '1e1', 'month' => '1.9',
        ]);
    }

    /**
     * Корректные номера поездов принимаются и приводятся к верхнему регистру.
     */
    #[DataProvider('validTrains')]
    public function testValidTrainNumbersAreAcceptedAndUppercased(string $input, string $expected): void
    {
        self::assertSame($expected, $this->validate(['train' => $input])['train']);
    }

    /**
     * Корректные номера поездов и ожидаемый результат нормализации.
     */
    public static function validTrains(): array
    {
        return [
            'digits + cyrillic letter' => ['016А', '016А'],
            'lowercase is uppercased' => ['020у', '020У'],
            'single digit' => ['7', '7'],
            'four digits' => ['1234', '1234'],
            'three letters suffix' => ['12АБВ', '12АБВ'],
            'surrounding spaces trimmed' => [' 019У ', '019У'],
        ];
    }

    /**
     * Некорректные номера поездов отклоняются с нужным сообщением.
     */
    #[DataProvider('invalidTrains')]
    public function testInvalidTrainNumbersAreRejected(mixed $input, string $message): void
    {
        $errors = $this->errorsFor(['train' => $input]);

        self::assertSame($message, $errors['train'] ?? null);
    }

    /**
     * Некорректные номера поездов и ожидаемое сообщение об ошибке.
     */
    public static function invalidTrains(): array
    {
        return [
            'empty' => ['', ErrorMessages::TRAIN_REQUIRED],
            'only spaces' => ['   ', ErrorMessages::TRAIN_REQUIRED],
            'null' => [null, ErrorMessages::TRAIN_REQUIRED],
            'array instead of string' => [['016А'], ErrorMessages::TRAIN_REQUIRED],
            'letters only' => ['abc', ErrorMessages::TRAIN_INVALID],
            'five digits' => ['12345', ErrorMessages::TRAIN_INVALID],
            'four letters suffix' => ['016АБВГ', ErrorMessages::TRAIN_INVALID],
            'letter first' => ['А016', ErrorMessages::TRAIN_INVALID],
            'space inside' => ['01 6', ErrorMessages::TRAIN_INVALID],
            'dash' => ['016-А', ErrorMessages::TRAIN_INVALID],
            'markup' => ['<script>', ErrorMessages::TRAIN_INVALID],
        ];
    }

    /**
     * Корректные коды станций принимаются.
     */
    #[DataProvider('validStations')]
    public function testValidStationCodesAreAccepted(string $input, string $expected): void
    {
        $result = $this->validate(['from' => $input, 'to' => '2004000']);

        self::assertSame($expected, $result['from']);
    }

    /**
     * Корректные коды станций и ожидаемый результат.
     */
    public static function validStations(): array
    {
        return [
            'moscow' => ['2000000', '2000000'],
            'minimum 4 digits' => ['1234', '1234'],
            'maximum 8 digits' => ['12345678', '12345678'],
            'trailing space trimmed (as in the spec example)' => ['2000000 ', '2000000'],
        ];
    }

    /**
     * Некорректные коды станций отклоняются в обоих полях с нужными сообщениями.
     */
    #[DataProvider('invalidStations')]
    public function testInvalidStationCodesAreRejectedForBothFields(mixed $input, string $fromMessage, string $toMessage): void
    {
        $errors = $this->errorsFor(['from' => $input, 'to' => $input]);

        self::assertSame($fromMessage, $errors['from'] ?? null);
        self::assertSame($toMessage, $errors['to'] ?? null);
    }

    /**
     * Некорректные коды станций и ожидаемые сообщения для полей отправления и прибытия.
     */
    public static function invalidStations(): array
    {
        return [
            'empty' => ['', ErrorMessages::FROM_REQUIRED, ErrorMessages::TO_REQUIRED],
            'null' => [null, ErrorMessages::FROM_REQUIRED, ErrorMessages::TO_REQUIRED],
            'three digits' => ['123', ErrorMessages::FROM_INVALID, ErrorMessages::TO_INVALID],
            'nine digits' => ['123456789', ErrorMessages::FROM_INVALID, ErrorMessages::TO_INVALID],
            'letters' => ['abcd', ErrorMessages::FROM_INVALID, ErrorMessages::TO_INVALID],
            'space inside' => ['20 00', ErrorMessages::FROM_INVALID, ErrorMessages::TO_INVALID],
            'negative' => ['-2000', ErrorMessages::FROM_INVALID, ErrorMessages::TO_INVALID],
        ];
    }

    /**
     * Об одинаковых станциях сообщается на поле станции прибытия.
     */
    public function testEqualStationsAreReportedOnTheArrivalField(): void
    {
        $errors = $this->errorsFor(['from' => '2000000', 'to' => '2000000']);

        self::assertSame(['to' => ErrorMessages::STATIONS_EQUAL], $errors);
    }

    /**
     * Проверка на одинаковые станции не скрывает ошибку формата.
     */
    public function testEqualCheckDoesNotHideAnInvalidFormatError(): void
    {
        $errors = $this->errorsFor(['from' => 'abc', 'to' => 'abc']);

        self::assertSame(ErrorMessages::FROM_INVALID, $errors['from']);
        self::assertSame(ErrorMessages::TO_INVALID, $errors['to']);
    }

    /**
     * Корректные день и месяц принимаются, в том числе строками и с пробелами.
     */
    #[DataProvider('validDates')]
    public function testValidDatesAreAccepted(mixed $day, mixed $month, int $expectedDay, int $expectedMonth): void
    {
        $result = $this->validate(['day' => $day, 'month' => $month]);

        self::assertSame($expectedDay, $result['day']);
        self::assertSame($expectedMonth, $result['month']);
    }

    /**
     * Корректные день и месяц и ожидаемые числа после нормализации.
     */
    public static function validDates(): array
    {
        return [
            'first of January' => [1, 1, 1, 1],
            'last of December' => [31, 12, 31, 12],
            'numeric strings (form data)' => ['15', '6', 15, 6],
            'ints (JSON)' => [15, 6, 15, 6],
            'string with spaces' => [' 7 ', ' 3 ', 7, 3],
        ];
    }

    /**
     * Некорректный день отклоняется.
     */
    #[DataProvider('invalidDays')]
    public function testInvalidDaysAreRejected(mixed $day): void
    {
        self::assertSame(ErrorMessages::DAY_INVALID, $this->errorsFor(['day' => $day])['day'] ?? null);
    }

    /**
     * Некорректные значения дня.
     */
    public static function invalidDays(): array
    {
        return ['zero' => [0], 'negative' => [-1], 'too big' => [32], 'text' => ['abc'], 'null' => [null], 'empty' => [''], 'float' => ['1.5']];
    }

    /**
     * Некорректный месяц отклоняется.
     */
    #[DataProvider('invalidMonths')]
    public function testInvalidMonthsAreRejected(mixed $month): void
    {
        self::assertSame(ErrorMessages::MONTH_INVALID, $this->errorsFor(['month' => $month])['month'] ?? null);
    }

    /**
     * Некорректные значения месяца.
     */
    public static function invalidMonths(): array
    {
        return ['zero' => [0], 'thirteen' => [13], 'negative' => [-5], 'text' => ['июнь'], 'null' => [null], 'empty' => ['']];
    }

    /**
     * Несуществующие календарные даты отклоняются.
     */
    #[DataProvider('nonexistentDates')]
    public function testNonexistentCalendarDatesAreRejected(int $day, int $month): void
    {
        self::assertSame(ErrorMessages::DATE_NOT_EXISTS, $this->errorsFor(['day' => $day, 'month' => $month])['day'] ?? null);
    }

    /**
     * Несуществующие календарные даты.
     */
    public static function nonexistentDates(): array
    {
        return ['31 April' => [31, 4], '30 February' => [30, 2], '31 June' => [31, 6], '31 November' => [31, 11]];
    }

    /**
     * Ошибки по всем полям собираются за один вызов.
     */
    public function testAllErrorsAreCollectedAtOnce(): void
    {
        $errors = $this->errorsFor(['train' => '', 'from' => '1', 'to' => '', 'day' => 0, 'month' => 0]);

        self::assertSame(['train', 'from', 'to', 'day', 'month'], array_keys($errors));
    }

    /**
     * Исключение валидации содержит стандартное сообщение.
     */
    public function testExceptionMessageForClient(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(ErrorMessages::VALIDATION_FAILED);

        TrainRouteRequestValidator::validate([]);
    }

    /**
     * Валидирует запрос, в котором указанные поля заменяют типовые корректные значения.
     */
    private function validate(array $overrides): array
    {
        return TrainRouteRequestValidator::validate($overrides + [
            'train' => '016А', 'from' => '2000000', 'to' => '2004000', 'day' => 15, 'month' => 6,
        ]);
    }

    /**
     * Возвращает ошибки валидации для запроса с указанными полями; если ошибок нет, тест падает.
     */
    private function errorsFor(array $overrides): array
    {
        try {
            $this->validate($overrides);
        } catch (ValidationException $e) {
            return $e->errors();
        }

        self::fail('Expected ValidationException');
    }
}
