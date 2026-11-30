<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Имена HTTP-заголовков, которые использует приложение.
 */
final class Header
{
    public const string CONTENT_TYPE = 'Content-Type';
    public const string ALLOW = 'Allow';
    public const string REQUEST_ID = 'X-Request-Id';
    public const string POWERED_BY = 'X-Powered-By';
}
