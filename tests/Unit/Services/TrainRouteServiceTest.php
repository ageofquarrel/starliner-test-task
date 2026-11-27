<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\DTO\TrainRouteDTO;
use App\Services\Soap\ProviderUnavailableException;
use App\Services\Soap\TrainClientInterface;
use App\Services\Soap\TrainServiceException;
use App\Services\TrainRouteService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class TrainRouteServiceTest extends TestCase
{
    public function testReturnsParsedRouteOnSuccess(): void
    {
        $client = new class implements TrainClientInterface {
            public function trainRoute(string $train, string $from, string $to, int $day, int $month): object
            {
                return (object) [
                    'train_description' => (object) ['number' => $train],
                    'route_list' => (object) [
                        'name' => 'ОСНОВНОЙ МАРШРУТ',
                        'from' => $from,
                        'to' => $to,
                        'stop_list' => (object) ['stop' => 'МОСКВА', 'arrival_time' => '', 'departure_time' => '00:43', 'stop_time' => '0'],
                    ],
                ];
            }
        };

        $service = new TrainRouteService($client, new NullLogger());

        $route = $service->getRoute($this->dto());

        self::assertSame('016А', $route->description()['number']);
        self::assertSame('2000000', $route->routes()[0]['from']);
    }

    public function testPropagatesProviderUnavailableException(): void
    {
        $client = new class implements TrainClientInterface {
            public function trainRoute(string $train, string $from, string $to, int $day, int $month): object
            {
                throw ProviderUnavailableException::unavailable();
            }
        };

        $service = new TrainRouteService($client, new NullLogger());

        $this->expectException(ProviderUnavailableException::class);

        $service->getRoute($this->dto());
    }

    public function testPropagatesGenericTrainServiceException(): void
    {
        $client = new class implements TrainClientInterface {
            public function trainRoute(string $train, string $from, string $to, int $day, int $month): object
            {
                throw new TrainServiceException('boom');
            }
        };

        $service = new TrainRouteService($client, new NullLogger());

        $this->expectException(TrainServiceException::class);
        $this->expectExceptionMessage('boom');

        $service->getRoute($this->dto());
    }

    private function dto(): TrainRouteDTO
    {
        return new TrainRouteDTO('016А', '2000000', '2004000', 1, 1);
    }
}
