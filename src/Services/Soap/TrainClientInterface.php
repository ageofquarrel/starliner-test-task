<?php

declare(strict_types=1);

namespace App\Services\Soap;

interface TrainClientInterface
{
    /**
     * Calls the "trainRoute" SOAP operation and returns the raw decoded response.
     *
     * @throws TrainServiceException
     */
    public function trainRoute(string $train, string $from, string $to, int $day, int $month): object;
}
