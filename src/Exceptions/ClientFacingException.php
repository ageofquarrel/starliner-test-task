<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ResponseCodesEnum;
use Throwable;

/**
 * Ожидаемая ошибка, которая знает, как её показать клиенту API.
 */
interface ClientFacingException extends Throwable
{
    /**
     * Возвращает HTTP-статус ответа.
     */
    public function httpStatus(): ResponseCodesEnum;

    /**
     * Возвращает тело JSON-ответа с ошибкой.
     */
    public function toPayload(): array;
}
