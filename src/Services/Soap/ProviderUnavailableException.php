<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;

/**
 * The upstream RJD test service occasionally answers with "Поставщик не вернул ответ"
 * while it is being rebuilt (typically around 9-10 AM). This is a known, temporary
 * condition rather than a generic integration failure, so it gets its own exception
 * type and a friendlier message for the frontend.
 */
final class ProviderUnavailableException extends TrainServiceException
{
    public const MARKER = ErrorMessages::PROVIDER_MARKER;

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
