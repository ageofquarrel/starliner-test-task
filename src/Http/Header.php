<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Имена HTTP-заголовков, которые использует приложение.
 */
final class Header
{
    /**
     * Тип содержимого запроса или ответа.
     *
     * @var string
     */
    public const string CONTENT_TYPE = 'Content-Type';

    /**
     * Допустимые HTTP-методы (для ответа 405).
     *
     * @var string
     */
    public const string ALLOW = 'Allow';

    /**
     * Идентификатор запроса, по которому его можно найти в логе.
     *
     * @var string
     */
    public const string REQUEST_ID = 'X-Request-Id';

    /**
     * Заголовок PHP с версией интерпретатора; удаляется из ответа.
     *
     * @var string
     */
    public const string POWERED_BY = 'X-Powered-By';
}
