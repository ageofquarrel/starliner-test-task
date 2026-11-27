<?php

declare(strict_types=1);

use App\Core\App;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;

require dirname(__DIR__) . '/vendor/autoload.php';

ini_set('display_errors', '0');

$request = Request::fromGlobals();
$isApi = str_starts_with($request->path(), '/api/');

$fail = static function (ResponseCodesEnum $status, string $message, array $headers = []) use ($isApi): Response {
    $response = $isApi
        ? Response::json(['success' => false, 'message' => $message], $status)
        : Response::html(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'), $status);

    return $response->withHeaders($headers);
};

try {
    $app = App::create(dirname(__DIR__));

    [$controllerClass, $action, $params] = $app->router()->dispatch($request);

    $controller = new $controllerClass($app->view(), $request);
    $response = $controller->$action(...$params);
} catch (HttpException $e) {
    $response = $fail($e->status(), $e->getMessage(), $e->headers());
} catch (Throwable $e) {
    $context = ['exception' => $e::class, 'message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()];

    try {
        App::instance()->logger()->error('unhandled_exception', $context);
    } catch (Throwable) {
        error_log('[unhandled] ' . json_encode($context, JSON_UNESCAPED_UNICODE));
    }

    $response = $fail(ResponseCodesEnum::InternalServerError, ErrorMessages::INTERNAL_ERROR);
}

$response->send();
