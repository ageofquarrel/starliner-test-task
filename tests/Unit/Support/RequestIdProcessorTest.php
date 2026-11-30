<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\RequestIdProcessor;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

/**
 * Тесты добавления request_id в записи лога.
 */
final class RequestIdProcessorTest extends TestCase
{
    /**
     * Каждая запись лога получает request_id.
     */
    public function testEveryRecordGetsTheRequestId(): void
    {
        $handler = new TestHandler();
        $logger = new Logger('t', [$handler], [new RequestIdProcessor('abc123')]);

        $logger->info('one');
        $logger->error('two');

        foreach ($handler->getRecords() as $record) {
            self::assertSame('abc123', $record->extra['request_id']);
        }
        self::assertCount(2, $handler->getRecords());
    }
}
