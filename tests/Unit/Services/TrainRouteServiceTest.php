<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\DTO\TrainRouteDTO;
use App\Services\Soap\ProviderUnavailableException;
use App\Services\Soap\TrainServiceException;
use App\Services\TrainRouteService;
use App\Support\ErrorMessages;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixtureTrainClient;

final class TrainRouteServiceTest extends TestCase
{
    private TestHandler $log;

    protected function setUp(): void
    {
        $this->log = new TestHandler();
    }

    // ---- positive -------------------------------------------------------------------------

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

    public function testLogsRequestAndSuccess(): void
    {
        $this->service(FixtureTrainClient::fromFixture('success_multi'))->getRoute($this->dto());

        self::assertTrue($this->log->hasInfoThatContains('train_route.request'));
        self::assertTrue($this->log->hasInfoThatContains('train_route.success'));
        self::assertFalse($this->log->hasRecords(Level::Error));
        self::assertSame('016А', $this->log->getRecords()[0]->context['train']);
    }

    // ---- negative: every exception the service throws ---------------------------------------

    public function testClientProviderUnavailableIsRethrownSameInstanceAndLogged(): void
    {
        $failure = ProviderUnavailableException::unavailable();

        $this->assertRethrown($failure);
        self::assertTrue($this->log->hasErrorThatContains('train_route.failed'));
        self::assertSame(ProviderUnavailableException::class, $this->errorContext()['exception']);
    }

    public function testClientGenericServiceExceptionIsRethrownSameInstanceAndLogged(): void
    {
        $failure = new TrainServiceException('boom');

        $this->assertRethrown($failure);
        self::assertTrue($this->log->hasErrorThatContains('train_route.failed'));
        self::assertSame('boom', $this->errorContext()['message']);
    }

    public function testProviderOutageInsideRegularResponseBecomesProviderUnavailable(): void
    {
        $client = FixtureTrainClient::fromFixture('provider_unavailable_field');

        try {
            $this->service($client)->getRoute($this->dto());
            self::fail('Expected ProviderUnavailableException');
        } catch (ProviderUnavailableException $e) {
            self::assertTrue($this->log->hasErrorThatContains('train_route.upstream_failure'));
            self::assertFalse($this->log->hasInfoThatContains('train_route.success'));
        }
    }

    public function testEmptyResponseIsRejected(): void
    {
        try {
            $this->service(FixtureTrainClient::fromFixture('empty'))->getRoute($this->dto());
            self::fail('Expected TrainServiceException');
        } catch (TrainServiceException $e) {
            self::assertNotInstanceOf(ProviderUnavailableException::class, $e);
            self::assertSame(ErrorMessages::SOAP_EMPTY_RESPONSE, $e->getMessage());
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
        $this->expectException(\LogicException::class);

        $this->service(FixtureTrainClient::failing(new \LogicException('bug')))->getRoute($this->dto());
    }

    private function assertRethrown(TrainServiceException $failure): void
    {
        try {
            $this->service(FixtureTrainClient::failing($failure))->getRoute($this->dto());
            self::fail('Expected the client failure to propagate');
        } catch (TrainServiceException $e) {
            self::assertSame($failure, $e);
        }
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
