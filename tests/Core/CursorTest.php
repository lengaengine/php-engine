<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Core\Cursor;
use Lenga\Engine\Enumerations\CursorLockMode;
use Lenga\Engine\Exceptions\LengaRuntimeUnavailableException;
use PHPUnit\Framework\TestCase;

final class CursorTest extends TestCase
{
    public function testStableModeValues(): void
    {
        self::assertSame(0, CursorLockMode::NONE->value);
        self::assertSame(1, CursorLockMode::LOCKED->value);
    }

    public function testReadingIntentRequiresRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);
        Cursor::getLockMode();
    }

    public function testRequestRequiresRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);
        Cursor::setLockMode(CursorLockMode::LOCKED);
    }

    public function testReadingActualStateRequiresRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);
        Cursor::isLocked();
    }
}
