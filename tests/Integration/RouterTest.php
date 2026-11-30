<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Controllers\HomeController;
use App\Controllers\TrainController;
use App\Core\Router;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\ResponseCodesEnum;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private function router(): Router
    {
        return new Router(require __DIR__ . '/../../config/routes.php');
    }

    public function testDispatchesApiRoute(): void
    {
        [$class, $action] = $this->router()->dispatch(new Request('POST', '/api/train-route'));

        self::assertSame([TrainController::class, 'route'], [$class, $action]);
    }

    public function testDispatchesHome(): void
    {
        [$class] = $this->router()->dispatch(new Request('GET', '/'));

        self::assertSame(HomeController::class, $class);
    }

    public function testHeadIsDispatchedToTheGetHandler(): void
    {
        [$class, $action] = $this->router()->dispatch(new Request('HEAD', '/'));

        self::assertSame([HomeController::class, 'index'], [$class, $action]);
    }

    public function testHeadOnPostOnlyRouteIs405(): void
    {
        try {
            $this->router()->dispatch(new Request('HEAD', '/api/train-route'));
            self::fail('Expected HttpException');
        } catch (HttpException $e) {
            self::assertSame(ResponseCodesEnum::MethodNotAllowed, $e->status());
            self::assertSame(['Allow' => 'POST'], $e->headers());
        }
    }

    public function testWrongMethodIs405WithAllowHeader(): void
    {
        try {
            $this->router()->dispatch(new Request('GET', '/api/train-route'));
            self::fail('Expected HttpException');
        } catch (HttpException $e) {
            self::assertSame(ResponseCodesEnum::MethodNotAllowed, $e->status());
            self::assertSame(['Allow' => 'POST'], $e->headers());
        }
    }

    public function testUnknownPathIs404(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Not found');

        $this->router()->dispatch(new Request('GET', '/nope'));
    }

    public function testPostToHomeIs405WithAllowGet(): void
    {
        try {
            $this->router()->dispatch(new Request('POST', '/'));
            self::fail('Expected HttpException');
        } catch (HttpException $e) {
            self::assertSame(ResponseCodesEnum::MethodNotAllowed, $e->status());
            self::assertSame(['Allow' => 'GET, HEAD'], $e->headers());
            self::assertSame('Method not allowed', $e->getMessage());
        }
    }

    public function testUnknownApiPathIs404EvenForPost(): void
    {
        try {
            $this->router()->dispatch(new Request('POST', '/api/unknown'));
            self::fail('Expected HttpException');
        } catch (HttpException $e) {
            self::assertSame(ResponseCodesEnum::NotFound, $e->status());
            self::assertSame([], $e->headers());
        }
    }
}
