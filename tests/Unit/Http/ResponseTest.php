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

    public function testWithHeadersMergesAndDoesNotMutateTheOriginal(): void
    {
        $original = Response::json([]);
        $changed = $original->withHeaders(['Allow' => 'POST']);

        self::assertArrayNotHasKey('Allow', $original->headers());
        self::assertSame('POST', $changed->headers()['Allow']);
        self::assertArrayHasKey('Content-Type', $changed->headers());
    }
}
