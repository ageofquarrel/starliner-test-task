<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\View;
use App\DTO\TrainRouteDTO;
use App\Http\ClientFacingException;
use App\Http\Request;
use App\Http\Response;
use App\Services\Soap\NextaSoapClient;
use App\Services\TrainRouteService;
use App\Validation\TrainRouteRequestValidator;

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

        $this->service = $service ?? new TrainRouteService(
            new NextaSoapClient(App::instance()->config('nexta')),
            App::instance()->logger(),
        );
    }

    /**
     * Получение маршрута.
     */
    public function route(): Response
    {
        try {
            $dto = TrainRouteDTO::fromArray(
                TrainRouteRequestValidator::validate($this->request->json())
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
