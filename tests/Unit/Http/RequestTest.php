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
}
