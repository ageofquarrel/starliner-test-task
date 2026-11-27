<?php

declare(strict_types=1);

namespace App\Http;

enum ResponseCodesEnum: int
{
    case Ok = 200;
    case NotFound = 404;
    case MethodNotAllowed = 405;
    case UnprocessableEntity = 422;
    case InternalServerError = 500;
    case BadGateway = 502;
    case ServiceUnavailable = 503;
}
