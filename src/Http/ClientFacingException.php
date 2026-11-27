<?php

declare(strict_types=1);

namespace App\Http;

use Throwable;

/** An expected failure that knows how it should be presented to the API client. */
interface ClientFacingException extends Throwable
{
    public function httpStatus(): ResponseCodesEnum;

    /** @return array<string, mixed> JSON error body */
    public function toPayload(): array;
}
