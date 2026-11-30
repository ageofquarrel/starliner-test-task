<?php

declare(strict_types=1);

namespace App\Services\Cache;

interface RouteCache
{
    public function get(string $key): ?array;

    public function set(string $key, array $value): void;
}
