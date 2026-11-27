<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\App;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AppTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testInstanceBeforeBootstrapThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('App has not been bootstrapped yet.');

        App::instance();
    }
}
