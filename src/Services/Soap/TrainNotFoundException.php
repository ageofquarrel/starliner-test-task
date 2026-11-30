<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;

/**
 * Провайдер не нашёл маршрут по запросу (так он отвечает на несуществующий номер поезда).
 */
final class TrainNotFoundException extends TrainServiceException
{
    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::NotFound;
    }

    public function toPayload(): array
    {
        return ['success' => false, 'message' => ErrorMessages::TRAIN_NOT_FOUND];
    }
}
