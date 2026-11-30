<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testDecodesValidJsonObject(): void
    {
        self::assertSame(
            ['train' => '016А', 'day' => 15],
            Request::decodeJson('{"train":"016А","day":15}'),
        );
    }

    public function testEmptyBodyDecodesToEmptyArray(): void
    {
        self::assertSame([], Request::decodeJson(''));
        self::assertSame([], Request::decodeJson('   '));
    }

    public function testInvalidJsonDecodesToEmptyArray(): void
    {
        self::assertSame([], Request::decodeJson('{not json'));
    }

    public function testNonObjectJsonDecodesToEmptyArray(): void
    {
        self::assertSame([], Request::decodeJson('"just a string"'));
        self::assertSame([], Request::decodeJson('123'));
    }

    public function testJsonReadsTheRawBody(): void
    {
        $request = new Request('POST', '/api/train-route', [], '{"train":"016А"}');

        self::assertSame(['train' => '016А'], $request->json());
    }

    public function testJsonOfRequestWithoutBodyIsEmpty(): void
    {
        self::assertSame([], (new Request('POST', '/'))->json());
    }

    public function testFromGlobalsNormalizesMethodAndPath(): void
    {
        $backup = $_SERVER;
        $_SERVER['REQUEST_METHOD'] = 'post';
        $_SERVER['REQUEST_URI'] = '/api/train-route/?x=1';

        try {
            $request = Request::fromGlobals();
        } finally {
            $_SERVER = $backup;
        }

        self::assertSame('POST', $request->method());
        self::assertSame('/api/train-route', $request->path());
    }

    /** @return array<string, array{0: string, 1: ?array}> */
    public static function parseJsonCases(): array
    {
        return [
            'object' => ['{"a":1}', ['a' => 1]],
            'empty object' => ['{}', []],
            'nested' => ['{"a":{"b":[1]}}', ['a' => ['b' => [1]]]],
            'empty' => ['', null],
            'spaces' => ['   ', null],
            'broken' => ['{"a":', null],
            'list' => ['[1]', null],
            'empty list' => ['[]', null],
            'string' => ['"x"', null],
            'number' => ['1', null],
            'null' => ['null', null],
            'true' => ['true', null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('parseJsonCases')]
    public function testParseJsonIsStrict(string $raw, ?array $expected): void
    {
        self::assertSame($expected, (new Request('POST', '/', [], $raw))->parseJson());
    }

    public function testHeaderLookupIsCaseInsensitive(): void
    {
        $request = new Request('POST', '/', [], '', ['Content-Type' => 'application/json']);

        self::assertSame('application/json', $request->header('content-type'));
        self::assertNull($request->header('X-Missing'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('contentTypes')]
    public function testIsJson(?string $type, bool $expected): void
    {
        $request = new Request('POST', '/', [], '', $type === null ? [] : ['Content-Type' => $type]);

        self::assertSame($expected, $request->isJson());
    }

    /** @return array<string, array{0: ?string, 1: bool}> */
    public static function contentTypes(): array
    {
        return [
            'plain json' => ['application/json', true],
            'with charset' => ['application/json; charset=utf-8', true],
            'mixed case' => ['Application/JSON', true],
            'text/plain' => ['text/plain', false],
            'form' => ['application/x-www-form-urlencoded', false],
            'lookalike' => ['application/jsonp', false],
            'empty' => ['', false],
            'missing' => [null, false],
        ];
    }

    public function testFromGlobalsReadsContentType(): void
    {
        $backup = $_SERVER;
        $_SERVER['CONTENT_TYPE'] = 'application/json';

        try {
            $request = Request::fromGlobals();
        } finally {
            $_SERVER = $backup;
        }

        self::assertTrue($request->isJson());
    }

    public function testQueryStringAccessor(): void
    {
        $request = new Request('GET', '/', ['page' => 2]);

        self::assertSame('2', $request->queryString('page'));
        self::assertNull($request->queryString('missing'));
        self::assertSame('d', $request->queryString('missing', 'd'));
    }
}
