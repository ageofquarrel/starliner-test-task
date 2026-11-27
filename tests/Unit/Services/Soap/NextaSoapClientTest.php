<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Soap;

use App\Services\Soap\NextaSoapClient;
use App\Services\Soap\ProviderUnavailableException;
use App\Services\Soap\TrainServiceException;
use App\Support\ErrorMessages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SoapFault;
use Tests\Support\FakeSoapClient;

final class NextaSoapClientTest extends TestCase
{
    private const CONFIG = [
        'wsdl' => 'unused',
        'login' => 'test',
        'password' => 'secret',
        'terminal' => 'htk_test',
        'represent_id' => '22400',
        'language' => '',
        'currency' => '',
        'timeout' => 1,
    ];

    // ---- positive -------------------------------------------------------------------------

    public function testSendsAuthTrainAndTravelInfoToTrainRouteAndReturnsResponse(): void
    {
        $response = (object) ['train_description' => (object) ['number' => '016А']];
        $fake = new FakeSoapClient($response);

        $result = (new NextaSoapClient(self::CONFIG, $fake))->trainRoute('016А', '2000000', '2004000', 15, 6);

        self::assertSame($response, $result);
        self::assertCount(1, $fake->calls);
        [$method, [$auth, $train, $travelInfo]] = $fake->calls[0];
        self::assertSame('trainRoute', $method);
        self::assertSame(
            [
                'login' => 'test',
                'psw' => 'secret',
                'terminal' => 'htk_test',
                'represent_id' => '22400',
                'access_token' => '',
                'language' => '',
                'currency' => '',
            ],
            $auth,
        );
        self::assertSame('016А', $train);
        self::assertSame(['from' => '2000000', 'to' => '2004000', 'day' => 15, 'month' => 6], $travelInfo);
    }

    public function testEmptyLanguageAndCurrencyDefaultWhenNotConfigured(): void
    {
        $fake = new FakeSoapClient((object) []);
        $config = array_diff_key(self::CONFIG, ['language' => 1, 'currency' => 1]);

        (new NextaSoapClient($config, $fake))->trainRoute('016А', '2000000', '2004000', 1, 1);

        self::assertSame('', $fake->calls[0][1][0]['language']);
        self::assertSame('', $fake->calls[0][1][0]['currency']);
    }

    public function testTraceAccessorsReturnNullBeforeAnyRequest(): void
    {
        $client = new NextaSoapClient(self::CONFIG);

        self::assertNull($client->lastRequestXml());
        self::assertNull($client->lastResponseXml());
    }

    // ---- negative: every exception the client throws ---------------------------------------

    public function testSoapFaultWithProviderMarkerBecomesProviderUnavailable(): void
    {
        $client = new NextaSoapClient(self::CONFIG, new FakeSoapClient(new SoapFault('Server', 'Поставщик не вернул ответ')));

        $this->expectException(ProviderUnavailableException::class);
        $this->expectExceptionMessage(ErrorMessages::PROVIDER_UNAVAILABLE);

        $client->trainRoute('016А', '2000000', '2004000', 1, 1);
    }

    public function testOtherSoapFaultBecomesTrainServiceExceptionKeepingPrevious(): void
    {
        $fault = new SoapFault('Server', 'Invalid credentials');
        $client = new NextaSoapClient(self::CONFIG, new FakeSoapClient($fault));

        try {
            $client->trainRoute('016А', '2000000', '2004000', 1, 1);
            self::fail('Expected TrainServiceException');
        } catch (TrainServiceException $e) {
            self::assertNotInstanceOf(ProviderUnavailableException::class, $e);
            self::assertSame(ErrorMessages::SOAP_FAULT_PREFIX . 'Invalid credentials', $e->getMessage());
            self::assertSame($fault, $e->getPrevious());
            self::assertSame(
                ['success' => false, 'message' => ErrorMessages::SOAP_FAULT_PREFIX . 'Invalid credentials'],
                $e->toPayload(),
                'the service error text must reach the user',
            );
        }
    }

    public function testStringResponseWithProviderMarkerBecomesProviderUnavailable(): void
    {
        $client = new NextaSoapClient(self::CONFIG, new FakeSoapClient('Поставщик не вернул ответ'));

        $this->expectException(ProviderUnavailableException::class);

        $client->trainRoute('016А', '2000000', '2004000', 1, 1);
    }

    #[DataProvider('unexpectedResponses')]
    public function testNonObjectResponseIsRejectedAsUnexpected(mixed $response): void
    {
        $client = new NextaSoapClient(self::CONFIG, new FakeSoapClient($response));

        try {
            $client->trainRoute('016А', '2000000', '2004000', 1, 1);
            self::fail('Expected TrainServiceException');
        } catch (TrainServiceException $e) {
            self::assertNotInstanceOf(ProviderUnavailableException::class, $e);
            self::assertSame(ErrorMessages::SOAP_UNEXPECTED_RESPONSE, $e->getMessage());
            self::assertSame(ErrorMessages::ROUTE_UNAVAILABLE, $e->toPayload()['message']);
        }
    }

    /** @return array<string, array{0: mixed}> */
    public static function unexpectedResponses(): array
    {
        return [
            'null' => [null],
            'plain string' => ['OK'],
            'array' => [[]],
            'int' => [42],
        ];
    }

    public function testUnreachableWsdlBecomesTrainServiceExceptionKeepingPrevious(): void
    {
        $client = new NextaSoapClient(['wsdl' => 'http://127.0.0.1:1/none?wsdl', 'timeout' => 1] + self::CONFIG);

        try {
            @$client->trainRoute('016А', '2000000', '2004000', 1, 1);
            self::fail('Expected TrainServiceException');
        } catch (TrainServiceException $e) {
            self::assertStringStartsWith(ErrorMessages::SOAP_CONNECT_FAILED_PREFIX, $e->getMessage());
            self::assertInstanceOf(SoapFault::class, $e->getPrevious());
            self::assertSame(ErrorMessages::SOAP_CONNECT_FAILED_CLIENT, $e->toPayload()['message']);
            self::assertStringNotContainsString('127.0.0.1', $e->toPayload()['message'], 'host must not leak');
        }
    }
}
