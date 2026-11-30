<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\DTO\TrainRouteDTO;
use App\Services\Cache\FileRouteCache;
use App\Services\Soap\ProviderRejectedInputException;
use App\Services\Soap\ProviderUnavailableException;
use App\Services\Soap\TrainServiceException;
use App\Services\TrainRouteService;
use App\Support\ErrorMessages;
use LogicException;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixtureTrainClient;
use Throwable;

final class TrainRouteServiceTest extends TestCase
{
    private TestHandler $log;

    /** @var list<string> */
    private array $cacheDirs = [];

    protected function setUp(): void
    {
        $this->log = new TestHandler();
    }

    public function testReturnsParsedRouteAndPassesDtoToClient(): void
    {
        $client = FixtureTrainClient::fromFixture('success_multi');

        $route = $this->service($client)->getRoute($this->dto());

        self::assertSame('016А', $route->description()['number']);
        self::assertSame(['МОСКВА', 'ТВЕРЬ'], array_column($route->routes()[0]['stops'], 'stop'));
        self::assertSame(
            [['train' => '016А', 'from' => '2000000', 'to' => '2004000', 'day' => 1, 'month' => 2]],
            $client->calls,
        );
    }

    public function testSingleCollapsedElementsAreHandled(): void
    {
        $route = $this->service(FixtureTrainClient::fromFixture('success_single'))->getRoute($this->dto());

        self::assertCount(1, $route->routes());
        self::assertCount(1, $route->routes()[0]['stops']);
    }

    public function testSecondIdenticalRequestIsServedFromCache(): void
    {
        $cache = $this->cache();
        $client = FixtureTrainClient::fromFixture('success_multi');
        $service = new TrainRouteService($client, new Logger('t', [$this->log]), $cache);

        $first = $service->getRoute($this->dto());
        $second = $service->getRoute($this->dto());

        self::assertCount(1, $client->calls, 'SOAP must be called only once');
        self::assertSame($first->toArray(), $second->toArray());
        self::assertTrue($this->log->hasInfoThatContains('train_route.cache_hit'));
    }

    public function testDifferentParametersAreNotSharedInCache(): void
    {
        $client = FixtureTrainClient::fromFixture('success_multi');
        $service = new TrainRouteService($client, new Logger('t', [$this->log]), $this->cache());

        $service->getRoute($this->dto());
        $service->getRoute(new TrainRouteDTO('016А', '2000000', '2004000', 2, 2));

        self::assertCount(2, $client->calls);
    }

    public function testFailuresAreNeverCached(): void
    {
        $cache = $this->cache();
        $failing = FixtureTrainClient::failing(ProviderUnavailableException::unavailable());

        try {
            (new TrainRouteService($failing, new Logger('t', [$this->log]), $cache))->getRoute($this->dto());
        } catch (TrainServiceException) {
        }

        $ok = FixtureTrainClient::fromFixture('success_multi');
        (new TrainRouteService($ok, new Logger('t', [$this->log]), $cache))->getRoute($this->dto());

        self::assertCount(1, $ok->calls);
    }

    public function testOutageInsideNormalResponseIsNotCached(): void
    {
        $cache = $this->cache();
        $outage = FixtureTrainClient::fromFixture('provider_unavailable_field');

        try {
            (new TrainRouteService($outage, new Logger('t', [$this->log]), $cache))->getRoute($this->dto());
        } catch (ProviderUnavailableException) {
        }

        $ok = FixtureTrainClient::fromFixture('success_multi');
        (new TrainRouteService($ok, new Logger('t', [$this->log]), $cache))->getRoute($this->dto());

        self::assertCount(1, $ok->calls);
    }

    private function cache(): FileRouteCache
    {
        $dir = sys_get_temp_dir() . '/svc_cache_' . bin2hex(random_bytes(4));
        $this->cacheDirs[] = $dir;

        return new FileRouteCache($dir, 60);
    }

    protected function tearDown(): void
    {
        foreach ($this->cacheDirs as $dir) {
            array_map('unlink', glob($dir . '/*') ?: []);
            @rmdir($dir);
        }
    }

    public function testLogsRequestAndSuccess(): void
    {
        $this->service(FixtureTrainClient::fromFixture('success_multi'))->getRoute($this->dto());

        self::assertTrue($this->log->hasInfoThatContains('train_route.request'));
        self::assertTrue($this->log->hasInfoThatContains('train_route.success'));
        self::assertFalse($this->log->hasRecords(Level::Error));
        self::assertSame('016А', $this->log->getRecords()[0]->context['train']);
    }

    public function testClientProviderUnavailableIsRethrownSameInstanceAndLogged(): void
    {
        $failure = ProviderUnavailableException::unavailable();
        $service = $this->service(FixtureTrainClient::failing($failure));

        $thrown = $this->thrownBy(fn () => $service->getRoute($this->dto()));

        self::assertSame($failure, $thrown);
        self::assertTrue($this->log->hasErrorThatContains('train_route.failed'));
        self::assertSame(ProviderUnavailableException::class, $this->errorContext()['exception']);
    }

    public function testUserInputErrorFromProviderIsLoggedAsWarningNotError(): void
    {
        $failure = new ProviderRejectedInputException('raw', ['to' => 'x']);

        try {
            $this->service(FixtureTrainClient::failing($failure))->getRoute($this->dto());
            self::fail('Expected exception');
        } catch (TrainServiceException $e) {
            self::assertSame($failure, $e);
        }

        self::assertTrue($this->log->hasWarningThatContains('train_route.failed'));
        self::assertFalse($this->log->hasRecords(Level::Error));
    }

    public function testClientGenericServiceExceptionIsRethrownSameInstanceAndLogged(): void
    {
        $failure = new TrainServiceException('boom');
        $service = $this->service(FixtureTrainClient::failing($failure));

        $thrown = $this->thrownBy(fn () => $service->getRoute($this->dto()));

        self::assertSame($failure, $thrown);
        self::assertTrue($this->log->hasErrorThatContains('train_route.failed'));
        self::assertSame('boom', $this->errorContext()['message']);
    }

    public function testProviderOutageInsideRegularResponseBecomesProviderUnavailable(): void
    {
        $client = FixtureTrainClient::fromFixture('provider_unavailable_field');

        $this->expectException(ProviderUnavailableException::class);
        $this->expectExceptionMessage(ErrorMessages::PROVIDER_UNAVAILABLE);

        try {
            $this->service($client)->getRoute($this->dto());
        } finally {
            self::assertTrue($this->log->hasErrorThatContains('train_route.upstream_failure'));
            self::assertFalse($this->log->hasInfoThatContains('train_route.success'));
        }
    }

    public function testEmptyResponseIsRejected(): void
    {
        $this->expectException(TrainServiceException::class);
        $this->expectExceptionMessage(ErrorMessages::SOAP_EMPTY_RESPONSE);

        try {
            $this->service(FixtureTrainClient::fromFixture('empty'))->getRoute($this->dto());
        } finally {
            self::assertTrue($this->log->hasErrorThatContains('train_route.upstream_failure'));
        }
    }

    public function testResponseWithoutDescriptionAndRoutesIsRejected(): void
    {
        $client = FixtureTrainClient::returning((object) ['return' => (object) ['something' => 'else']]);

        $this->expectException(TrainServiceException::class);
        $this->expectExceptionMessage(ErrorMessages::SOAP_EMPTY_RESPONSE);

        $this->service($client)->getRoute($this->dto());
    }

    public function testUnexpectedNonServiceExceptionIsNotSwallowed(): void
    {
        $this->expectException(LogicException::class);

        $this->service(FixtureTrainClient::failing(new LogicException('bug')))->getRoute($this->dto());
    }

    private function thrownBy(callable $action): Throwable
    {
        try {
            $action();
        } catch (Throwable $e) {
            return $e;
        }

        self::fail('Expected the action to throw');
    }

    /** @return array<string, mixed> */
    private function errorContext(): array
    {
        foreach ($this->log->getRecords() as $record) {
            if ($record->level === Level::Error) {
                return $record->context;
            }
        }

        self::fail('No error record was logged');
    }

    private function service(FixtureTrainClient $client): TrainRouteService
    {
        return new TrainRouteService($client, new Logger('test', [$this->log]));
    }

    private function dto(): TrainRouteDTO
    {
        return new TrainRouteDTO('016А', '2000000', '2004000', 1, 2);
    }
}
