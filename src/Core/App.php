<?php

declare(strict_types=1);

namespace App\Core;

use Dotenv\Dotenv;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\WhatFailureGroupHandler;
use Monolog\Level;
use Monolog\Logger as Monolog;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class App
{
    private static ?self $instance = null;

    private Router $router;
    private View $view;
    private LoggerInterface $logger;

    /** @var array<string, array<string, mixed>> */
    private array $configCache = [];

    private function __construct(private readonly string $basePath)
    {
        $this->loadEnv();
        $this->logger = $this->createLogger();
        $this->view = new View($this->basePath);
        $this->router = new Router(require $this->basePath . '/config/routes.php');

        self::$instance = $this;
    }

    public static function create(string $basePath): self
    {
        return new self($basePath);
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            throw new RuntimeException('App has not been bootstrapped yet.');
        }

        return self::$instance;
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function view(): View
    {
        return $this->view;
    }

    public function logger(): LoggerInterface
    {
        return $this->logger;
    }

    public function basePath(string $path = ''): string
    {
        return $path === '' ? $this->basePath : $this->basePath . '/' . ltrim($path, '/');
    }

    /** @return array<string, mixed> */
    public function config(string $name): array
    {
        return $this->configCache[$name] ??= require $this->basePath . "/config/{$name}.php";
    }

    private function loadEnv(): void
    {
        $envFile = $this->basePath . '/.env';

        if (is_file($envFile)) {
            Dotenv::createImmutable($this->basePath)->load();
        }
    }

    private function createLogger(): LoggerInterface
    {
        $logDir = $this->basePath . '/storage/logs';

        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $logger = new Monolog('app');
        // A broken log file must never take the request down with it.
        $logger->pushHandler(new WhatFailureGroupHandler([new StreamHandler($logDir . '/app.log', Level::Debug)]));

        return $logger;
    }
}
