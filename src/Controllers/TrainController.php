<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\View;
use App\DTO\TrainRouteDTO;
use App\Http\ClientFacingException;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseCodesEnum;
use App\Services\Soap\NextaSoapClient;
use App\Services\Cache\FileRouteCache;
use App\Services\TrainRouteService;
use App\Support\ErrorMessages;
use App\Validation\TrainRouteRequestValidator;

/**
 * API получения маршрута поезда: принимает JSON от фронтенда и отдаёт маршрут или ошибку.
 */
final class TrainController extends Controller
{
    /**
     * Сервис для получения и работы с маршрутами.
     *
     * @var TrainRouteService
     */
    private readonly TrainRouteService $service;

    /**
     * Инициализация.
     */
    public function __construct(View $view, Request $request, ?TrainRouteService $service = null)
    {
        parent::__construct($view, $request);

        $this->service = $service ?? $this->createService();
    }

    /**
     * Собирает сервис маршрутов: SOAP-клиент Nexta, логгер и файловый кеш (если он включён в конфиге).
     *
     * @throws \RuntimeException
     */
    private function createService(): TrainRouteService
    {
        $app = App::instance();
        $config = $app->config('nexta');
        $ttl = (int) $config['cache_ttl'];

        return new TrainRouteService(
            new NextaSoapClient($config),
            $app->logger(),
            $ttl > 0 ? new FileRouteCache($app->basePath('storage/cache/routes'), $ttl) : null,
        );
    }

    /**
     * Получение маршрута.
     *
     * Требует Content-Type: application/json и корректный JSON-объект в теле, валидирует
     * входные данные и запрашивает маршрут у сервиса. Ожидаемые ошибки (валидация, ошибки
     * провайдера) отдаются JSON-ом с соответствующим статусом.
     *
     * @throws HttpException
     * @throws \JsonException
     */
    public function route(): Response
    {
        // Без этого форму на чужом сайте можно отправить как text/plain и тратить наш SOAP-доступ:
        // application/json из браузера требует CORS preflight, который мы не разрешаем.
        if (!$this->request->isJson()) {
            throw new HttpException(ResponseCodesEnum::UnsupportedMediaType, ErrorMessages::UNSUPPORTED_MEDIA_TYPE);
        }

        $input = $this->request->parseJson();

        if ($input === null) {
            throw new HttpException(ResponseCodesEnum::BadRequest, ErrorMessages::INVALID_JSON);
        }

        try {
            $dto = TrainRouteDTO::fromArray(
                TrainRouteRequestValidator::validate($input)
            );

            $route = $this->service->getRoute($dto);
        } catch (ClientFacingException $e) {
            return $this->json($e->toPayload(), $e->httpStatus());
        }

        return $this->json([
            'success' => true,
            'data' => [
                'train_description' => $route->description(),
                'routes' => $route->routes(),
            ],
        ]);
    }
}
