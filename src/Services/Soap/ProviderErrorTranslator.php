<?php

declare(strict_types=1);

namespace App\Services\Soap;

use App\Support\ErrorMessages;
use SoapFault;

/**
 * Превращает SoapFault провайдера в исключение с понятным пользователю сообщением.
 *
 * Бизнес-ошибки Nexta приходят с числовым faultcode (6240) и текстом вида
 * «Значение параметра 'request.Origin' не найдено в справочнике [request.Origin] (6240)».
 *  - известные ошибки по параметрам -> 422 с подсветкой поля формы;
 *  - «Операция завершилась неуспешно на стороне поставщика» -> 404 «поезд не найден»;
 *  - прочие бизнес-ошибки -> текст провайдера без технических хвостов;
 *  - технические сбои (HTTP, WSDL, Server/Client) -> общее сообщение, детали только в логе.
 */
final class ProviderErrorTranslator
{
    /** Параметр запроса провайдера => поле формы. */
    private const FIELDS = [
        'Origin' => 'from',
        'Destination' => 'to',
        'TrainNumber' => 'train',
    ];

    /** [поле][тип ошибки] => сообщение. */
    private const FIELD_MESSAGES = [
        'from' => ['not_found' => ErrorMessages::PROVIDER_FROM_NOT_FOUND, 'invalid' => ErrorMessages::PROVIDER_FROM_INVALID],
        'to' => ['not_found' => ErrorMessages::PROVIDER_TO_NOT_FOUND, 'invalid' => ErrorMessages::PROVIDER_TO_INVALID],
        'train' => ['not_found' => ErrorMessages::PROVIDER_TRAIN_NOT_FOUND, 'invalid' => ErrorMessages::PROVIDER_TRAIN_INVALID],
    ];

    private const NOT_FOUND_MARKER = 'не найдено в справочнике';
    private const INVALID_MARKER = 'Некорректное значение параметра';
    private const OPERATION_FAILED_MARKER = 'Операция завершилась неуспешно на стороне поставщика';

    private const MAX_CLIENT_MESSAGE_LENGTH = 300;

    /**
     * Переводит SoapFault в исключение приложения; исходный текст сохраняется в сообщении для лога.
     */
    public static function translate(SoapFault $fault): TrainServiceException
    {
        $text = $fault->getMessage();
        $logMessage = ErrorMessages::SOAP_FAULT_PREFIX . $text;

        if (!self::isBusinessFault($fault)) {
            return new TrainServiceException($logMessage, null, $fault);
        }

        $fieldErrors = self::fieldErrors($text);

        if ($fieldErrors !== []) {
            return new ProviderRejectedInputException($logMessage, $fieldErrors, $fault);
        }

        if (mb_stripos($text, self::OPERATION_FAILED_MARKER) !== false) {
            return new TrainNotFoundException($logMessage, null, $fault);
        }

        $clean = self::sanitize($text);

        return new TrainServiceException(
            $logMessage,
            $clean === '' ? null : ErrorMessages::PROVIDER_MESSAGE_PREFIX . $clean,
            $fault,
        );
    }

    /**
     * Проверяет, что ошибка пришла от провайдера: у бизнес-ошибок числовой faultcode,
     * у транспортных — HTTP, WSDL, Server, Client и т. п.
     */
    private static function isBusinessFault(SoapFault $fault): bool
    {
        $code = (string) ($fault->faultcode ?? '');

        return $code !== '' && ctype_digit($code);
    }

    /**
     * Извлекает ошибки по полям формы из текста ошибки провайдера; неизвестные параметры пропускаются.
     */
    private static function fieldErrors(string $text): array
    {
        $type = match (true) {
            mb_stripos($text, self::NOT_FOUND_MARKER) !== false => 'not_found',
            mb_stripos($text, self::INVALID_MARKER) !== false => 'invalid',
            default => null,
        };

        if ($type === null || !preg_match_all("/'request\\.([A-Za-z]+)'/", $text, $matches)) {
            return [];
        }

        $errors = [];

        foreach (array_unique($matches[1]) as $param) {
            $field = self::FIELDS[$param] ?? null;

            if ($field !== null) {
                $errors[$field] = self::FIELD_MESSAGES[$field][$type];
            }
        }

        return $errors;
    }

    /**
     * Убирает из текста ошибки технические хвосты («[request.X]», «(6240)», лишние пробелы) и ограничивает длину.
     */
    private static function sanitize(string $text): string
    {
        $text = preg_replace(['/\[[^\]]*\]/u', '/\(\d+\)/u', '/\s+/u'], ['', '', ' '], $text) ?? '';
        $text = trim($text);

        return mb_strlen($text) > self::MAX_CLIENT_MESSAGE_LENGTH
            ? mb_substr($text, 0, self::MAX_CLIENT_MESSAGE_LENGTH) . '…'
            : $text;
    }
}
