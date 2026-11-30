<?php

declare(strict_types=1);

namespace App\Http;

use JsonException;

/**
 * HTTP-запрос: метод, путь, query-параметры, тело и заголовки.
 */
final class Request
{
    /**
     * HTTP-метод GET.
     *
     * @var string
     */
    public const string METHOD_GET = 'GET';

    /**
     * HTTP-метод HEAD.
     *
     * @var string
     */
    public const string METHOD_HEAD = 'HEAD';

    /**
     * HTTP-метод POST.
     *
     * @var string
     */
    public const string METHOD_POST = 'POST';

    /**
     * MIME-тип JSON-тела запроса.
     *
     * @var string
     */
    private const string JSON_MIME_TYPE = 'application/json';

    /**
     * Инициализация.
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly string $rawBody = '',
        /** @var array<string, string> */
        private readonly array $headers = [],
    ) {
    }

    /**
     * Создаёт запрос из суперглобальных переменных; путь нормализуется (без завершающего слеша).
     */
    public static function fromGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/') ?: '/';

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? self::METHOD_GET),
            $path,
            $_GET,
            file_get_contents('php://input') ?: '',
            [Header::CONTENT_TYPE => (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '')],
        );
    }

    /**
     * Возвращает HTTP-метод в верхнем регистре.
     */
    public function method(): string
    {
        return $this->method;
    }

    /**
     * Возвращает путь запроса без query-строки.
     */
    public function path(): string
    {
        return $this->path;
    }

    /**
     * Возвращает query-параметры.
     */
    public function query(): array
    {
        return $this->query;
    }

    /**
     * Возвращает query-параметр строкой или значение по умолчанию.
     */
    public function queryString(string $key, ?string $default = null): ?string
    {
        $value = $this->query[$key] ?? $default;

        return $value === null ? null : (string) $value;
    }

    /**
     * Возвращает заголовок запроса без учёта регистра имени или null, если его нет.
     */
    public function header(string $name): ?string
    {
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    /**
     * Проверяет, что Content-Type запроса — application/json (параметры вроде charset допустимы).
     */
    public function isJson(): bool
    {
        $type = strtolower(trim(explode(';', (string) $this->header(Header::CONTENT_TYPE))[0]));

        return $type === self::JSON_MIME_TYPE;
    }

    /**
     * Возвращает декодированное JSON-тело или пустой массив, если тело отсутствует или некорректно.
     */
    public function json(): array
    {
        return self::decodeJson($this->rawBody);
    }

    /**
     * Строго разбирает тело запроса.
     *
     * Возвращает null, если тело пустое, не является корректным JSON или не JSON-объект.
     */
    public function parseJson(): ?array
    {
        if (trim($this->rawBody) === '') {
            return null;
        }

        try {
            if (!is_object(json_decode($this->rawBody, false, flags: JSON_THROW_ON_ERROR))) {
                return null;
            }

            return json_decode($this->rawBody, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
    }

    /**
     * Декодирует JSON-строку в массив; для пустой строки, некорректного JSON и скаляров возвращает пустой массив.
     */
    public static function decodeJson(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
