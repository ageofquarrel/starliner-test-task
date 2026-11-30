<?php

declare(strict_types=1);

namespace App\Services\Cache;

use JsonException;

/**
 * Файловый кеш маршрутов с TTL.
 *
 * Значения хранятся как JSON (без unserialize), запись атомарна. Любая ошибка
 * ввода-вывода — это просто промах кеша: он не должен ронять запрос.
 */
final class FileRouteCache implements RouteCache
{
    /**
     * Инициализация.
     */
    public function __construct(private readonly string $dir, private readonly int $ttl)
    {
    }

    /**
     * Возвращает значение из кеша или null, если записи нет, она устарела или повреждена.
     */
    public function get(string $key): ?array
    {
        $file = $this->path($key);
        $raw = @file_get_contents($file);

        if ($raw === false) {
            return null;
        }

        try {
            $entry = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            @unlink($file);

            return null;
        }

        if (!is_array($entry) || !isset($entry['expires'], $entry['data']) || !is_array($entry['data'])) {
            return null;
        }

        if ((int) $entry['expires'] < time()) {
            @unlink($file);

            return null;
        }

        return $entry['data'];
    }

    /**
     * Сохраняет значение в кеш; ошибки записи игнорируются.
     *
     * @throws \Random\RandomException
     */
    public function set(string $key, array $value): void
    {
        if (!is_dir($this->dir) && !@mkdir($this->dir, 0775, true) && !is_dir($this->dir)) {
            return;
        }

        $payload = json_encode(
            ['expires' => time() + $this->ttl, 'data' => $value],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($payload === false) {
            return;
        }

        $tmp = $this->dir . '/' . bin2hex(random_bytes(8)) . '.tmp';

        if (@file_put_contents($tmp, $payload) === false || !@rename($tmp, $this->path($key))) {
            @unlink($tmp);
        }
    }

    /**
     * Возвращает путь к файлу кеша для ключа.
     */
    private function path(string $key): string
    {
        return $this->dir . '/' . hash('sha256', $key) . '.json';
    }
}
