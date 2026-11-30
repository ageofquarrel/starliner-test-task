<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Controllers\HomeController;
use App\Controllers\TrainController;
use App\Core\Router;
use App\Enums\ResponseCodesEnum;
use App\Exceptions\HttpException;
use App\Http\Request;
use PHPUnit\Framework\TestCase;

/**
 * Тесты роутера на реальной таблице маршрутов из config/routes.php.
 */
final class RouterTest extends TestCase
{
    /**
     * Создаёт роутер с маршрутами приложения.
     */
    private function router(): Router
    {
        return new Router(require __DIR__ . '/../../config/routes.php');
    }

    /**
     * POST /api/train-route ведёт в TrainController::route().
     */
    public function testDispatchesApiRoute(): void
    {
        [$class, $action] = $this->router()->dispatch(new Request('POST', '/api/train-route'));

        self::assertSame([TrainController::class, 'route'], [$class, $action]);
    }

    /**
     * GET / ведёт в HomeController.
     */
    public function testDispatchesHome(): void
    {
        [$class] = $this->router()->dispatch(new Request('GET', '/'));

        self::assertSame(HomeController::class, $class);
    }

    /**
     * HEAD обрабатывается тем же действием, что и GET.
     */
    public function testHeadIsDispatchedToTheGetHandler(): void
    {
        [$class, $action] = $this->router()->dispatch(new Request('HEAD', '/'));

        self::assertSame([HomeController::class, 'index'], [$class, $action]);
    }

    /**
     * HEAD на маршрут, у которого есть только POST, даёт 405 с Allow: POST.
     */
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

    /**
     * Неподходящий метод на существующем пути даёт 405 с заголовком Allow.
     */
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

    /**
     * Неизвестный путь даёт 404.
     */
    public function testUnknownPathIs404(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Not found');

        $this->router()->dispatch(new Request('GET', '/nope'));
    }

    /**
     * POST на главную даёт 405 с Allow: GET, HEAD.
     */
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

    /**
     * Неизвестный путь под /api/ даёт 404 без заголовка Allow, даже для POST.
     */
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
