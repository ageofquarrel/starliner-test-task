<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\TrainRoute;
use PHPUnit\Framework\TestCase;

final class TrainRouteTest extends TestCase
{
    public function testParsesResponseWithASingleRouteAndStop(): void
    {
        // SoapClient collapses maxOccurs="unbounded" elements to a bare object
        // when the provider returns exactly one of them.
        $raw = (object) [
            'return' => (object) [
                'train_description' => (object) [
                    'number' => '016А',
                    'name' => null,
                    'from' => '2000000',
                    'to' => '2004000',
                    'departure_date' => null,
                    'arrival_date' => null,
                    'travel_time' => null,
                    'distance' => null,
                    'schedule' => null,
                    'category' => null,
                    'category_desc' => null,
                    'checkin' => null,
                    'note' => null,
                ],
                'route_list' => (object) [
                    'name' => 'ОСНОВНОЙ МАРШРУТ',
                    'from' => 'МОСКВА ОКТ',
                    'to' => 'МУРМАНСК',
                    'stop_list' => (object) [
                        'stop' => 'МОСКВА',
                        'arrival_time' => '',
                        'departure_time' => '00:43',
                        'stop_time' => '0',
                    ],
                ],
            ],
        ];

        $route = TrainRoute::fromSoapResponse($raw);

        self::assertSame('016А', $route->description()['number']);
        self::assertCount(1, $route->routes());
        self::assertSame('ОСНОВНОЙ МАРШРУТ', $route->routes()[0]['name']);
        self::assertCount(1, $route->routes()[0]['stops']);
        self::assertSame('МОСКВА', $route->routes()[0]['stops'][0]['stop']);
        self::assertSame('00:43', $route->routes()[0]['stops'][0]['departure_time']);
    }

    public function testParsesResponseWithMultipleRoutesAndStops(): void
    {
        $raw = (object) [
            'return' => (object) [
                'train_description' => (object) ['number' => '016А'],
                'route_list' => [
                    (object) [
                        'name' => 'ОСНОВНОЙ МАРШРУТ',
                        'from' => 'МОСКВА',
                        'to' => 'МУРМАНСК',
                        'stop_list' => [
                            (object) ['stop' => 'МОСКВА', 'arrival_time' => '', 'departure_time' => '00:43', 'stop_time' => '0'],
                            (object) ['stop' => 'ТВЕРЬ', 'arrival_time' => '02:32', 'departure_time' => '02:33', 'stop_time' => '1'],
                        ],
                    ],
                ],
            ],
        ];

        $route = TrainRoute::fromSoapResponse($raw);

        self::assertCount(2, $route->routes()[0]['stops']);
        self::assertSame('ТВЕРЬ', $route->routes()[0]['stops'][1]['stop']);
    }

    public function testMissingRouteListProducesEmptyRoutes(): void
    {
        $raw = (object) [
            'return' => (object) [
                'train_description' => (object) ['number' => '016А'],
            ],
        ];

        $route = TrainRoute::fromSoapResponse($raw);

        self::assertSame([], $route->routes());
    }

    public function testAcceptsResponseWithoutReturnWrapper(): void
    {
        $raw = (object) [
            'train_description' => (object) ['number' => '016А'],
            'route_list' => (object) ['name' => 'R', 'from' => 'A', 'to' => 'B'],
        ];

        $route = TrainRoute::fromSoapResponse($raw);

        self::assertSame('016А', $route->description()['number']);
        self::assertCount(1, $route->routes());
    }
}
