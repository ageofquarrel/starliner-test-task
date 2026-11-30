<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Exceptions\ProviderUnavailableException;
use App\Exceptions\TrainServiceException;
use App\Support\ErrorMessages;
use SoapClient;
use SoapFault;

/**
 * SOAP-клиент сервиса расписаний Nexta (метод trainRoute).
 */
final class NextaSoapClient implements TrainClientInterface
{
    /**
     * Таймаут запроса к сервису по умолчанию, секунды.
     *
     * @var int
     */
    public const int DEFAULT_TIMEOUT = 20;

    /**
     * Инициализация.
     */
    public function __construct(private readonly array $config, private ?SoapClient $client = null)
    {
    }

    /**
     * Получение маршрута.
     *
     * Вызывает trainRoute и возвращает сырой ответ. SoapFault переводится в понятную
     * пользователю ошибку через ProviderErrorTranslator.
     *
     * @throws TrainServiceException
     */
    public function fetchRoute(string $train, string $from, string $to, int $day, int $month): object
    {
        $client = $this->client();

        $auth = [
            'login' => $this->config['login'],
            'psw' => $this->config['password'],
            'terminal' => $this->config['terminal'],
            'represent_id' => $this->config['represent_id'],
            'access_token' => '',
            'language' => $this->config['language'] ?? '',
            'currency' => $this->config['currency'] ?? '',
        ];
        $travelInfo = ['from' => $from, 'to' => $to, 'day' => $day, 'month' => $month];

        try {
            $response = $client->trainRoute($auth, $train, $travelInfo);
        } catch (SoapFault $e) {
            if (ProviderUnavailableException::matches($e->getMessage())) {
                throw ProviderUnavailableException::unavailable();
            }

            // Сырой текст уходит только в лог; клиент получает понятное сообщение (см. ProviderErrorTranslator).
            throw ProviderErrorTranslator::translate($e);
        }

        if (is_string($response) && ProviderUnavailableException::matches($response)) {
            throw ProviderUnavailableException::unavailable();
        }

        if (!is_object($response)) {
            throw new TrainServiceException(ErrorMessages::SOAP_UNEXPECTED_RESPONSE);
        }

        return $response;
    }

    /**
     * Возвращает XML последнего SOAP-запроса (для отладки).
     */
    public function lastRequestXml(): ?string
    {
        return $this->client?->__getLastRequest();
    }

    /**
     * Возвращает XML последнего SOAP-ответа (для отладки).
     */
    public function lastResponseXml(): ?string
    {
        return $this->client?->__getLastResponse();
    }

    /**
     * Создаёт SoapClient при первом обращении (загрузка WSDL) и переиспользует его.
     *
     * @throws TrainServiceException
     */
    private function client(): SoapClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $timeout = (int) ($this->config['timeout'] ?? self::DEFAULT_TIMEOUT);
        ini_set('default_socket_timeout', (string) $timeout);

        try {
            return $this->client = new SoapClient($this->config['wsdl'], [
                'exceptions' => true,
                'cache_wsdl' => WSDL_CACHE_DISK,
                'connection_timeout' => $timeout,
                'features' => SOAP_SINGLE_ELEMENT_ARRAYS,
                'trace' => true,
            ]);
        } catch (SoapFault $e) {
            throw new TrainServiceException(
                ErrorMessages::SOAP_CONNECT_FAILED_PREFIX . $e->getMessage(),
                ErrorMessages::SOAP_CONNECT_FAILED_CLIENT,
                $e,
            );
        }
    }
}
