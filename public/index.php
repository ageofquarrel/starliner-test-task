<?php

declare(strict_types=1);

use App\Core\App;
use App\Http\ErrorHandler;
use App\Http\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

ini_set('display_errors', '0');

$request = Request::fromGlobals();
$errors = new ErrorHandler(static fn () => App::instance()->logger());

try {
    $app = App::create(dirname(__DIR__));

    [$controllerClass, $action, $params] = $app->router()->dispatch($request);

    $controller = new $controllerClass($app->view(), $request);
    $response = $controller->$action(...$params);
} catch (Throwable $e) {
    $response = $errors->handle($e, $request);
}

$response->send();
