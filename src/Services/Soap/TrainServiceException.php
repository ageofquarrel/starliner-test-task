<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Http\ClientFacingException;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;
use RuntimeException;
use Throwable;

/**
 * Ошибка при обращении к сервису расписаний.
 *
 * Сообщение исключения уходит в лог, клиенту показывается отдельное безопасное сообщение.
 */
class TrainServiceException extends RuntimeException implements ClientFacingException
{
    /**
     * Инициализация.
     */
    public function __construct(
        string $message = '',
        private readonly ?string $clientMessage = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, previous: $previous);
    }

    /**
     * Возвращает HTTP-статус 502.
     */
    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::BadGateway;
    }

    /**
     * Возвращает тело ответа с сообщением для клиента или общим сообщением об ошибке.
     */
    public function toPayload(): array
    {
        return [
            'success' => false,
            'message' => $this->clientMessage ?? ErrorMessages::ROUTE_UNAVAILABLE,
        ];
    }
}
