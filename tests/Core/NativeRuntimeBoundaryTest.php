<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Core\Application;
use Lenga\Engine\Core\NativeEngine;
use Lenga\Engine\Exceptions\LengaRuntimeUnavailableException;
use Lenga\Engine\Rendering\RenderingSettings;
use Lenga\Engine\SceneManagement\Scene;
use LogicException;
use PHPUnit\Framework\TestCase;

final class NativeRuntimeBoundaryTest extends TestCase
{
    public function testNativeEngineReportsUnavailableOutsideLengaRuntime(): void
    {
        self::assertFalse(NativeEngine::isAvailable());

        $this->expectException(LengaRuntimeUnavailableException::class);
        $this->expectExceptionMessage('plain PHP process');

        NativeEngine::call('scene_get_active');
    }

    public function testNativeEngineRejectsPhysicalNativeNames(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('logical binding names');

        NativeEngine::call('lenga' . '_internal_scene_get_active');
    }

    public function testPublicApisFailCleanlyOutsideLengaRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);
        $this->expectExceptionMessage('Lenga native runtime');

        Scene::getActive();
    }

    public function testGameVersionRequiresTheRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);
        $this->expectExceptionMessage('engine_get_project_version');

        Application::getVersion();
    }

    public function testPlatformRequiresTheRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);
        $this->expectExceptionMessage('engine_get_platform');

        Application::getPlatform();
    }

    public function testRenderingSettingsRequireTheRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);
        $this->expectExceptionMessage('rendering_get_settings');

        RenderingSettings::getColorSpace();
    }
}
