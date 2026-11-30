<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Log\LoggerInterface;

/**
 * Пишет одну строку лога на запрос: метод, путь, HTTP-статус и время выполнения.
 */
final class AccessLogger
{
    private const NANOSECONDS_PER_MILLISECOND = 1_000_000;

    /**
     * Инициализация.
     */
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    /**
     * Записывает запрос в лог; ответы 5xx пишутся с уровнем error, остальные — info.
     */
    public function record(Request $request, Response $response, int $startedAtNs): void
    {
        $status = $response->status()->value;

        $this->logger->log($status >= ResponseCodesEnum::InternalServerError->value ? 'error' : 'info', 'http.request', [
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $status,
            'duration_ms' => round((hrtime(true) - $startedAtNs) / self::NANOSECONDS_PER_MILLISECOND, 1),
        ]);
    }
}
