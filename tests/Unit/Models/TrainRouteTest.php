<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\TrainRoute;
use PHPUnit\Framework\TestCase;

/**
 * Тесты разбора ответа SOAP-метода trainRoute в модель маршрута.
 */
final class TrainRouteTest extends TestCase
{
    /**
     * Разбирается ответ с одним маршрутом и одной остановкой.
     */
    public function testParsesResponseWithASingleRouteAndStop(): void
    {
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

    /**
     * Разбирается ответ с несколькими маршрутами и остановками.
     */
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

    /**
     * Без route_list список маршрутов пустой.
     */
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

    /**
     * Ответ без обёртки return тоже разбирается.
     */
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

    /**
     * Поля с xsi:nil становятся null.
     */
    public function testNilFieldsBecomeNull(): void
    {
        $route = TrainRoute::fromSoapResponse((object) [
            'return' => (object) [
                'train_description' => (object) ['number' => '016А', 'name' => null, 'distance' => null],
                'route_list' => (object) ['name' => 'R', 'from' => 'A', 'to' => 'B'],
            ],
        ]);

        self::assertSame('016А', $route->description()['number']);
        self::assertNull($route->description()['name']);
        self::assertNull($route->description()['distance']);
        self::assertSame([], $route->routes()[0]['stops'], 'route without stop_list has no stops');
    }

    /**
     * Без train_description описание поезда — null.
     */
    public function testMissingDescriptionBecomesNull(): void
    {
        $raw = (object) ['route_list' => (object) ['name' => 'R']];

        $route = TrainRoute::fromSoapResponse($raw);

        self::assertNull($route->description());
    }

    /**
     * Пустое время прибытия первой остановки остаётся пустой строкой.
     */
    public function testEmptyArrivalTimeOfFirstStopIsKeptAsEmptyString(): void
    {
        $route = TrainRoute::fromSoapResponse((object) [
            'route_list' => (object) [
                'name' => 'R',
                'stop_list' => [
                    (object) ['stop' => 'МОСКВА', 'arrival_time' => '', 'departure_time' => '00:43', 'stop_time' => '0'],
                    (object) ['stop' => 'ТВЕРЬ', 'arrival_time' => '02:32', 'departure_time' => '02:33', 'stop_time' => '1'],
                ],
            ],
        ]);

        $stops = $route->routes()[0]['stops'];
        self::assertSame('', $stops[0]['arrival_time']);
        self::assertSame('0', $stops[0]['stop_time']);
        self::assertSame('ТВЕРЬ', $stops[1]['stop']);
    }

    /**
     * Не-объекты в списках маршрутов и остановок пропускаются.
     */
    public function testGarbageEntriesInListsAreIgnored(): void
    {
        $route = TrainRoute::fromSoapResponse((object) [
            'route_list' => ['not an object', (object) ['name' => 'R', 'stop_list' => [42, null, (object) ['stop' => 'X']]]],
        ]);

        self::assertCount(1, $route->routes());
        self::assertSame(['X'], array_column($route->routes()[0]['stops'], 'stop'));
    }

    /**
     * Нескалярные значения полей становятся null.
     */
    public function testNonScalarFieldValuesBecomeNull(): void
    {
        $route = TrainRoute::fromSoapResponse((object) [
            'train_description' => (object) ['number' => (object) ['nested' => 1]],
        ]);

        self::assertNull($route->description()['number']);
    }
}
