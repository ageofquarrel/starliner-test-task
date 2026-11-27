<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Http\ClientFacingException;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;
use RuntimeException;

class TrainServiceException extends RuntimeException implements ClientFacingException
{
    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::BadGateway;
    }

    /** The technical message stays in logs; the client only gets a generic one. */
    public function toPayload(): array
    {
        return [
            'success' => false,
            'message' => ErrorMessages::ROUTE_UNAVAILABLE,
        ];
    }
}
