<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use App\Validation\TrainRouteRequestValidator;
use App\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

final class TrainRouteRequestValidatorTest extends TestCase
{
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

    public function testLeapDayIsAccepted(): void
    {
        $result = TrainRouteRequestValidator::validate([
            'train' => '016А', 'from' => '2000000', 'to' => '2004000', 'day' => '29', 'month' => '2',
        ]);

        self::assertSame(29, $result['day']);
    }

    public function testLooseNumericStringsAreRejected(): void
    {
        $this->expectException(ValidationException::class);

        TrainRouteRequestValidator::validate([
            'train' => '016А', 'from' => '2000000', 'to' => '2004000', 'day' => '1e1', 'month' => '1.9',
        ]);
    }
}
