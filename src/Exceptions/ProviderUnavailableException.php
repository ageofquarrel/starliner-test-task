<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ResponseCodesEnum;
use App\Support\ErrorMessages;

/**
 * Провайдер временно недоступен.
 *
 * Тестовый сервис РЖД иногда отвечает «Поставщик не вернул ответ», пока его перестраивают
 * (обычно около 9-10 утра). Это известное временное состояние, а не общий сбой интеграции,
 * поэтому для него выделены отдельный тип исключения и более понятное сообщение для фронтенда.
 */
final class ProviderUnavailableException extends TrainServiceException
{
    /**
     * Текст, по которому распознаётся временная недоступность провайдера.
     *
     * @var string
     */
    public const string MARKER = ErrorMessages::PROVIDER_MARKER;

    /**
     * Возвращает HTTP-статус 503.
     */
    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::ServiceUnavailable;
    }

    /**
     * Возвращает тело ответа с сообщением о временной недоступности.
     */
    public function toPayload(): array
    {
        return ['success' => false, 'message' => $this->getMessage()];
    }

    /**
     * Создаёт исключение с сообщением о временной недоступности провайдера.
     */
    public static function unavailable(): self
    {
        return new self(ErrorMessages::PROVIDER_UNAVAILABLE);
    }

    /**
     * Проверяет, содержит ли текст маркер недоступности провайдера.
     */
    public static function matches(string $message): bool
    {
        return mb_stripos($message, self::MARKER) !== false;
    }
}
