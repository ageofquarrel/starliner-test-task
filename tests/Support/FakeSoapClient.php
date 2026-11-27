<?php

declare(strict_types=1);

namespace Tests\Support;

use SoapClient;
use Throwable;

/**
 * Подмена SoapClient: запоминает вызов через магический метод и воспроизводит ответ или ошибку.
 */
final class FakeSoapClient extends SoapClient
{
    public array $calls = [];

    public function __construct(private readonly mixed $response)
    {
        // Конструктор родителя (загрузка WSDL) намеренно не вызывается.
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
