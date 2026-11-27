<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\TrainRouteDTO;
use App\Models\TrainRoute;
use App\Services\Soap\ProviderUnavailableException;
use App\Services\Soap\TrainClientInterface;
use App\Services\Soap\TrainServiceException;
use App\Support\ErrorMessages;
use Psr\Log\LoggerInterface;

final class TrainRouteService
{
    /**
     * Инициализация.
     */
    public function __construct(
        private readonly TrainClientInterface $client,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Получения маршрута.
     *
     * @throws TrainServiceException
     */
    public function getRoute(TrainRouteDTO $dto): TrainRoute
    {
        $this->logger->info('train_route.request', $dto->toArray());

        try {
            $raw = $this->client->fetchRoute(
                $dto->train,
                $dto->from,
                $dto->to,
                $dto->day,
                $dto->month,
            );
        } catch (TrainServiceException $e) {
            $this->logger->error('train_route.failed', [
                'train' => $dto->train,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }

        try {
            $this->guardAgainstUpstreamFailure($raw);
        } catch (TrainServiceException $e) {
            $this->logger->error('train_route.upstream_failure', [
                'train' => $dto->train,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }

        $route = TrainRoute::fromSoapResponse($raw);

        $this->logger->info('train_route.success', [
            'train' => $dto->train,
            'routes' => count($route->routes()),
        ]);

        return $route;
    }

    /**
     * Провайдер может сообщить о своей ошибке внутри обычного ответа (не SoapFault),
     * например в поле error/note, поэтому маркер ищется во всём теле ответа.
     *
     * @throws TrainServiceException
     */
    private function guardAgainstUpstreamFailure(object $raw): void
    {
        $payload = json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '';

        if (ProviderUnavailableException::matches($payload)) {
            throw ProviderUnavailableException::unavailable();
        }

        $root = $raw->return ?? $raw;

        if (!isset($root->route_list) && !isset($root->train_description)) {
            throw new TrainServiceException(ErrorMessages::SOAP_EMPTY_RESPONSE);
        }
    }
}
