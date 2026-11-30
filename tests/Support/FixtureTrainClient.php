<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\Soap\TrainClientInterface;
use JsonException;
use Throwable;

/**
 * Заглушка SOAP-клиента: отдаёт JSON-фикстуру, декодированную в stdClass, ровно так, как вернул бы SoapClient.
 */
final class FixtureTrainClient implements TrainClientInterface
{
    public array $calls = [];

    /**
     * Инициализация.
     */
    private function __construct(private readonly ?object $response, private readonly ?Throwable $failure)
    {
    }

    /**
     * Создаёт клиент, который возвращает ответ из фикстуры tests/Fixtures/soap/{name}.json.
     *
     * @throws JsonException
     */
    public static function fromFixture(string $name): self
    {
        $json = file_get_contents(__DIR__ . "/../Fixtures/soap/{$name}.json");

        return new self(json_decode($json, false, 512, JSON_THROW_ON_ERROR), null);
    }

    /**
     * Создаёт клиент, который бросает заданное исключение.
     */
    public static function failing(Throwable $failure): self
    {
        return new self(null, $failure);
    }

    /**
     * Создаёт клиент, который возвращает заданный объект.
     */
    public static function returning(object $response): self
    {
        return new self($response, null);
    }

    /**
     * Запоминает параметры вызова и возвращает заданный ответ или бросает заданное исключение.
     *
     * @throws Throwable
     */
    public function fetchRoute(string $train, string $from, string $to, int $day, int $month): object
    {
        $this->calls[] = compact('train', 'from', 'to', 'day', 'month');

        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->response;
    }
}
