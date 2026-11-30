<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Cache;

use App\Services\Cache\FileRouteCache;
use PHPUnit\Framework\TestCase;

/**
 * Тесты файлового кэша маршрутов.
 */
final class FileRouteCacheTest extends TestCase
{
    private string $dir;

    /**
     * Выбирает уникальную временную директорию кэша перед каждым тестом.
     */
    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/route_cache_' . bin2hex(random_bytes(4));
    }

    /**
     * Удаляет временную директорию кэша после каждого теста.
     */
    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        @rmdir($this->dir);
    }

    /**
     * Отсутствующий ключ даёт null.
     */
    public function testMissReturnsNull(): void
    {
        self::assertNull((new FileRouteCache($this->dir, 60))->get('nope'));
    }

    /**
     * Сохранённое значение возвращается без изменений, включая кириллицу.
     */
    public function testStoredValueIsReturnedIncludingCyrillic(): void
    {
        $cache = new FileRouteCache($this->dir, 60);
        $value = ['routes' => [['name' => 'ОСНОВНОЙ МАРШРУТ', 'stops' => []]], 'train_description' => null];

        $cache->set('k', $value);

        self::assertSame($value, $cache->get('k'));
    }

    /**
     * Устаревшая запись считается промахом и удаляется.
     */
    public function testExpiredEntryIsMissAndRemoved(): void
    {
        $cache = new FileRouteCache($this->dir, -1);
        $cache->set('k', ['a' => 1]);

        self::assertNull($cache->get('k'));
        self::assertSame([], glob($this->dir . '/*.json'));
    }

    /**
     * Повреждённый файл кэша считается промахом.
     */
    public function testCorruptedFileIsMiss(): void
    {
        $cache = new FileRouteCache($this->dir, 60);
        $cache->set('k', ['a' => 1]);
        file_put_contents(glob($this->dir . '/*.json')[0], '{broken');

        self::assertNull($cache->get('k'));
    }

    /**
     * Недоступная для записи директория не приводит к исключению.
     */
    public function testUnwritableDirectoryDoesNotThrow(): void
    {
        $cache = new FileRouteCache('/proc/nonexistent/cache', 60);
        $cache->set('k', ['a' => 1]);

        self::assertNull($cache->get('k'));
    }

    /**
     * Разные ключи хранятся независимо.
     */
    public function testKeysDoNotCollide(): void
    {
        $cache = new FileRouteCache($this->dir, 60);
        $cache->set('a', ['v' => 1]);
        $cache->set('b', ['v' => 2]);

        self::assertSame(['v' => 1], $cache->get('a'));
        self::assertSame(['v' => 2], $cache->get('b'));
    }
}
