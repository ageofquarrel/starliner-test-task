<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Http\ClientFacingException;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;
use RuntimeException;
use Throwable;

class TrainServiceException extends RuntimeException implements ClientFacingException
{
    public function __construct(
        string $message = '',
        private readonly ?string $clientMessage = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::BadGateway;
    }

    public function toPayload(): array
    {
        return [
            'success' => false,
            'message' => $this->clientMessage ?? ErrorMessages::ROUTE_UNAVAILABLE,
        ];
    }
}
