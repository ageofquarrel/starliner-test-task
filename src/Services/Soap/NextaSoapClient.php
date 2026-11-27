<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Support\ErrorMessages;
use SoapClient;
use SoapFault;

final class NextaSoapClient implements TrainClientInterface
{
    private ?SoapClient $client = null;

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config)
    {
    }

    public function trainRoute(string $train, string $from, string $to, int $day, int $month): object
    {
        $client = $this->client();

        // The WSDL is rpc-style: parts (auth, train, travel_info) are passed positionally.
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

            throw new TrainServiceException(ErrorMessages::SOAP_FAULT_PREFIX . $e->getMessage(), previous: $e);
        }

        if (is_string($response) && ProviderUnavailableException::matches($response)) {
            throw ProviderUnavailableException::unavailable();
        }

        if (!is_object($response)) {
            throw new TrainServiceException(ErrorMessages::SOAP_UNEXPECTED_RESPONSE);
        }

        return $response;
    }

    public function lastRequestXml(): ?string
    {
        return $this->client?->__getLastRequest();
    }

    public function lastResponseXml(): ?string
    {
        return $this->client?->__getLastResponse();
    }

    private function client(): SoapClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $timeout = (int) ($this->config['timeout'] ?? 20);
        // connection_timeout covers only the connect phase; this bounds the read phase too.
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
            throw new TrainServiceException(ErrorMessages::SOAP_CONNECT_FAILED_PREFIX . $e->getMessage(), previous: $e);
        }
    }
}
