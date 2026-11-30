<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Soap;

use App\Enums\ResponseCodesEnum;
use App\Exceptions\ProviderRejectedInputException;
use App\Exceptions\TrainNotFoundException;
use App\Exceptions\TrainServiceException;
use App\Services\Soap\ProviderErrorTranslator;
use App\Support\ErrorMessages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SoapFault;

/**
 * Тесты перевода ошибок провайдера в понятные пользователю.
 *
 * Тексты ошибок — дословные ответы test.nexta.systems (faultcode 6240), снятые вручную.
 */
final class ProviderErrorTranslatorTest extends TestCase
{
    /**
     * Ответ провайдера: станция отправления не найдена в справочнике.
     *
     * @var string
     */
    private const string ORIGIN_NOT_FOUND = "Значение параметра 'request.Origin' не найдено в справочнике [request.Origin] (6240)";

    /**
     * Ответ провайдера: станция прибытия не найдена в справочнике.
     *
     * @var string
     */
    private const string DESTINATION_NOT_FOUND = "Значение параметра 'request.Destination' не найдено в справочнике [request.Destination] (6240)";

    /**
     * Ответ провайдера: некорректный код станции отправления.
     *
     * @var string
     */
    private const string ORIGIN_INVALID = "Некорректное значение параметра(ов) 'request.Origin' [request.Origin] (6240)";

    /**
     * Ответ провайдера: некорректный номер поезда.
     *
     * @var string
     */
    private const string TRAIN_INVALID = "Некорректное значение параметра(ов) 'request.TrainNumber' [request.TrainNumber] (6240)";

    /**
     * Ответ провайдера на несуществующий поезд.
     *
     * @var string
     */
    private const string OPERATION_FAILED = 'Операция завершилась неуспешно на стороне поставщика услуг.  (6240)';

    /**
     * Лимит длины текста провайдера для клиента (как в ProviderErrorTranslator).
     *
     * @var int
     */
    private const int MAX_CLIENT_MESSAGE_LENGTH = 300;

    /**
     * Суффикс обрезанного текста (как в ProviderErrorTranslator).
     *
     * @var string
     */
    private const string TRUNCATION_SUFFIX = '…';

    /**
     * Создаёт SoapFault с указанными текстом и кодом.
     */
    private static function fault(string $message, string $code = '6240'): SoapFault
    {
        return new SoapFault($code, $message);
    }

    /**
     * Ошибки провайдера по параметрам и ожидаемые ошибки по полям формы.
     */
    public static function fieldFaults(): array
    {
        return [
            'origin not found' => [self::ORIGIN_NOT_FOUND, ['from' => ErrorMessages::PROVIDER_FROM_NOT_FOUND]],
            'destination not found' => [self::DESTINATION_NOT_FOUND, ['to' => ErrorMessages::PROVIDER_TO_NOT_FOUND]],
            'origin invalid' => [self::ORIGIN_INVALID, ['from' => ErrorMessages::PROVIDER_FROM_INVALID]],
            'destination invalid' => [
                "Некорректное значение параметра(ов) 'request.Destination' [request.Destination] (6240)",
                ['to' => ErrorMessages::PROVIDER_TO_INVALID],
            ],
            'train invalid' => [self::TRAIN_INVALID, ['train' => ErrorMessages::PROVIDER_TRAIN_INVALID]],
            'train not found in directory' => [
                "Значение параметра 'request.TrainNumber' не найдено в справочнике [request.TrainNumber] (6240)",
                ['train' => ErrorMessages::PROVIDER_TRAIN_NOT_FOUND],
            ],
            'several params at once' => [
                "Некорректное значение параметра(ов) 'request.Origin', 'request.Destination' [request.Origin] (6240)",
                ['from' => ErrorMessages::PROVIDER_FROM_INVALID, 'to' => ErrorMessages::PROVIDER_TO_INVALID],
            ],
        ];
    }

    /**
     * Известная ошибка по параметру даёт 422 с ошибкой на нужном поле, исходный текст остаётся для лога.
     */
    #[DataProvider('fieldFaults')]
    public function testKnownParameterFaultBecomes422WithFieldErrors(string $message, array $errors): void
    {
        $fault = self::fault($message);

        $e = ProviderErrorTranslator::translate($fault);

        self::assertInstanceOf(ProviderRejectedInputException::class, $e);
        self::assertSame(ResponseCodesEnum::UnprocessableEntity, $e->httpStatus());
        self::assertSame(
            ['success' => false, 'message' => ErrorMessages::PROVIDER_REJECTED_INPUT, 'errors' => $errors],
            $e->toPayload(),
        );
        self::assertSame(ErrorMessages::SOAP_FAULT_PREFIX . $message, $e->getMessage(), 'raw text is kept for the log');
        self::assertSame($fault, $e->getPrevious());
    }

    /**
     * Технические детали провайдера не попадают в ответ клиенту.
     */
    #[DataProvider('fieldFaults')]
    public function testRawProviderTextNeverReachesTheClient(string $message): void
    {
        $payload = json_encode(ProviderErrorTranslator::translate(self::fault($message))->toPayload(), JSON_UNESCAPED_UNICODE);

        self::assertStringNotContainsString('request.', $payload);
        self::assertStringNotContainsString('6240', $payload);
    }

    /**
     * «Операция завершилась неуспешно на стороне поставщика» означает, что поезд не найден (404).
     */
    public function testOperationFailedMeansTrainNotFound(): void
    {
        $e = ProviderErrorTranslator::translate(self::fault(self::OPERATION_FAILED));

        self::assertInstanceOf(TrainNotFoundException::class, $e);
        self::assertSame(ResponseCodesEnum::NotFound, $e->httpStatus());
        self::assertSame(['success' => false, 'message' => ErrorMessages::TRAIN_NOT_FOUND], $e->toPayload());
    }

    /**
     * Ошибка по неизвестному параметру не превращается в ошибку поля, клиент видит текст провайдера.
     */
    public function testUnknownParameterInFieldFaultIsNotAFieldError(): void
    {
        $e = ProviderErrorTranslator::translate(
            self::fault("Некорректное значение параметра(ов) 'request.Something' [request.Something] (6240)"),
        );

        self::assertNotInstanceOf(ProviderRejectedInputException::class, $e);
        self::assertSame(ResponseCodesEnum::BadGateway, $e->httpStatus());
        self::assertSame(
            ErrorMessages::PROVIDER_MESSAGE_PREFIX . "Некорректное значение параметра(ов) 'request.Something'",
            $e->toPayload()['message'],
        );
    }

    /**
     * Прочая бизнес-ошибка показывается текстом провайдера без технических хвостов.
     */
    public function testOtherBusinessFaultShowsCleanedProviderText(): void
    {
        $e = ProviderErrorTranslator::translate(self::fault('В запрашиваемую дату поездов нет.  [request.Date] (6240)'));

        self::assertSame(ResponseCodesEnum::BadGateway, $e->httpStatus());
        self::assertSame(
            ['success' => false, 'message' => ErrorMessages::PROVIDER_MESSAGE_PREFIX . 'В запрашиваемую дату поездов нет.'],
            $e->toPayload(),
        );
    }

    /**
     * Слишком длинный текст ошибки обрезается.
     */
    public function testVeryLongBusinessTextIsTruncated(): void
    {
        $e = ProviderErrorTranslator::translate(self::fault(str_repeat('а', 1000) . ' (6240)'));

        self::assertLessThanOrEqual(
            mb_strlen(ErrorMessages::PROVIDER_MESSAGE_PREFIX) + self::MAX_CLIENT_MESSAGE_LENGTH + mb_strlen(self::TRUNCATION_SUFFIX),
            mb_strlen($e->toPayload()['message']),
        );
    }

    /**
     * Если после очистки текст пустой, клиент получает общее сообщение.
     */
    public function testBusinessFaultWithOnlyTechnicalTailFallsBackToGenericMessage(): void
    {
        $e = ProviderErrorTranslator::translate(self::fault('[request.X] (6240)'));

        self::assertSame(ErrorMessages::ROUTE_UNAVAILABLE, $e->toPayload()['message']);
    }

    /**
     * Коды технических (не бизнес) ошибок SOAP.
     */
    public static function technicalFaultCodes(): array
    {
        return [
            'http' => ['HTTP'],
            'wsdl' => ['WSDL'],
            'server' => ['Server'],
            'client' => ['Client'],
            'soap-env server' => ['SOAP-ENV:Server'],
        ];
    }

    /**
     * Технические ошибки дают только общее сообщение, даже если текст похож на бизнес-ошибку.
     */
    #[DataProvider('technicalFaultCodes')]
    public function testTechnicalFaultsGetOnlyTheGenericMessage(string $code): void
    {
        // Даже если текст похож на бизнес-ошибку, нечисловой faultcode — это не ответ провайдера.
        $e = ProviderErrorTranslator::translate(self::fault(self::ORIGIN_NOT_FOUND . ' at host db01', $code));

        self::assertSame(TrainServiceException::class, $e::class);
        self::assertSame(ResponseCodesEnum::BadGateway, $e->httpStatus());
        self::assertSame(['success' => false, 'message' => ErrorMessages::ROUTE_UNAVAILABLE], $e->toPayload());
    }
}
