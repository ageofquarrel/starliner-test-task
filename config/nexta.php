<?php

declare(strict_types=1);

use App\Services\Cache\FileRouteCache;
use App\Services\Soap\NextaSoapClient;

/**
 * Обязательные параметры не имеют значений по умолчанию: без них приложение
 * падает с понятной ошибкой (в лог), а не работает с зашитыми в код учётными данными.
 */
$env = static function (string $name): string {
    $value = $_ENV[$name] ?? getenv($name);

    return is_string($value) ? trim($value) : '';
};

$required = ['NEXTA_WSDL', 'NEXTA_LOGIN', 'NEXTA_PASSWORD', 'NEXTA_TERMINAL', 'NEXTA_REPRESENT_ID'];
$missing = array_values(array_filter($required, static fn (string $name): bool => $env($name) === ''));

if ($missing !== []) {
    throw new RuntimeException('Не заданы обязательные переменные окружения: ' . implode(', ', $missing) . '. См. .env.example.');
}

return [
    'wsdl' => $env('NEXTA_WSDL'),
    'login' => $env('NEXTA_LOGIN'),
    'password' => $env('NEXTA_PASSWORD'),
    'terminal' => $env('NEXTA_TERMINAL'),
    'represent_id' => $env('NEXTA_REPRESENT_ID'),
    'language' => $env('NEXTA_LANGUAGE'),
    'currency' => $env('NEXTA_CURRENCY'),
    'timeout' => ((int) $env('NEXTA_TIMEOUT')) ?: NextaSoapClient::DEFAULT_TIMEOUT,
    // Время жизни кеша маршрутов в секундах; 0 — кеш выключен.
    'cache_ttl' => $env('NEXTA_CACHE_TTL') === '' ? FileRouteCache::DEFAULT_TTL : max(0, (int) $env('NEXTA_CACHE_TTL')),
];
