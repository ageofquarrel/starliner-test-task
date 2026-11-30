<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ResponseCodesEnum;
use RuntimeException;

/**
 * HTTP-ошибка с кодом ответа и дополнительными заголовками (например, Allow для 405).
 */
final class HttpException extends RuntimeException
{
    /**
     * Инициализация.
     */
    public function __construct(
        private readonly ResponseCodesEnum $status,
        string $message,
        private readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    /**
     * Возвращает HTTP-статус.
     */
    public function status(): ResponseCodesEnum
    {
        return $this->status;
    }

    /**
     * Возвращает дополнительные заголовки ответа.
     */
    public function headers(): array
    {
        return $this->headers;
    }
}
