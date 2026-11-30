<?php

use App\Controllers\HomeController;
use App\Controllers\TrainController;
use App\Http\Request;

return [
    Request::METHOD_GET => [
        '/' => [HomeController::class, 'index'],
    ],
    Request::METHOD_POST => [
        '/api/train-route' => [TrainController::class, 'route'],
    ],
];
