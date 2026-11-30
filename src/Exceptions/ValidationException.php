<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ResponseCodesEnum;
use App\Support\ErrorMessages;
use RuntimeException;

/**
 * Ошибка валидации входных данных с сообщениями по полям формы.
 */
final class ValidationException extends RuntimeException implements ClientFacingException
{
    /**
     * Инициализация.
     */
    public function __construct(private readonly array $errors)
    {
        parent::__construct(ErrorMessages::VALIDATION_FAILED);
    }

    /**
     * Возвращает ошибки по полям формы.
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Возвращает HTTP-статус 422.
     */
    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::UnprocessableEntity;
    }

    /**
     * Возвращает тело ответа с общим сообщением и ошибками по полям.
     */
    public function toPayload(): array
    {
        return [
            'success' => false,
            'message' => ErrorMessages::FORM_INVALID,
            'errors' => $this->errors,
        ];
    }
}
