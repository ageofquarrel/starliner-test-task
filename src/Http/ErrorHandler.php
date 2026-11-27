<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\ErrorMessages;
use Closure;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Превращает всё, что не поймали контроллеры, в ответ: HttpException сохраняет свои
 * статус и заголовки, всё остальное логируется и становится общей ошибкой 500 без подробностей.
 * Пути /api/* получают JSON, остальные пути — HTML.
 */
final class ErrorHandler
{
    /**
     * @param Closure(): LoggerInterface $loggerProvider создаётся лениво: приложение могло упасть ещё до появления логгера
     * @param Closure(string): void|null $fallbackLog используется, если сломан сам логгер; по умолчанию error_log()
     */
    public function __construct(
        private readonly Closure $loggerProvider,
        private readonly ?Closure $fallbackLog = null,
    ) {
    }

    public function handle(Throwable $e, Request $request): Response
    {
        if ($e instanceof HttpException) {
            return $this->respond($request, $e->status(), $e->getMessage(), $e->headers());
        }

        $this->log($e);

        return $this->respond($request, ResponseCodesEnum::InternalServerError, ErrorMessages::INTERNAL_ERROR);
    }

    /** @param array<string, string> $headers */
    private function respond(Request $request, ResponseCodesEnum $status, string $message, array $headers = []): Response
    {
        $response = str_starts_with($request->path(), '/api/')
            ? Response::json(['success' => false, 'message' => $message], $status)
            : Response::html(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'), $status);

        return $response->withHeaders($headers);
    }

    private function log(Throwable $e): void
    {
        $context = [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];

        try {
            ($this->loggerProvider)()->error('unhandled_exception', $context);
        } catch (Throwable) {
            $line = '[unhandled] ' . json_encode($context, JSON_UNESCAPED_UNICODE);

            $this->fallbackLog !== null ? ($this->fallbackLog)($line) : error_log($line);
        }
    }
}
