<?php

use App\Controllers\HomeController;
use App\Controllers\TrainController;

return [
    'GET' => [
        '/' => [HomeController::class, 'index'],
    ],
    'POST' => [
        '/api/train-route' => [TrainController::class, 'route'],
    ],
];
