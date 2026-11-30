<?php

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Exceptions\ProviderUnavailableException;
use PHPUnit\Framework\TestCase;

/**
 * Тесты распознавания временной недоступности провайдера.
 */
final class ProviderUnavailableExceptionTest extends TestCase
{
    /**
     * Маркер недоступности распознаётся и сам по себе, и внутри другого сообщения в другом регистре.
     */
    public function testMatchesKnownProviderOutageMessage(): void
    {
        self::assertTrue(ProviderUnavailableException::matches('Поставщик не вернул ответ'));
        self::assertTrue(ProviderUnavailableException::matches('Ошибка: поставщик не вернул ответ (timeout)'));
    }

    /**
     * Посторонние сообщения не считаются недоступностью провайдера.
     */
    public function testDoesNotMatchUnrelatedMessages(): void
    {
        self::assertFalse(ProviderUnavailableException::matches('Invalid credentials'));
        self::assertFalse(ProviderUnavailableException::matches(''));
    }
}
