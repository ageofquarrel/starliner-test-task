<?php

declare(strict_types=1);

namespace App\Validation;

use App\Http\ClientFacingException;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;
use RuntimeException;

final class ValidationException extends RuntimeException implements ClientFacingException
{
    /** @param array<string, string> $errors */
    public function __construct(private readonly array $errors)
    {
        parent::__construct(ErrorMessages::VALIDATION_FAILED);
    }

    /** @return array<string, string> */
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
        return [
            'success' => false,
            'message' => ErrorMessages::FORM_INVALID,
            'errors' => $this->errors,
        ];
    }
}
