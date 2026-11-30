<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;
use Throwable;

/**
 * Провайдер отклонил входные данные (например, код станции не найден в справочнике).
 * Это ошибка пользователя, а не сбой: отдаётся как 422 с ошибками по полям формы.
 */
final class ProviderRejectedInputException extends TrainServiceException
{
    /** @param array<string, string> $errors поле формы => сообщение */
    public function __construct(string $message, private readonly array $errors, ?Throwable $previous = null)
    {
        parent::__construct($message, null, $previous);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::UnprocessableEntity;
    }

    public function toPayload(): array
    {
        return ['success' => false, 'message' => ErrorMessages::PROVIDER_REJECTED_INPUT, 'errors' => $this->errors];
    }
}
