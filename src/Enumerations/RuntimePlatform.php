<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * The system a game is running on.
 *
 * Read it with {@see \Lenga\Engine\Core\Application::getPlatform()}.
 */
enum RuntimePlatform: string
{
    /** A desktop build running on macOS, or the editor on macOS. */
    case MacOS = 'MacOS';

    /** A desktop build running on Windows, or the editor on Windows. */
    case Windows = 'Windows';

    /** A desktop build running on Linux, or the editor on Linux. */
    case Linux = 'Linux';

    /** A Web build running in a browser. */
    case Web = 'Web';
}
