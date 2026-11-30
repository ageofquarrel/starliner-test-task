<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Response;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    public function testNotFoundDefaultsToNotFoundMessage(): void
    {
        $response = Response::notFound();

        self::assertSame(ResponseCodesEnum::NotFound, $response->status());
        self::assertSame(ErrorMessages::NOT_FOUND, $response->body());
    }

    public function testJsonKeepsCyrillicAndSlashesUnescaped(): void
    {
        $response = Response::json(['m' => 'Москва/СПб']);

        self::assertSame('{"m":"Москва/СПб"}', $response->body());
        self::assertSame(ResponseCodesEnum::Ok, $response->status());
    }

    public function testJsonSurvivesInvalidUtf8(): void
    {
        $decoded = json_decode(Response::json(['m' => "bad\xB1"])->body(), true);

        self::assertIsArray($decoded);
    }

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

    public function testSecurityHeadersApplyToJsonAndErrorResponsesToo(): void
    {
        foreach ([Response::json([]), Response::notFound(), Response::json([], ResponseCodesEnum::InternalServerError)] as $response) {
            self::assertArrayHasKey('Content-Security-Policy', $response->finalHeaders());
            self::assertArrayHasKey('X-Frame-Options', $response->finalHeaders());
        }
    }

    public function testExplicitHeaderWinsOverSecurityDefault(): void
    {
        $headers = Response::html('x')->withHeaders(['X-Frame-Options' => 'SAMEORIGIN'])->finalHeaders();

        self::assertSame('SAMEORIGIN', $headers['X-Frame-Options']);
    }

    public function testWithHeadersMergesAndDoesNotMutateTheOriginal(): void
    {
        $original = Response::json([]);
        $changed = $original->withHeaders(['Allow' => 'POST']);

        self::assertArrayNotHasKey('Allow', $original->headers());
        self::assertSame('POST', $changed->headers()['Allow']);
        self::assertArrayHasKey('Content-Type', $changed->headers());
    }
}
