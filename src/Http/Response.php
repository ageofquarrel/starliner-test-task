<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\ErrorMessages;

final class Response
{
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

    public function send(): void
    {
        http_response_code($this->status->value);

        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }

        echo $this->body;
    }
}
