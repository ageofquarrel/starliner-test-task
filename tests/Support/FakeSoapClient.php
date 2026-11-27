<?php

declare(strict_types=1);

namespace Tests\Support;

use SoapClient;
use Throwable;

/** SoapClient stand-in: records the call made through the magic method and replays a response or a failure. */
final class FakeSoapClient extends SoapClient
{
    /** @var list<array{0: string, 1: array<int, mixed>}> */
    public array $calls = [];

    public function __construct(private readonly mixed $response)
    {
        // The parent constructor (WSDL loading) is deliberately not called.
    }

    public function __call(string $name, array $args): mixed
    {
        $this->calls[] = [$name, $args];

        if ($this->response instanceof Throwable) {
            throw $this->response;
        }

        return $this->response;
    }
}
