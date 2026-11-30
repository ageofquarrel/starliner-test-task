<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\ErrorMessages;

final class Response
{
    /**
     * Заголовки безопасности по умолчанию. Задаются в приложении, а не только в nginx,
     * чтобы работали и со встроенным сервером (php -S). Явно заданные заголовки ответа имеют приоритет.
     * Инлайновых скриптов и стилей в шаблонах нет, поэтому CSP строгий.
     */
    public const array SECURITY_HEADERS = [
        'Content-Security-Policy' => "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'no-referrer',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
    ];

    public function __construct(
        private readonly string $body,
        private readonly ResponseCodesEnum $status = ResponseCodesEnum::Ok,
        private readonly array $headers = [],
    ) {
    }

    public static function html(string $body, ResponseCodesEnum $status = ResponseCodesEnum::Ok): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function notFound(string $body = ErrorMessages::NOT_FOUND): self
    {
        return self::html($body, ResponseCodesEnum::NotFound);
    }

    /** @param array<string, mixed> $data */
    public static function json(array $data, ResponseCodesEnum $status = ResponseCodesEnum::Ok): self
    {
        return new self(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    public function status(): ResponseCodesEnum
    {
        return $this->status;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function body(): string
    {
        return $this->body;
    }

    /** @param array<string, string> $headers */
    public function withHeaders(array $headers): self
    {
        return new self($this->body, $this->status, [...$this->headers, ...$headers]);
    }

    /** @return array<string, string> заголовки, фактически отправляемые клиенту */
    public function finalHeaders(): array
    {
        return [...self::SECURITY_HEADERS, ...$this->headers];
    }

    public function send(): void
    {
        http_response_code($this->status->value);
        header_remove('X-Powered-By');

        foreach ($this->finalHeaders() as $name => $value) {
            header("{$name}: {$value}");
        }

        echo $this->body;
    }
}
