<?php

declare(strict_types=1);

namespace App\Services\Cache;

/**
 * Кеш маршрутов поездов.
 */
interface RouteCache
{
    /**
     * Возвращает значение из кеша или null, если записи нет или она устарела.
     */
    public function get(string $key): ?array;

    /**
     * Сохраняет значение в кеш.
     */
    public function set(string $key, array $value): void;
}
