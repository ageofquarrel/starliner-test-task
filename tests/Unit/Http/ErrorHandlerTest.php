<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\ErrorHandler;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ErrorHandlerTest extends TestCase
{
    private TestHandler $log;

    protected function setUp(): void
    {
        $this->log = new TestHandler();
    }

    // ---- HttpException (404 / 405) ---------------------------------------------------------

    public function testHttpExceptionOnApiPathBecomesJsonWithItsOwnStatus(): void
    {
        $response = $this->handler()->handle(
            new HttpException(ResponseCodesEnum::NotFound, ErrorMessages::NOT_FOUND),
            new Request('POST', '/api/unknown'),
        );

        self::assertSame(ResponseCodesEnum::NotFound, $response->status());
        self::assertSame(['success' => false, 'message' => ErrorMessages::NOT_FOUND], $this->json($response));
        self::assertSame('application/json; charset=utf-8', $response->headers()['Content-Type']);
    }

    public function testHttpExceptionKeepsItsHeaders(): void
    {
        $response = $this->handler()->handle(
            new HttpException(ResponseCodesEnum::MethodNotAllowed, ErrorMessages::METHOD_NOT_ALLOWED, ['Allow' => 'POST']),
            new Request('GET', '/api/train-route'),
        );

        self::assertSame(ResponseCodesEnum::MethodNotAllowed, $response->status());
        self::assertSame('POST', $response->headers()['Allow']);
        self::assertSame(ErrorMessages::METHOD_NOT_ALLOWED, $this->json($response)['message']);
    }

    public function testHttpExceptionOnPagePathBecomesHtml(): void
    {
        $response = $this->handler()->handle(
            new HttpException(ResponseCodesEnum::NotFound, ErrorMessages::NOT_FOUND),
            new Request('GET', '/nope'),
        );

        self::assertSame(ResponseCodesEnum::NotFound, $response->status());
        self::assertSame(ErrorMessages::NOT_FOUND, $response->body());
        self::assertSame('text/html; charset=utf-8', $response->headers()['Content-Type']);
    }

    public function testHtmlResponseEscapesTheMessage(): void
    {
        $response = $this->handler()->handle(
            new HttpException(ResponseCodesEnum::NotFound, '<script>alert(1)</script>'),
            new Request('GET', '/nope'),
        );

        self::assertStringNotContainsString('<script>', $response->body());
        self::assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $response->body());
    }

    public function testHttpExceptionIsNotLogged(): void
    {
        $this->handler()->handle(new HttpException(ResponseCodesEnum::NotFound, 'x'), new Request('GET', '/nope'));

        self::assertSame([], $this->log->getRecords());
    }

    /** Only paths under /api/ are JSON; '/apiary' or '/api' are ordinary pages. */
    public function testOnlyPathsUnderApiGetJson(): void
    {
        foreach (['/api', '/apiary', '/'] as $path) {
            $response = $this->handler()->handle(new RuntimeException('x'), new Request('GET', $path));

            self::assertSame('text/html; charset=utf-8', $response->headers()['Content-Type'], $path);
        }

        $response = $this->handler()->handle(new RuntimeException('x'), new Request('GET', '/api/anything'));
        self::assertSame('application/json; charset=utf-8', $response->headers()['Content-Type']);
    }

    // ---- unexpected exceptions -> 500 --------------------------------------------------------

    public function testUnexpectedExceptionOnApiBecomesGeneric500Json(): void
    {
        $response = $this->handler()->handle(
            new RuntimeException('SQL password=hunter2 at /var/www/html/secret.php'),
            new Request('POST', '/api/train-route'),
        );

        self::assertSame(ResponseCodesEnum::InternalServerError, $response->status());
        self::assertSame(['success' => false, 'message' => ErrorMessages::INTERNAL_ERROR], $this->json($response));
        self::assertStringNotContainsString('hunter2', $response->body());
        self::assertStringNotContainsString('/var/www', $response->body());
    }

    public function testUnexpectedExceptionOnPageBecomesGeneric500Html(): void
    {
        $response = $this->handler()->handle(new RuntimeException('secret'), new Request('GET', '/'));

        self::assertSame(ResponseCodesEnum::InternalServerError, $response->status());
        self::assertSame(ErrorMessages::INTERNAL_ERROR, $response->body());
    }

    public function testUnexpectedExceptionIsLoggedWithContext(): void
    {
        $e = new RuntimeException('boom');

        $this->handler()->handle($e, new Request('GET', '/'));

        self::assertTrue($this->log->hasErrorThatContains('unhandled_exception'));
        $context = $this->log->getRecords()[0]->context;
        self::assertSame(RuntimeException::class, $context['exception']);
        self::assertSame('boom', $context['message']);
        self::assertSame($e->getFile(), $context['file']);
        self::assertSame($e->getLine(), $context['line']);
    }

    public function testBrokenLoggerFallsBackToPlainLogAndStillReturns500(): void
    {
        $fallback = [];
        $handler = new ErrorHandler(
            static fn () => throw new RuntimeException('logger is down'),
            static function (string $line) use (&$fallback): void {
                $fallback[] = $line;
            },
        );

        $response = $handler->handle(new RuntimeException('boom'), new Request('GET', '/api/train-route'));

        self::assertSame(ResponseCodesEnum::InternalServerError, $response->status());
        self::assertCount(1, $fallback);
        self::assertStringStartsWith('[unhandled] ', $fallback[0]);
        self::assertStringContainsString('boom', $fallback[0]);
    }

    public function testLoggerIsResolvedLazilyOnlyForUnexpectedErrors(): void
    {
        $resolved = 0;
        $handler = new ErrorHandler(function () use (&$resolved) {
            $resolved++;

            return new Logger('t', [$this->log]);
        });

        $handler->handle(new HttpException(ResponseCodesEnum::NotFound, 'x'), new Request('GET', '/'));
        self::assertSame(0, $resolved);

        $handler->handle(new RuntimeException('x'), new Request('GET', '/'));
        self::assertSame(1, $resolved);
    }

    private function handler(): ErrorHandler
    {
        return new ErrorHandler(fn () => new Logger('test', [$this->log]));
    }

    /** @return array<string, mixed> */
    private function json(Response $response): array
    {
        return json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
    }
}
