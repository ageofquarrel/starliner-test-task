<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;

/**
 * Тестовый сервис РЖД иногда отвечает "Поставщик не вернул ответ", пока его
 * перестраивают (обычно около 9-10 утра). Это известное временное состояние,
 * а не общий сбой интеграции, поэтому для него выделены отдельный тип исключения
 * и более понятное сообщение для фронтенда.
 */
final class ProviderUnavailableException extends TrainServiceException
{
    public const string MARKER = ErrorMessages::PROVIDER_MARKER;

    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::ServiceUnavailable;
    }

    public function toPayload(): array
    {
        return ['success' => false, 'message' => $this->getMessage()];
    }

    public static function unavailable(): self
    {
        return new self(ErrorMessages::PROVIDER_UNAVAILABLE);
    }

    public static function matches(string $message): bool
    {
        return mb_stripos($message, self::MARKER) !== false;
    }
}
