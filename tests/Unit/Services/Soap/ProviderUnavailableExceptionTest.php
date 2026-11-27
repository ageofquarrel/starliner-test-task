<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Soap;

use App\Services\Soap\ProviderUnavailableException;
use PHPUnit\Framework\TestCase;

final class ProviderUnavailableExceptionTest extends TestCase
{
    public function testMatchesKnownProviderOutageMessage(): void
    {
        self::assertTrue(ProviderUnavailableException::matches('Поставщик не вернул ответ'));
        self::assertTrue(ProviderUnavailableException::matches('Ошибка: поставщик не вернул ответ (timeout)'));
    }

    public function testDoesNotMatchUnrelatedMessages(): void
    {
        self::assertFalse(ProviderUnavailableException::matches('Invalid credentials'));
        self::assertFalse(ProviderUnavailableException::matches(''));
    }
}
