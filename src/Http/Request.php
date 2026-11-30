<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly string $rawBody = '',
        /** @var array<string, string> */
        private readonly array $headers = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/') ?: '/';

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $path,
            $_GET,
            file_get_contents('php://input') ?: '',
            ['Content-Type' => (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '')],
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /** @return array<string, mixed> */
    public function query(): array
    {
        return $this->query;
    }

    public function queryString(string $key, ?string $default = null): ?string
    {
        $value = $this->query[$key] ?? $default;

        return $value === null ? null : (string) $value;
    }

    public function header(string $name): ?string
    {
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    /** Content-Type запроса — application/json (параметры вроде charset допустимы). */
    public function isJson(): bool
    {
        $type = strtolower(trim(explode(';', (string) $this->header('Content-Type'))[0]));

        return $type === 'application/json';
    }

    /** @return array<string, mixed> декодированное JSON-тело запроса или [], если оно отсутствует или некорректно */
    public function json(): array
    {
        return self::decodeJson($this->rawBody);
    }

    /**
     * Строгий разбор тела: null, если тело пустое, не является корректным JSON или не JSON-объект.
     *
     * @return array<string, mixed>|null
     */
    public function parseJson(): ?array
    {
        if (trim($this->rawBody) === '') {
            return null;
        }

        try {
            if (!is_object(json_decode($this->rawBody, false, 512, JSON_THROW_ON_ERROR))) {
                return null;
            }

            return json_decode($this->rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
    }

    /** @return array<string, mixed> */
    public static function decodeJson(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
