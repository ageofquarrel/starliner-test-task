<?php

declare(strict_types=1);

namespace App\DTO;

final class TrainRouteDTO extends DTO
{
    public function __construct(
        public readonly string $train,
        public readonly string $from,
        public readonly string $to,
        public readonly int $day,
        public readonly int $month,
    ) {
    }

    /** @param array{train: string, from: string, to: string, day: int, month: int} $data */
    public static function fromArray(array $data): static
    {
        return new static($data['train'], $data['from'], $data['to'], $data['day'], $data['month']);
    }
}
