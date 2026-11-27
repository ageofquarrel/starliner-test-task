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
     * @var TrainRouteService
     */
    private readonly TrainRouteService $service;

    public function __construct(View $view, Request $request, ?TrainRouteService $service = null)
    {
        parent::__construct($view, $request);

        $this->service = $service ?? new TrainRouteService(
            new NextaSoapClient(App::instance()->config('nexta')),
            App::instance()->logger(),
        );
    }

    /** Unexpected errors are deliberately not caught here: public/index.php turns them into a logged JSON 500. */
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
