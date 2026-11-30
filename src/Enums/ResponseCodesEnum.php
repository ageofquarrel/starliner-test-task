<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * HTTP-статусы, которые использует приложение.
 */
enum ResponseCodesEnum: int
{
    case Ok = 200;
    case BadRequest = 400;
    case NotFound = 404;
    case MethodNotAllowed = 405;
    case UnsupportedMediaType = 415;
    case UnprocessableEntity = 422;
    case InternalServerError = 500;
    case BadGateway = 502;
    case ServiceUnavailable = 503;
}
