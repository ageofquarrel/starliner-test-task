<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Enums\ResponseCodesEnum;
use App\Http\AccessLogger;
use App\Http\Request;
use App\Http\Response;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

/**
 * Тесты строки лога о запросе.
 */
final class AccessLoggerTest extends TestCase
{
    /**
     * Сколько наносекунд назад «начался» запрос.
     *
     * @var int
     */
    private const int ELAPSED_NS = 5_000_000;

    /**
     * То же время в миллисекундах — минимальное ожидаемое значение duration_ms.
     *
     * @var float
     */
    private const float ELAPSED_MS = 5.0;

    private TestHandler $handler;
    private AccessLogger $accessLogger;

    /**
     * Создаёт логгер запросов с тестовым хендлером перед каждым тестом.
     */
    protected function setUp(): void
    {
        $this->handler = new TestHandler();
        $this->accessLogger = new AccessLogger(new Logger('t', [$this->handler]));
    }

    /**
     * В лог попадают метод, путь, статус и время выполнения.
     */
    public function testLogsMethodPathStatusAndDuration(): void
    {
        $this->accessLogger->record(
            new Request('POST', '/api/train-route'),
            Response::json([], ResponseCodesEnum::UnprocessableEntity),
            hrtime(true) - self::ELAPSED_NS,
        );

        $record = $this->handler->getRecords()[0];
        self::assertSame('http.request', $record->message);
        self::assertSame(Level::Info, $record->level);
        self::assertSame('POST', $record->context['method']);
        self::assertSame('/api/train-route', $record->context['path']);
        self::assertSame(ResponseCodesEnum::UnprocessableEntity->value, $record->context['status']);
        self::assertGreaterThanOrEqual(self::ELAPSED_MS, $record->context['duration_ms']);
    }

    /**
     * Ответы 5xx пишутся с уровнем error.
     */
    public function testServerErrorsAreLoggedAsErrors(): void
    {
        $this->accessLogger->record(
            new Request('GET', '/'),
            Response::html('x', ResponseCodesEnum::InternalServerError),
            hrtime(true),
        );

        self::assertTrue($this->handler->hasErrorThatContains('http.request'));
    }
}
