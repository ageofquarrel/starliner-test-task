<?php

declare(strict_types=1);

namespace App\Support;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Добавляет идентификатор запроса в каждую запись лога, чтобы собрать все строки одного запроса.
 */
final class RequestIdProcessor implements ProcessorInterface
{
    /**
     * Инициализация.
     */
    public function __construct(private readonly string $requestId)
    {
    }

    /**
     * Добавляет request_id в extra записи лога.
     */
    public function __invoke(LogRecord $record): LogRecord
    {
        $record->extra['request_id'] = $this->requestId;

        return $record;
    }
}
