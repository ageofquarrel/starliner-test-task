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
    /**
     * @param string $message technical message, for logs only
     * @param string|null $clientMessage safe text shown to the user; a generic one is used when omitted
     */
    public function __construct(string $message = '', private readonly ?string $clientMessage = null, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public function httpStatus(): ResponseCodesEnum
    {
        return ResponseCodesEnum::BadGateway;
    }

    /** The technical message stays in logs; the client gets the explicit client message or a generic one. */
    public function toPayload(): array
    {
        return [
            'success' => false,
            'message' => $this->clientMessage ?? ErrorMessages::ROUTE_UNAVAILABLE,
        ];
    }
}
