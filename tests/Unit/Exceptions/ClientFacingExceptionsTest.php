<?php

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Http\ClientFacingException;
use App\Http\HttpException;
use App\Http\ResponseCodesEnum;
use App\Services\Soap\ProviderUnavailableException;
use App\Services\Soap\TrainServiceException;
use App\Support\ErrorMessages;
use App\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Как каждое исключение показывается клиенту API (статус + тело JSON). */
final class ClientFacingExceptionsTest extends TestCase
{
    public function testValidationExceptionIs422WithFieldErrors(): void
    {
        $errors = ['train' => 'bad', 'day' => 'worse'];
        $e = new ValidationException($errors);

        self::assertInstanceOf(ClientFacingException::class, $e);
        self::assertSame(ErrorMessages::VALIDATION_FAILED, $e->getMessage());
        self::assertSame($errors, $e->errors());
        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $e->httpStatus());
        self::assertSame(
            ['success' => false, 'message' => ErrorMessages::FORM_INVALID, 'errors' => $errors],
            $e->toPayload(),
        );
    }

    public function testTrainServiceExceptionIs502AndHidesTechnicalMessage(): void
    {
        $e = new TrainServiceException('SOAP-ERROR: secret internals');

        self::assertInstanceOf(ClientFacingException::class, $e);
        self::assertSame(ResponseCodesEnum::BadGateway, $e->httpStatus());
        self::assertSame(['success' => false, 'message' => ErrorMessages::ROUTE_UNAVAILABLE], $e->toPayload());
        self::assertSame('SOAP-ERROR: secret internals', $e->getMessage(), 'the real message is kept for logs');
    }

    public function testTrainServiceExceptionShowsExplicitClientMessage(): void
    {
        $e = new TrainServiceException('technical', 'Ошибка сервиса расписаний: В запрашиваемую дату поездов нет.');

        self::assertSame(ResponseCodesEnum::BadGateway, $e->httpStatus());
        self::assertSame(
            ['success' => false, 'message' => 'Ошибка сервиса расписаний: В запрашиваемую дату поездов нет.'],
            $e->toPayload(),
        );
        self::assertSame('technical', $e->getMessage());
    }

    public function testTrainServiceExceptionKeepsPreviousException(): void
    {
        $previous = new RuntimeException('root cause');

        self::assertSame($previous, (new TrainServiceException('x', null, $previous))->getPrevious());
    }

    public function testProviderUnavailableExceptionIs503WithFriendlyMessage(): void
    {
        $e = ProviderUnavailableException::unavailable();

        self::assertInstanceOf(TrainServiceException::class, $e);
        self::assertSame(ResponseCodesEnum::ServiceUnavailable, $e->httpStatus());
        self::assertSame(['success' => false, 'message' => ErrorMessages::PROVIDER_UNAVAILABLE], $e->toPayload());
    }

    public function testHttpExceptionCarriesStatusMessageAndHeaders(): void
    {
        $e = new HttpException(ResponseCodesEnum::MethodNotAllowed, 'nope', ['Allow' => 'POST']);

        self::assertSame(ResponseCodesEnum::MethodNotAllowed, $e->status());
        self::assertSame('nope', $e->getMessage());
        self::assertSame(['Allow' => 'POST'], $e->headers());
    }

    public function testHttpExceptionHasNoHeadersByDefault(): void
    {
        self::assertSame([], (new HttpException(ResponseCodesEnum::NotFound, 'x'))->headers());
    }
}
