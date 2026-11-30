<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Enums\ResponseCodesEnum;
use App\Http\Response;
use App\Support\ErrorMessages;
use PHPUnit\Framework\TestCase;

/**
 * Тесты HTTP-ответа.
 */
final class ResponseTest extends TestCase
{
    /**
     * notFound() по умолчанию отдаёт 404 со стандартным сообщением.
     */
    public function testNotFoundDefaultsToNotFoundMessage(): void
    {
        $response = Response::notFound();

        self::assertSame(ResponseCodesEnum::NotFound, $response->status());
        self::assertSame(ErrorMessages::NOT_FOUND, $response->body());
    }

    /**
     * JSON-ответ не экранирует кириллицу и слеши.
     */
    public function testJsonKeepsCyrillicAndSlashesUnescaped(): void
    {
        $response = Response::json(['m' => 'Москва/СПб']);

        self::assertSame('{"m":"Москва/СПб"}', $response->body());
        self::assertSame(ResponseCodesEnum::Ok, $response->status());
    }

    /**
     * Невалидный UTF-8 не ломает JSON-ответ.
     */
    public function testJsonSurvivesInvalidUtf8(): void
    {
        $decoded = json_decode(Response::json(['m' => "bad\xB1"])->body(), true);

        self::assertIsArray($decoded);
    }

    /**
     * В отправляемых заголовках есть заголовки безопасности и Content-Type.
     */
    public function testFinalHeadersContainSecurityHeaders(): void
    {
        $headers = Response::html('x')->finalHeaders();

        self::assertSame("default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'", $headers['Content-Security-Policy']);
        self::assertSame('nosniff', $headers['X-Content-Type-Options']);
        self::assertSame('DENY', $headers['X-Frame-Options']);
        self::assertSame('no-referrer', $headers['Referrer-Policy']);
        self::assertStringContainsString('geolocation=()', $headers['Permissions-Policy']);
        self::assertSame('text/html; charset=utf-8', $headers['Content-Type']);
    }

    /**
     * Заголовки безопасности добавляются и к JSON-ответам, и к ответам с ошибкой.
     */
    public function testSecurityHeadersApplyToJsonAndErrorResponsesToo(): void
    {
        foreach ([Response::json([]), Response::notFound(), Response::json([], ResponseCodesEnum::InternalServerError)] as $response) {
            self::assertArrayHasKey('Content-Security-Policy', $response->finalHeaders());
            self::assertArrayHasKey('X-Frame-Options', $response->finalHeaders());
        }
    }

    /**
     * Явно заданный заголовок ответа имеет приоритет над заголовком безопасности по умолчанию.
     */
    public function testExplicitHeaderWinsOverSecurityDefault(): void
    {
        $headers = Response::html('x')->withHeaders(['X-Frame-Options' => 'SAMEORIGIN'])->finalHeaders();

        self::assertSame('SAMEORIGIN', $headers['X-Frame-Options']);
    }

    /**
     * withHeaders() добавляет заголовки в копию, не меняя исходный ответ.
     */
    public function testWithHeadersMergesAndDoesNotMutateTheOriginal(): void
    {
        $original = Response::json([]);
        $changed = $original->withHeaders(['Allow' => 'POST']);

        self::assertArrayNotHasKey('Allow', $original->headers());
        self::assertSame('POST', $changed->headers()['Allow']);
        self::assertArrayHasKey('Content-Type', $changed->headers());
    }
}
