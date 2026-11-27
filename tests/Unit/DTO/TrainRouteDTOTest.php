<?php

declare(strict_types=1);

namespace Tests\Unit\DTO;

use App\DTO\DTO;
use App\DTO\TrainRouteDTO;
use PHPUnit\Framework\TestCase;

final class TrainRouteDTOTest extends TestCase
{
    public function testBuildsFromValidatedArrayAndExportsBack(): void
    {
        $data = ['train' => '016А', 'from' => '2000000', 'to' => '2004000', 'day' => 15, 'month' => 6];

        $dto = TrainRouteDTO::fromArray($data);

        self::assertInstanceOf(DTO::class, $dto);
        self::assertSame('016А', $dto->train);
        self::assertSame(15, $dto->day);
        self::assertSame($data, $dto->toArray());
    }
}
