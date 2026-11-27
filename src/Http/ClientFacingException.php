<?php

declare(strict_types=1);

namespace App\Http;

use Throwable;

/** Ожидаемая ошибка, которая знает, как её показать клиенту API. */
interface ClientFacingException extends Throwable
{
    public function httpStatus(): ResponseCodesEnum;

    /** @return array<string, mixed> тело JSON-ответа с ошибкой */
    public function toPayload(): array;
}
