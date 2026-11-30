<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Провалидированные параметры запроса маршрута: номер поезда, станции и дата отправления.
 */
final class TrainRouteDTO extends DTO
{
    /**
     * Инициализация.
     */
    public function __construct(
        public readonly string $train,
        public readonly string $from,
        public readonly string $to,
        public readonly int $day,
        public readonly int $month,
    ) {
    }

    /**
     * Создаёт DTO из результата TrainRouteRequestValidator::validate().
     */
    public static function fromArray(array $data): static
    {
        return new static($data['train'], $data['from'], $data['to'], $data['day'], $data['month']);
    }
}
