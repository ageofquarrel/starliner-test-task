<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Exceptions\TrainServiceException;

/**
 * Клиент сервиса расписаний поездов.
 */
interface TrainClientInterface
{
    /**
     * Вызывает SOAP-операцию trainRoute и возвращает сырой ответ.
     *
     * @throws TrainServiceException
     */
    public function fetchRoute(string $train, string $from, string $to, int $day, int $month): object;
}
