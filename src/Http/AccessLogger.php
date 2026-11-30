<?php

declare(strict_types=1);

namespace App\Http;

use App\Enums\ResponseCodesEnum;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Пишет одну строку лога на запрос: метод, путь, HTTP-статус и время выполнения.
 */
final class AccessLogger
{
    /**
     * Количество наносекунд в миллисекунде.
     *
     * @var int
     */
    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    /**
     * Количество знаков после запятой во времени выполнения, мс.
     *
     * @var int
     */
    private const int DURATION_PRECISION = 1;

    /**
     * Событие лога для строки о запросе.
     *
     * @var string
     */
    private const string LOG_EVENT = 'http.request';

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

        $this->logger->log($status >= ResponseCodesEnum::InternalServerError->value ? LogLevel::ERROR : LogLevel::INFO, self::LOG_EVENT, [
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $status,
            'duration_ms' => round(
                (hrtime(true) - $startedAtNs) / self::NANOSECONDS_PER_MILLISECOND,
                self::DURATION_PRECISION
            ),
        ]);
    }
}
