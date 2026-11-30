<?php

declare(strict_types=1);

namespace App\Core;

use App\Support\ErrorMessages;
use App\Support\RequestIdProcessor;
use Dotenv\Dotenv;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\WhatFailureGroupHandler;
use Monolog\Level;
use Monolog\Logger as Monolog;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Приложение: загружает окружение, создаёт логгер, шаблонизатор и роутер; доступно как синглтон.
 */
final class App
{
    /**
     * Файл с таблицей маршрутов относительно корня проекта.
     *
     * @var string
     */
    private const string ROUTES_CONFIG = '/config/routes.php';

    /**
     * Файл с переменными окружения относительно корня проекта.
     *
     * @var string
     */
    private const string ENV_FILE = '/.env';

    /**
     * Директория логов относительно корня проекта.
     *
     * @var string
     */
    private const string LOG_DIR = '/storage/logs';

    /**
     * Файл лога приложения внутри директории логов.
     *
     * @var string
     */
    private const string LOG_FILE = '/app.log';

    /**
     * Имя канала логгера.
     *
     * @var string
     */
    private const string LOG_CHANNEL = 'app';

    /**
     * Права на создаваемую директорию логов.
     *
     * @var int
     */
    private const int DIRECTORY_PERMISSIONS = 0775;

    private static ?self $instance = null;

    private Router $router;
    private View $view;
    private LoggerInterface $logger;

    /** @var array<string, array<string, mixed>> */
    private array $configCache = [];

    /**
     * Инициализация.
     */
    private function __construct(private readonly string $basePath, private readonly string $requestId = '')
    {
        $this->loadEnv();
        $this->logger = $this->createLogger();
        $this->view = new View($this->basePath);
        $this->router = new Router(require $this->basePath . self::ROUTES_CONFIG);

        self::$instance = $this;
    }

    /**
     * Создаёт приложение и регистрирует его как текущий экземпляр.
     */
    public static function create(string $basePath, string $requestId = ''): self
    {
        return new self($basePath, $requestId);
    }

    /**
     * Возвращает текущий экземпляр приложения.
     *
     * @throws RuntimeException
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            throw new RuntimeException(ErrorMessages::APP_NOT_BOOTSTRAPPED);
        }

        return self::$instance;
    }

    /**
     * Возвращает роутер.
     */
    public function router(): Router
    {
        return $this->router;
    }

    /**
     * Возвращает шаблонизатор.
     */
    public function view(): View
    {
        return $this->view;
    }

    /**
     * Возвращает логгер приложения.
     */
    public function logger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Возвращает абсолютный путь внутри проекта (или корень проекта, если путь не указан).
     */
    public function basePath(string $path = ''): string
    {
        return $path === '' ? $this->basePath : $this->basePath . '/' . ltrim($path, '/');
    }

    /**
     * Загружает конфиг из config/{name}.php и кеширует его на время запроса.
     *
     * @throws RuntimeException
     */
    public function config(string $name): array
    {
        return $this->configCache[$name] ??= require $this->basePath . "/config/{$name}.php";
    }

    /**
     * Загружает переменные окружения из .env, если файл существует.
     */
    private function loadEnv(): void
    {
        $envFile = $this->basePath . self::ENV_FILE;

        if (is_file($envFile)) {
            Dotenv::createImmutable($this->basePath)->load();
        }
    }

    /**
     * Создаёт логгер в storage/logs/app.log с request_id в каждой записи.
     *
     * Сломанный лог-файл не должен ронять запрос, поэтому ошибки записи подавляются.
     */
    private function createLogger(): LoggerInterface
    {
        $logDir = $this->basePath . self::LOG_DIR;

        if (!is_dir($logDir)) {
            @mkdir($logDir, self::DIRECTORY_PERMISSIONS, true);
        }

        $logger = new Monolog(self::LOG_CHANNEL);

        if ($this->requestId !== '') {
            $logger->pushProcessor(new RequestIdProcessor($this->requestId));
        }

        // Сломанный лог-файл никогда не должен ронять запрос.
        $logger->pushHandler(new WhatFailureGroupHandler([new StreamHandler($logDir . self::LOG_FILE, Level::Debug)]));

        return $logger;
    }
}
