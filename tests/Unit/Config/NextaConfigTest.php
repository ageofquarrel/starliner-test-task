<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class NextaConfigTest extends TestCase
{
    private const REQUIRED = ['NEXTA_WSDL', 'NEXTA_LOGIN', 'NEXTA_PASSWORD', 'NEXTA_TERMINAL', 'NEXTA_REPRESENT_ID'];

    private function load(array $env): array
    {
        foreach (array_merge(self::REQUIRED, ['NEXTA_TIMEOUT', 'NEXTA_CACHE_TTL', 'NEXTA_LANGUAGE', 'NEXTA_CURRENCY']) as $name) {
            unset($_ENV[$name]);
            putenv($name);
        }
        foreach ($env as $name => $value) {
            $_ENV[$name] = $value;
        }

        return require __DIR__ . '/../../../config/nexta.php';
    }

    private function full(): array
    {
        return array_fill_keys(self::REQUIRED, 'x');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testMissingRequiredVariablesFailFastAndAreListed(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('NEXTA_LOGIN, NEXTA_PASSWORD');

        $this->load(['NEXTA_WSDL' => 'x', 'NEXTA_TERMINAL' => 'x', 'NEXTA_REPRESENT_ID' => 'x']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testEmptyRequiredVariableCountsAsMissing(): void
    {
        $this->expectException(RuntimeException::class);

        $this->load(['NEXTA_PASSWORD' => ''] + $this->full());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDefaultsForOptionalValues(): void
    {
        $config = $this->load($this->full());

        self::assertSame(20, $config['timeout']);
        self::assertSame(300, $config['cache_ttl']);
        self::assertSame('', $config['language']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCacheTtlCanBeDisabled(): void
    {
        self::assertSame(0, $this->load(['NEXTA_CACHE_TTL' => '0'] + $this->full())['cache_ttl']);
    }
}
