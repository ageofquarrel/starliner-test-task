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

    public function testQueryStringAccessor(): void
    {
        $request = new Request('GET', '/', ['page' => 2]);

        self::assertSame('2', $request->queryString('page'));
        self::assertNull($request->queryString('missing'));
        self::assertSame('d', $request->queryString('missing', 'd'));
    }
}
