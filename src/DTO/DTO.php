<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Базовый объект передачи данных.
 */
abstract class DTO
{
    /**
     * Создаёт DTO из массива данных.
     */
    abstract public static function fromArray(array $data): static;

    /**
     * Возвращает данные DTO в виде массива.
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
