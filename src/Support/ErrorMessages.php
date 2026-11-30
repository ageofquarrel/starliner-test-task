<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Тексты сообщений об ошибках для клиента и логов.
 */
final class ErrorMessages
{
    /**
     * Обращение к приложению до его создания.
     *
     * @var string
     */
    public const string APP_NOT_BOOTSTRAPPED = 'App has not been bootstrapped yet.';

    /**
     * Страница или маршрут API не найдены (404).
     *
     * @var string
     */
    public const string NOT_FOUND = 'Not found';

    /**
     * HTTP-метод не поддерживается для этого пути (405).
     *
     * @var string
     */
    public const string METHOD_NOT_ALLOWED = 'Method not allowed';

    /**
     * Запрос к API отправлен не в формате JSON (415).
     *
     * @var string
     */
    public const string UNSUPPORTED_MEDIA_TYPE = 'Запрос должен быть отправлен с Content-Type: application/json.';

    /**
     * Тело запроса к API не является JSON-объектом (400).
     *
     * @var string
     */
    public const string INVALID_JSON = 'Тело запроса должно быть корректным JSON-объектом.';

    /**
     * Непредвиденная ошибка сервера (500).
     *
     * @var string
     */
    public const string INTERNAL_ERROR = 'Внутренняя ошибка сервера.';

    /**
     * Сообщение исключения валидации (для лога).
     *
     * @var string
     */
    public const string VALIDATION_FAILED = 'Validation failed.';

    /**
     * Общее сообщение об ошибках в форме.
     *
     * @var string
     */
    public const string FORM_INVALID = 'Проверьте правильность заполнения формы.';

    /**
     * Не указан номер поезда.
     *
     * @var string
     */
    public const string TRAIN_REQUIRED = 'Укажите номер поезда.';

    /**
     * Неверный формат номера поезда.
     *
     * @var string
     */
    public const string TRAIN_INVALID = 'Неверный формат номера поезда (например, 016А).';

    /**
     * Не указана станция отправления.
     *
     * @var string
     */
    public const string FROM_REQUIRED = 'Укажите станцию отправления.';

    /**
     * Неверный формат кода станции отправления.
     *
     * @var string
     */
    public const string FROM_INVALID = 'Код станции отправления должен содержать от 4 до 8 цифр.';

    /**
     * Не указана станция прибытия.
     *
     * @var string
     */
    public const string TO_REQUIRED = 'Укажите станцию прибытия.';

    /**
     * Неверный формат кода станции прибытия.
     *
     * @var string
     */
    public const string TO_INVALID = 'Код станции прибытия должен содержать от 4 до 8 цифр.';

    /**
     * Станции отправления и прибытия совпадают.
     *
     * @var string
     */
    public const string STATIONS_EQUAL = 'Станция прибытия должна отличаться от станции отправления.';

    /**
     * День отправления не указан или вне диапазона.
     *
     * @var string
     */
    public const string DAY_INVALID = 'Укажите день отправления (1-31).';

    /**
     * Месяц отправления не указан или вне диапазона.
     *
     * @var string
     */
    public const string MONTH_INVALID = 'Укажите месяц отправления (1-12).';

    /**
     * Несуществующая дата (например, 31 февраля).
     *
     * @var string
     */
    public const string DATE_NOT_EXISTS = 'Такой даты не существует.';

    /**
     * Текст провайдера, означающий его временную недоступность.
     *
     * @var string
     */
    public const string PROVIDER_MARKER = 'Поставщик не вернул ответ';

    /**
     * Провайдер временно недоступен (503).
     *
     * @var string
     */
    public const string PROVIDER_UNAVAILABLE = 'Поставщик расписания временно недоступен (сервис обычно восстанавливается к 9-10 часам утра). Попробуйте повторить запрос позже.';

    /**
     * Общая ошибка получения маршрута, без подробностей (502).
     *
     * @var string
     */
    public const string ROUTE_UNAVAILABLE = 'Не удалось получить маршрут поезда. Попробуйте повторить запрос позже.';

    /**
     * Префикс сообщения для лога: не удалось загрузить WSDL.
     *
     * @var string
     */
    public const string SOAP_CONNECT_FAILED_PREFIX = 'Не удалось подключиться к сервису расписаний: ';

    /**
     * Не удалось подключиться к сервису расписаний (для клиента).
     *
     * @var string
     */
    public const string SOAP_CONNECT_FAILED_CLIENT = 'Не удалось подключиться к сервису расписаний. Попробуйте повторить запрос позже.';

    /**
     * Провайдер отклонил данные формы (422).
     *
     * @var string
     */
    public const string PROVIDER_REJECTED_INPUT = 'Сервис расписаний не принял запрос: проверьте выделенные поля.';

    /**
     * Провайдер не нашёл станцию отправления в справочнике.
     *
     * @var string
     */
    public const string PROVIDER_FROM_NOT_FOUND = 'Станция отправления с таким кодом не найдена.';

    /**
     * Провайдер не принимает код станции отправления.
     *
     * @var string
     */
    public const string PROVIDER_FROM_INVALID = 'Сервис расписаний не принимает такой код станции отправления.';

    /**
     * Провайдер не нашёл станцию прибытия в справочнике.
     *
     * @var string
     */
    public const string PROVIDER_TO_NOT_FOUND = 'Станция прибытия с таким кодом не найдена.';

    /**
     * Провайдер не принимает код станции прибытия.
     *
     * @var string
     */
    public const string PROVIDER_TO_INVALID = 'Сервис расписаний не принимает такой код станции прибытия.';

    /**
     * Провайдер не нашёл номер поезда в справочнике.
     *
     * @var string
     */
    public const string PROVIDER_TRAIN_NOT_FOUND = 'Поезд с таким номером не найден.';

    /**
     * Провайдер не принимает номер поезда.
     *
     * @var string
     */
    public const string PROVIDER_TRAIN_INVALID = 'Сервис расписаний не принимает такой номер поезда.';

    /**
     * Маршрут по запросу не найден (404).
     *
     * @var string
     */
    public const string TRAIN_NOT_FOUND = 'Маршрут не найден: проверьте номер поезда и дату отправления.';

    /**
     * Префикс текста ошибки провайдера, показываемого клиенту.
     *
     * @var string
     */
    public const string PROVIDER_MESSAGE_PREFIX = 'Сервис расписаний: ';

    /**
     * Префикс сообщения для лога: ошибка SOAP-вызова.
     *
     * @var string
     */
    public const string SOAP_FAULT_PREFIX = 'Ошибка сервиса расписаний: ';

    /**
     * Провайдер вернул ответ неожиданного формата.
     *
     * @var string
     */
    public const string SOAP_UNEXPECTED_RESPONSE = 'Сервис расписаний вернул неожиданный ответ.';

    /**
     * Провайдер вернул ответ без маршрута и описания поезда.
     *
     * @var string
     */
    public const string SOAP_EMPTY_RESPONSE = 'Сервис расписаний вернул пустой ответ.';
}
