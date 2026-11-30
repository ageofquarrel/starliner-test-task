<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Soap;

use App\Exceptions\ProviderUnavailableException;
use App\Exceptions\TrainServiceException;
use App\Services\Soap\NextaSoapClient;
use App\Support\ErrorMessages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SoapFault;
use Tests\Support\FakeSoapClient;

/**
 * Тесты SOAP-клиента Nexta с подменённым SoapClient.
 */
final class NextaSoapClientTest extends TestCase
{
    /**
     * Конфиг SOAP-клиента для тестов.
     *
     * @var array
     */
    private const array CONFIG = [
        'wsdl' => 'unused',
        'login' => 'test',
        'password' => 'secret',
        'terminal' => 'htk_test',
        'represent_id' => '22400',
        'language' => '',
        'currency' => '',
        'timeout' => 1,
    ];

    // ---- позитивные -------------------------------------------------------------------------

    /**
     * В trainRoute уходят авторизация, номер поезда и TravelInfo, ответ возвращается как есть.
     */
    public function testSendsAuthTrainAndTravelInfoToTrainRouteAndReturnsResponse(): void
    {
        $response = (object) ['train_description' => (object) ['number' => '016А']];
        $fake = new FakeSoapClient($response);

        $result = (new NextaSoapClient(self::CONFIG, $fake))->fetchRoute('016А', '2000000', '2004000', 15, 6);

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

    /**
     * Если язык и валюта не настроены, отправляются пустые строки.
     */
    public function testEmptyLanguageAndCurrencyDefaultWhenNotConfigured(): void
    {
        $fake = new FakeSoapClient((object) []);
        $config = array_diff_key(self::CONFIG, ['language' => 1, 'currency' => 1]);

        (new NextaSoapClient($config, $fake))->fetchRoute('016А', '2000000', '2004000', 1, 1);

        self::assertSame('', $fake->calls[0][1][0]['language']);
        self::assertSame('', $fake->calls[0][1][0]['currency']);
    }

    /**
     * До первого запроса XML последнего запроса и ответа — null.
     */
    public function testTraceAccessorsReturnNullBeforeAnyRequest(): void
    {
        $client = new NextaSoapClient(self::CONFIG);

        self::assertNull($client->lastRequestXml());
        self::assertNull($client->lastResponseXml());
    }

    // ---- негативные: каждое исключение, которое бросает клиент ---------------------------------------

    /**
     * SoapFault с маркером недоступности превращается в ProviderUnavailableException.
     */
    public function testSoapFaultWithProviderMarkerBecomesProviderUnavailable(): void
    {
        $client = new NextaSoapClient(self::CONFIG, new FakeSoapClient(new SoapFault('Server', 'Поставщик не вернул ответ')));

        $this->expectException(ProviderUnavailableException::class);
        $this->expectExceptionMessage(ErrorMessages::PROVIDER_UNAVAILABLE);

        $client->fetchRoute('016А', '2000000', '2004000', 1, 1);
    }

    /**
     * Прочий технический SoapFault превращается в TrainServiceException с общим сообщением и исходной ошибкой в цепочке.
     */
    public function testOtherSoapFaultBecomesTrainServiceExceptionKeepingPrevious(): void
    {
        $fault = new SoapFault('Server', 'Invalid credentials');
        $client = new NextaSoapClient(self::CONFIG, new FakeSoapClient($fault));

        try {
            $client->fetchRoute('016А', '2000000', '2004000', 1, 1);
            self::fail('Expected TrainServiceException');
        } catch (TrainServiceException $e) {
            self::assertNotInstanceOf(ProviderUnavailableException::class, $e);
            self::assertSame(ErrorMessages::SOAP_FAULT_PREFIX . 'Invalid credentials', $e->getMessage());
            self::assertSame($fault, $e->getPrevious());
            self::assertSame(
                ['success' => false, 'message' => ErrorMessages::ROUTE_UNAVAILABLE],
                $e->toPayload(),
                'the provider error text must stay in the log and not reach the user',
            );
        }
    }

    /**
     * Строковый ответ с маркером недоступности превращается в ProviderUnavailableException.
     */
    public function testStringResponseWithProviderMarkerBecomesProviderUnavailable(): void
    {
        $client = new NextaSoapClient(self::CONFIG, new FakeSoapClient('Поставщик не вернул ответ'));

        $this->expectException(ProviderUnavailableException::class);

        $client->fetchRoute('016А', '2000000', '2004000', 1, 1);
    }

    /**
     * Ответ, который не является объектом, отклоняется как неожиданный.
     */
    #[DataProvider('unexpectedResponses')]
    public function testNonObjectResponseIsRejectedAsUnexpected(mixed $response): void
    {
        $client = new NextaSoapClient(self::CONFIG, new FakeSoapClient($response));

        $this->expectException(TrainServiceException::class);
        $this->expectExceptionMessage(ErrorMessages::SOAP_UNEXPECTED_RESPONSE);

        $client->fetchRoute('016А', '2000000', '2004000', 1, 1);
    }

    /**
     * Ответы SOAP неожиданного формата.
     */
    public static function unexpectedResponses(): array
    {
        return [
            'null' => [null],
            'plain string' => ['OK'],
            'array' => [[]],
            'int' => [42],
        ];
    }

    /**
     * Недоступный WSDL превращается в TrainServiceException с понятным сообщением и исходной ошибкой в цепочке.
     */
    public function testUnreachableWsdlBecomesTrainServiceExceptionKeepingPrevious(): void
    {
        $client = new NextaSoapClient(['wsdl' => 'http://127.0.0.1:1/none?wsdl', 'timeout' => 1] + self::CONFIG);

        try {
            @$client->fetchRoute('016А', '2000000', '2004000', 1, 1);
            self::fail('Expected TrainServiceException');
        } catch (TrainServiceException $e) {
            self::assertStringStartsWith(ErrorMessages::SOAP_CONNECT_FAILED_PREFIX, $e->getMessage());
            self::assertInstanceOf(SoapFault::class, $e->getPrevious());
            self::assertSame(ErrorMessages::SOAP_CONNECT_FAILED_CLIENT, $e->toPayload()['message']);
            self::assertStringNotContainsString('127.0.0.1', $e->toPayload()['message'], 'host must not leak');
        }
    }
}
