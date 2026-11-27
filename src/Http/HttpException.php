<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;

final class HttpException extends RuntimeException
{
    /** @param array<string, string> $headers */
    public function __construct(
        private readonly ResponseCodesEnum $status,
        string $message,
        private readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    public function status(): ResponseCodesEnum
    {
        return $this->status;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }
}
