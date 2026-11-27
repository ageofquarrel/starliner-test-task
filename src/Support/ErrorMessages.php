<?php

declare(strict_types=1);

namespace App\Support;

final class ErrorMessages
{
    // HTTP / framework
    public const NOT_FOUND = 'Not found';
    public const METHOD_NOT_ALLOWED = 'Method not allowed';
    public const INTERNAL_ERROR = 'Внутренняя ошибка сервера.';

    // Validation
    public const VALIDATION_FAILED = 'Validation failed.';
    public const FORM_INVALID = 'Проверьте правильность заполнения формы.';
    public const TRAIN_REQUIRED = 'Укажите номер поезда.';
    public const TRAIN_INVALID = 'Неверный формат номера поезда (например, 016А).';
    public const FROM_REQUIRED = 'Укажите станцию отправления.';
    public const FROM_INVALID = 'Код станции отправления должен содержать от 4 до 8 цифр.';
    public const TO_REQUIRED = 'Укажите станцию прибытия.';
    public const TO_INVALID = 'Код станции прибытия должен содержать от 4 до 8 цифр.';
    public const STATIONS_EQUAL = 'Станция прибытия должна отличаться от станции отправления.';
    public const DAY_INVALID = 'Укажите день отправления (1-31).';
    public const MONTH_INVALID = 'Укажите месяц отправления (1-12).';
    public const DATE_NOT_EXISTS = 'Такой даты не существует.';

    // Upstream SOAP service
    public const PROVIDER_MARKER = 'Поставщик не вернул ответ';
    public const PROVIDER_UNAVAILABLE = 'Поставщик расписания временно недоступен (сервис обычно восстанавливается к 9-10 часам утра). Попробуйте повторить запрос позже.';
    public const ROUTE_UNAVAILABLE = 'Не удалось получить маршрут поезда. Попробуйте повторить запрос позже.';
    public const SOAP_CONNECT_FAILED_PREFIX = 'Не удалось подключиться к сервису расписаний: ';
    public const SOAP_CONNECT_FAILED_CLIENT = 'Не удалось подключиться к сервису расписаний. Попробуйте повторить запрос позже.';
    public const SOAP_FAULT_PREFIX = 'Ошибка сервиса расписаний: ';
    public const SOAP_UNEXPECTED_RESPONSE = 'Сервис расписаний вернул неожиданный ответ.';
    public const SOAP_EMPTY_RESPONSE = 'Сервис расписаний вернул пустой ответ.';
}
