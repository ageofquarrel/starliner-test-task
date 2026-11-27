<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\ErrorMessages;
use Closure;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Turns anything that escaped the controllers into a response: HttpException keeps its own
 * status/headers, everything else is logged and becomes a generic 500 with no internals.
 * /api/* paths get JSON, other paths get HTML.
 */
final class ErrorHandler
{
    /**
     * @param Closure(): LoggerInterface $loggerProvider resolved lazily: the app may have failed before it had a logger
     * @param Closure(string): void|null $fallbackLog used when the logger itself is broken; error_log() by default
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
