<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Controllers\TrainController;
use App\Core\View;
use App\Enums\ResponseCodesEnum;
use App\Exceptions\HttpException;
use App\Exceptions\ProviderUnavailableException;
use App\Exceptions\TrainServiceException;
use App\Http\Request;
use App\Http\Response;
use App\Services\Soap\NextaSoapClient;
use App\Services\Soap\TrainClientInterface;
use App\Services\TrainRouteService;
use App\Support\ErrorMessages;
use JsonException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use SoapFault;
use Tests\Support\FakeSoapClient;
use Tests\Support\FixtureTrainClient;

/**
 * Сквозные тесты API маршрута: контроллер, валидатор и сервис с подменённым SOAP-клиентом.
 */
final class TrainControllerTest extends TestCase
{
    /**
     * Корректные параметры запроса маршрута (номер поезда в нижнем регистре — для проверки нормализации).
     *
     * @var array
     */
    private const array VALID = [
        'train' => '016а',
        'from' => '2000000',
        'to' => '2004000',
        'day' => 15,
        'month' => 6,
    ];

    /**
     * Успешный ответ провайдера превращается в маршрут, а нормализованные данные доходят до SOAP-клиента.
     */
    public function testSuccessReturnsMappedRouteFromFixture(): void
    {
        $client = FixtureTrainClient::fromFixture('success_multi');

        [$status, $body] = $this->call($client, self::VALID);

        self::assertSame(ResponseCodesEnum::Ok, $status);
        self::assertTrue($body['success']);
        self::assertSame('016А', $body['data']['train_description']['number']);
        self::assertCount(1, $body['data']['routes']);
        self::assertSame(['МОСКВА', 'ТВЕРЬ'], array_column($body['data']['routes'][0]['stops'], 'stop'));
        self::assertSame('02:33', $body['data']['routes'][0]['stops'][1]['departure_time']);
        self::assertSame(
            [['train' => '016А', 'from' => '2000000', 'to' => '2004000', 'day' => 15, 'month' => 6]],
            $client->calls,
            'normalized input must reach the SOAP client',
        );
    }

    /**
     * Одиночные route_list и stop_list, которые SoapClient схлопывает в объект, остаются списками.
     */
    public function testSingleElementsCollapsedBySoapClientAreStillLists(): void
    {
        [$status, $body] = $this->call(FixtureTrainClient::fromFixture('success_single'), self::VALID);

        self::assertSame(ResponseCodesEnum::Ok, $status);
        self::assertCount(1, $body['data']['routes']);
        self::assertCount(1, $body['data']['routes'][0]['stops']);
        self::assertSame('23:55', $body['data']['routes'][0]['stops'][0]['departure_time']);
    }

    /**
     * Невалидные данные дают 422 с ошибками по полям, SOAP не вызывается.
     */
    public function testInvalidInputGives422AndNeverCallsSoap(): void
    {
        $client = FixtureTrainClient::fromFixture('success_multi');

        [$status, $body] = $this->call($client, ['train' => '', 'from' => 'abc', 'to' => '2004000', 'day' => 40, 'month' => 6]);

        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $status);
        self::assertFalse($body['success']);
        self::assertEqualsCanonicalizing(['train', 'from', 'day'], array_keys($body['errors']));
        self::assertSame([], $client->calls);
    }

    /**
     * Недоступность провайдера внутри обычного ответа даёт 503.
     */
    public function testProviderOutageReportedInsideNormalResponseGives503(): void
    {
        [$status, $body] = $this->call(FixtureTrainClient::fromFixture('provider_unavailable_field'), self::VALID);

        self::assertSame(ResponseCodesEnum::ServiceUnavailable, $status);
        self::assertFalse($body['success']);
        self::assertStringContainsString('временно недоступен', $body['message']);
    }

    /**
     * Недоступность провайдера, о которой сообщил клиент исключением, даёт 503.
     */
    public function testProviderOutageRaisedByClientGives503(): void
    {
        [$status] = $this->call(FixtureTrainClient::failing(ProviderUnavailableException::unavailable()), self::VALID);

        self::assertSame(ResponseCodesEnum::ServiceUnavailable, $status);
    }

    /**
     * Пустой ответ провайдера даёт 502.
     */
    public function testEmptyUpstreamResponseGives502(): void
    {
        [$status, $body] = $this->call(FixtureTrainClient::fromFixture('empty'), self::VALID);

        self::assertSame(ResponseCodesEnum::BadGateway, $status);
        self::assertFalse($body['success']);
    }

    /**
     * Сбой SOAP даёт 502 без технических подробностей в ответе.
     */
    public function testSoapFailureGives502WithoutLeakingInternals(): void
    {
        $secret = 'SOAP-ERROR: host test.nexta.systems at /var/www/html';
        [$status, $body] = $this->call(FixtureTrainClient::failing(new TrainServiceException($secret)), self::VALID);

        self::assertSame(ResponseCodesEnum::BadGateway, $status);
        self::assertStringNotContainsString('SOAP-ERROR', $body['message']);
        self::assertStringNotContainsString('/var/www', $body['message']);
    }

    /**
     * Непредвиденное исключение не перехватывается контроллером, а уходит глобальному обработчику.
     */
    public function testUnexpectedExceptionIsLeftForTheGlobalHandler(): void
    {
        $this->expectException(LogicException::class);

        $this->call(FixtureTrainClient::failing(new LogicException('boom')), self::VALID);
    }

    /**
     * Невалидный UTF-8 в ответе провайдера не ломает JSON-ответ.
     */
    public function testInvalidUtf8FromUpstreamStillProducesValidJson(): void
    {
        $client = FixtureTrainClient::returning((object) [
            'train_description' => (object) ['number' => "016\xB1"],
            'route_list' => (object) ['name' => "R\xFF", 'from' => 'A', 'to' => 'B'],
        ]);

        [$status, $body] = $this->call($client, self::VALID);

        self::assertSame(ResponseCodesEnum::Ok, $status);
        self::assertTrue($body['success']);
    }

    /**
     * Одинаковые станции дают 422 с ошибкой на поле станции прибытия.
     */
    public function testEqualStationsGive422OnArrivalField(): void
    {
        [$status, $body] = $this->call(
            FixtureTrainClient::fromFixture('success_multi'),
            ['to' => '2000000'] + self::VALID,
        );

        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $status);
        self::assertSame(['to'], array_keys($body['errors']));
    }

    /**
     * Несуществующая дата даёт 422 с ошибкой на поле дня.
     */
    public function testNonexistentDateGives422(): void
    {
        [$status, $body] = $this->call(
            FixtureTrainClient::fromFixture('success_multi'),
            ['day' => 31, 'month' => 4] + self::VALID,
        );

        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $status);
        self::assertSame(['day'], array_keys($body['errors']));
    }

    /**
     * Клиент получает понятное сообщение о недоступности провайдера.
     */
    public function testProviderOutageMessageIsPassedToTheClient(): void
    {
        [, $body] = $this->call(FixtureTrainClient::failing(ProviderUnavailableException::unavailable()), self::VALID);

        self::assertFalse($body['success']);
        self::assertSame(ErrorMessages::PROVIDER_UNAVAILABLE, $body['message']);
    }

    /**
     * Текст технического SoapFault не попадает в ответ клиенту.
     */
    public function testSoapFaultTextDoesNotReachTheClient(): void
    {
        $fault = new SoapFault('Server', 'internal host db01 exploded');
        $client = new NextaSoapClient(
            ['login' => 'l', 'password' => 'p', 'terminal' => 't', 'represent_id' => '1', 'wsdl' => 'x'],
            new FakeSoapClient($fault),
        );

        [$status, $body] = $this->call($client, self::VALID);

        self::assertSame(ResponseCodesEnum::BadGateway, $status);
        self::assertSame(ErrorMessages::ROUTE_UNAVAILABLE, $body['message']);
        self::assertStringNotContainsString('db01', json_encode($body, JSON_THROW_ON_ERROR));
    }

    /**
     * Создаёт SOAP-клиент, вызов которого падает с SoapFault с указанными текстом и кодом.
     */
    private function soapClientFailingWith(string $message, string $code = '6240'): NextaSoapClient
    {
        return new NextaSoapClient(
            ['login' => 'l', 'password' => 'p', 'terminal' => 't', 'represent_id' => '1', 'wsdl' => 'x'],
            new FakeSoapClient(new SoapFault($code, $message)),
        );
    }

    /**
     * Неизвестная провайдеру станция прибытия даёт 422 с ошибкой на поле прибытия.
     */
    public function testUnknownDestinationFromProviderHighlightsTheArrivalField(): void
    {
        [$status, $body] = $this->call(
            $this->soapClientFailingWith("Значение параметра 'request.Destination' не найдено в справочнике [request.Destination] (6240)"),
            self::VALID,
        );

        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $status);
        self::assertSame(['to' => ErrorMessages::PROVIDER_TO_NOT_FOUND], $body['errors']);
        self::assertSame(ErrorMessages::PROVIDER_REJECTED_INPUT, $body['message']);
    }

    /**
     * Неизвестная провайдеру станция отправления даёт 422 с ошибкой на поле отправления.
     */
    public function testUnknownOriginFromProviderHighlightsTheDepartureField(): void
    {
        [$status, $body] = $this->call(
            $this->soapClientFailingWith("Значение параметра 'request.Origin' не найдено в справочнике [request.Origin] (6240)"),
            self::VALID,
        );

        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $status);
        self::assertSame(['from'], array_keys($body['errors']));
    }

    /**
     * Номер поезда, который не принимает провайдер, даёт 422 с ошибкой на поле номера.
     */
    public function testInvalidTrainNumberFromProviderHighlightsTheTrainField(): void
    {
        [$status, $body] = $this->call(
            $this->soapClientFailingWith("Некорректное значение параметра(ов) 'request.TrainNumber' [request.TrainNumber] (6240)"),
            ['train' => '9999'] + self::VALID,
        );

        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $status);
        self::assertSame(['train'], array_keys($body['errors']));
    }

    /**
     * Несуществующий поезд даёт 404 с понятным сообщением.
     */
    public function testNonexistentTrainGives404WithClearMessage(): void
    {
        [$status, $body] = $this->call(
            $this->soapClientFailingWith('Операция завершилась неуспешно на стороне поставщика услуг.  (6240)'),
            ['train' => '777Я'] + self::VALID,
        );

        self::assertSame(ResponseCodesEnum::NotFound, $status);
        self::assertSame(ErrorMessages::TRAIN_NOT_FOUND, $body['message']);
    }

    /**
     * Запрос без Content-Type: application/json отклоняется с 415, SOAP не вызывается.
     */
    public function testNonJsonContentTypeIsRejectedWith415AndNeverCallsSoap(): void
    {
        $client = FixtureTrainClient::fromFixture('success_multi');

        foreach ([null, 'text/plain', 'application/x-www-form-urlencoded', 'application/jsonp'] as $type) {
            try {
                $this->callRaw($client, json_encode(self::VALID, JSON_THROW_ON_ERROR), $type);
                self::fail("Expected 415 for Content-Type " . var_export($type, true));
            } catch (HttpException $e) {
                self::assertSame(ResponseCodesEnum::UnsupportedMediaType, $e->status());
            }
        }

        self::assertSame([], $client->calls);
    }

    /**
     * Тела запроса, которые не являются JSON-объектом.
     */
    public static function brokenBodies(): array
    {
        return [
            'empty' => [''],
            'whitespace' => ["  \n"],
            'broken json' => ['{"train": '],
            'plain text' => ['train=016A'],
            'json string' => ['"016A"'],
            'json number' => ['123'],
            'json list' => ['[1,2,3]'],
            'empty list' => ['[]'],
            'null' => ['null'],
        ];
    }

    /**
     * Тело, которое не является JSON-объектом, даёт 400, SOAP не вызывается.
     */
    #[DataProvider('brokenBodies')]
    public function testInvalidJsonBodyGives400AndNeverCallsSoap(string $body): void
    {
        $client = FixtureTrainClient::fromFixture('success_multi');

        try {
            $this->callRaw($client, $body);
            self::fail('Expected 400');
        } catch (HttpException $e) {
            self::assertSame(ResponseCodesEnum::BadRequest, $e->status());
            self::assertSame(ErrorMessages::INVALID_JSON, $e->getMessage());
        }

        self::assertSame([], $client->calls);
    }

    /**
     * Пустой JSON-объект — корректный JSON, поэтому даёт 422 по всем полям, а не 400.
     */
    public function testEmptyJsonObjectIsValidJsonSoItGets422NotBadRequest(): void
    {
        $client = FixtureTrainClient::fromFixture('success_multi');

        $response = $this->callRaw($client, '{}');

        $body = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $response->status());
        self::assertSame(['train', 'from', 'to', 'day', 'month'], array_keys($body['errors']));
        self::assertSame([], $client->calls);
    }

    /**
     * Номер поезда с латинской буквой-двойником уходит в SOAP кириллицей.
     */
    public function testLatinLookalikeTrainNumberReachesSoapInCyrillic(): void
    {
        $client = FixtureTrainClient::fromFixture('success_multi');

        $this->call($client, ['train' => '016a'] + self::VALID);

        self::assertSame('016А', $client->calls[0]['train']);
        self::assertSame("016\u{0410}", $client->calls[0]['train']);
    }

    /**
     * Content-Type application/json с параметром charset и в другом регистре принимается.
     */
    public function testJsonContentTypeWithCharsetIsAccepted(): void
    {
        $response = $this->callRaw(
            FixtureTrainClient::fromFixture('success_multi'),
            json_encode(self::VALID, JSON_THROW_ON_ERROR),
            'Application/JSON; charset=utf-8',
        );

        self::assertSame(ResponseCodesEnum::Ok, $response->status());
    }

    /**
     * Кириллица в JSON-ответе не экранируется.
     */
    public function testResponseIsJsonWithUtf8Content(): void
    {
        $response = $this->callRaw(
            FixtureTrainClient::fromFixture('success_multi'),
            json_encode(self::VALID, JSON_THROW_ON_ERROR),
        );

        self::assertStringContainsString('МОСКВА', $response->body(), 'cyrillic must not be \\u-escaped');
    }

    /**
     * Вызывает API с JSON-телом и возвращает статус и декодированный ответ.
     *
     * @throws JsonException
     */
    private function call(TrainClientInterface $client, array $payload): array
    {
        $response = $this->callRaw($client, json_encode($payload, JSON_THROW_ON_ERROR));

        return [$response->status(), json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR)];
    }

    /**
     * Вызывает API с сырым телом и указанным Content-Type и возвращает ответ.
     *
     * @throws JsonException
     */
    private function callRaw(TrainClientInterface $client, string $rawBody, ?string $contentType = 'application/json'): Response
    {
        $controller = new TrainController(
            new View(sys_get_temp_dir()),
            new Request('POST', '/api/train-route', [], $rawBody, $contentType === null ? [] : ['Content-Type' => $contentType]),
            new TrainRouteService($client, new NullLogger()),
        );

        return $controller->route();
    }
}
