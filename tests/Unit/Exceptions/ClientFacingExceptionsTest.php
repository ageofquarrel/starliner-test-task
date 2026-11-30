<?php

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Enums\ResponseCodesEnum;
use App\Exceptions\ClientFacingException;
use App\Exceptions\HttpException;
use App\Exceptions\ProviderUnavailableException;
use App\Exceptions\TrainServiceException;
use App\Exceptions\ValidationException;
use App\Support\ErrorMessages;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Как каждое исключение показывается клиенту API: HTTP-статус и тело JSON.
 */
final class ClientFacingExceptionsTest extends TestCase
{
    /**
     * Ошибка валидации — 422 с ошибками по полям.
     */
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

    /**
     * Ошибка сервиса расписаний — 502, технический текст клиенту не показывается.
     */
    public function testTrainServiceExceptionIs502AndHidesTechnicalMessage(): void
    {
        $e = new TrainServiceException('SOAP-ERROR: secret internals');

        self::assertInstanceOf(ClientFacingException::class, $e);
        self::assertSame(ResponseCodesEnum::BadGateway, $e->httpStatus());
        self::assertSame(['success' => false, 'message' => ErrorMessages::ROUTE_UNAVAILABLE], $e->toPayload());
        self::assertSame('SOAP-ERROR: secret internals', $e->getMessage(), 'the real message is kept for logs');
    }

    /**
     * Явно заданное сообщение для клиента показывается вместо общего.
     */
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

    /**
     * Исходное исключение сохраняется в цепочке.
     */
    public function testTrainServiceExceptionKeepsPreviousException(): void
    {
        $previous = new RuntimeException('root cause');

        self::assertSame($previous, (new TrainServiceException('x', null, $previous))->getPrevious());
    }

    /**
     * Недоступность провайдера — 503 с понятным сообщением.
     */
    public function testProviderUnavailableExceptionIs503WithFriendlyMessage(): void
    {
        $e = ProviderUnavailableException::unavailable();

        self::assertInstanceOf(TrainServiceException::class, $e);
        self::assertSame(ResponseCodesEnum::ServiceUnavailable, $e->httpStatus());
        self::assertSame(['success' => false, 'message' => ErrorMessages::PROVIDER_UNAVAILABLE], $e->toPayload());
    }

    /**
     * HTTP-исключение хранит статус, сообщение и заголовки.
     */
    public function testHttpExceptionCarriesStatusMessageAndHeaders(): void
    {
        $e = new HttpException(ResponseCodesEnum::MethodNotAllowed, 'nope', ['Allow' => 'POST']);

        self::assertSame(ResponseCodesEnum::MethodNotAllowed, $e->status());
        self::assertSame('nope', $e->getMessage());
        self::assertSame(['Allow' => 'POST'], $e->headers());
    }

    /**
     * По умолчанию у HTTP-исключения нет дополнительных заголовков.
     */
    public function testHttpExceptionHasNoHeadersByDefault(): void
    {
        self::assertSame([], (new HttpException(ResponseCodesEnum::NotFound, 'x'))->headers());
    }
}
