<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\TrainRouteDTO;
use App\Enums\ResponseCodesEnum;
use App\Exceptions\ProviderUnavailableException;
use App\Exceptions\TrainServiceException;
use App\Models\TrainRoute;
use App\Services\Cache\RouteCache;
use App\Services\Soap\TrainClientInterface;
use App\Support\ErrorMessages;
use JsonException;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Сервис получения маршрута поезда: кеш, вызов SOAP-клиента, проверка и разбор ответа, логирование.
 */
final class TrainRouteService
{
    /**
     * Событие лога: получен запрос маршрута.
     *
     * @var string
     */
    private const string LOG_REQUEST = 'train_route.request';

    /**
     * Событие лога: маршрут найден в кэше.
     *
     * @var string
     */
    private const string LOG_CACHE_HIT = 'train_route.cache_hit';

    /**
     * Событие лога: провайдер вернул ошибку.
     *
     * @var string
     */
    private const string LOG_FAILED = 'train_route.failed';

    /**
     * Событие лога: ошибка или пустой ответ внутри обычного ответа провайдера.
     *
     * @var string
     */
    private const string LOG_UPSTREAM_FAILURE = 'train_route.upstream_failure';

    /**
     * Событие лога: маршрут успешно получен.
     *
     * @var string
     */
    private const string LOG_SUCCESS = 'train_route.success';

    /**
     * Инициализация.
     */
    public function __construct(
        private readonly TrainClientInterface $client,
        private readonly LoggerInterface $logger,
        private readonly ?RouteCache $cache = null,
    ) {
    }

    /**
     * Получение маршрута.
     *
     * Сначала ищет маршрут в кеше, затем запрашивает у провайдера. В кеш попадают только успешные ответы.
     *
     * @throws TrainServiceException
     * @throws JsonException
     */
    public function getRoute(TrainRouteDTO $dto): TrainRoute
    {
        $this->logger->info(self::LOG_REQUEST, $dto->toArray());

        $cacheKey = json_encode($dto->toArray(), JSON_THROW_ON_ERROR);
        $cached = $this->cache?->get($cacheKey);

        if ($cached !== null) {
            $this->logger->info(self::LOG_CACHE_HIT, ['train' => $dto->train]);

            return new TrainRoute($cached);
        }

        try {
            $raw = $this->client->fetchRoute(
                $dto->train,
                $dto->from,
                $dto->to,
                $dto->day,
                $dto->month,
            );
        } catch (TrainServiceException $e) {
            $isServerError = $e->httpStatus()->value >= ResponseCodesEnum::InternalServerError->value;
            $this->logger->log($isServerError ? LogLevel::ERROR : LogLevel::WARNING, self::LOG_FAILED, [
                'train' => $dto->train,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'status' => $e->httpStatus()->value,
            ]);

            throw $e;
        }

        try {
            $this->guardAgainstUpstreamFailure($raw);
        } catch (TrainServiceException $e) {
            $this->logger->error(self::LOG_UPSTREAM_FAILURE, [
                'train' => $dto->train,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }

        $route = TrainRoute::fromSoapResponse($raw);

        $this->cache?->set($cacheKey, $route->toArray());

        $this->logger->info(self::LOG_SUCCESS, [
            'train' => $dto->train,
            'routes' => count($route->routes()),
        ]);

        return $route;
    }

    /**
     * Проверяет, что ответ провайдера не содержит ошибки и не пустой.
     *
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
