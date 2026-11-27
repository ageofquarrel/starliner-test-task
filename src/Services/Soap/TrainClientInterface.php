<?php

declare(strict_types=1);

namespace App\Services\Soap;

interface TrainClientInterface
{
    /**
     * Вызывает trainRoute SOAP операцию и возвращает сырой ответ.
     *
     * @throws TrainServiceException
     */
    public function fetchRoute(string $train, string $from, string $to, int $day, int $month): object;
}
