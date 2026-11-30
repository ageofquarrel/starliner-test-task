<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Базовая модель: хранит атрибуты в массиве.
 */
abstract class Model
{
    protected static string $table;

    /**
     * Инициализация.
     */
    public function __construct(protected array $attributes = [])
    {
    }

    /**
     * Возвращает атрибут или значение по умолчанию.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    /**
     * Возвращает идентификатор модели или null.
     */
    public function id(): ?int
    {
        $id = $this->get('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * Возвращает все атрибуты модели.
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /**
     * Возвращает имя таблицы модели.
     */
    public static function table(): string
    {
        return static::$table;
    }

    /**
     * Создаёт модель из строки данных.
     */
    public static function fromRow(array $row): static
    {
        return new static($row);
    }
}
