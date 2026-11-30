<?php

declare(strict_types=1);

namespace App\Http;

use App\Enums\ResponseCodesEnum;
use App\Support\ErrorMessages;

/**
 * HTTP-ответ: тело, статус и заголовки. Неизменяемый.
 */
final class Response
{
    /**
     * Content-Type HTML-ответа.
     *
     * @var string
     */
    private const string CONTENT_TYPE_HTML = 'text/html; charset=utf-8';

    /**
     * Content-Type JSON-ответа.
     *
     * @var string
     */
    private const string CONTENT_TYPE_JSON = 'application/json; charset=utf-8';

    /**
     * Заголовки безопасности по умолчанию.
     *
     * Задаются в приложении, а не только в nginx, чтобы работали и со встроенным сервером (php -S).
     * Явно заданные заголовки ответа имеют приоритет. Инлайновых скриптов и стилей в шаблонах нет,
     * поэтому CSP строгий.
     *
     * @var array
     */
    public const array SECURITY_HEADERS = [
        'Content-Security-Policy' => "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'no-referrer',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
    ];

    /**
     * Инициализация.
     */
    public function __construct(
        private readonly string $body,
        private readonly ResponseCodesEnum $status = ResponseCodesEnum::Ok,
        private readonly array $headers = [],
    ) {
    }

    /**
     * Создаёт HTML-ответ.
     */
    public static function html(string $body, ResponseCodesEnum $status = ResponseCodesEnum::Ok): self
    {
        return new self($body, $status, [Header::CONTENT_TYPE => self::CONTENT_TYPE_HTML]);
    }

    /**
     * Создаёт HTML-ответ 404.
     */
    public static function notFound(string $body = ErrorMessages::NOT_FOUND): self
    {
        return self::html($body, ResponseCodesEnum::NotFound);
    }

    /**
     * Создаёт JSON-ответ.
     *
     * Кириллица и слеши не экранируются, невалидный UTF-8 заменяется, чтобы ответ всегда был корректным JSON.
     */
    public static function json(array $data, ResponseCodesEnum $status = ResponseCodesEnum::Ok): self
    {
        return new self(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR),
            $status,
            [Header::CONTENT_TYPE => self::CONTENT_TYPE_JSON],
        );
    }

    /**
     * Возвращает HTTP-статус.
     */
    public function status(): ResponseCodesEnum
    {
        return $this->status;
    }

    /**
     * Возвращает заголовки, заданные для ответа (без заголовков безопасности по умолчанию).
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * Возвращает тело ответа.
     */
    public function body(): string
    {
        return $this->body;
    }

    /**
     * Возвращает копию ответа с добавленными заголовками.
     */
    public function withHeaders(array $headers): self
    {
        return new self($this->body, $this->status, [...$this->headers, ...$headers]);
    }

    /**
     * Возвращает заголовки, фактически отправляемые клиенту: заголовки безопасности плюс заголовки ответа.
     */
    public function finalHeaders(): array
    {
        return [...self::SECURITY_HEADERS, ...$this->headers];
    }

    /**
     * Отправляет статус, заголовки и тело клиенту.
     */
    public function send(): void
    {
        http_response_code($this->status->value);
        header_remove(Header::POWERED_BY);

        foreach ($this->finalHeaders() as $name => $value) {
            header("{$name}: {$value}");
        }

        echo $this->body;
    }
}
