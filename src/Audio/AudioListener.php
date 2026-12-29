<?php

declare(strict_types=1);

namespace Lenga\Engine\Audio;

use InvalidArgumentException;
use Lenga\Engine\Core\Component;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\NativeEngine;
use RuntimeException;

use function is_finite;

/**
 * Listens from this GameObject instead of the primary Game camera.
 *
 * Enable one listener on an active GameObject to hear placed sounds from
 * its position and orientation, including sounds played in awake(). An
 * inactive GameObject or a disabled listener leaves the Game camera in use
 * when no other listener is active.
 *
 * If two listeners are active or no listener or camera is available, placed
 * clips wait and new one-shots are dropped. Unplaced sounds keep playing.
 */
final class AudioListener extends Component
{
    /** @internal The engine creates this wrapper for an attached listener. */
    public function __construct(GameObject $gameObject, int $componentId)
    {
        parent::__construct($gameObject, $componentId, 'AudioListener');
    }

    /** Volume of this particular listener, multiplied by the session volume. Defaults to 1. */
    public float $volume {
        get => self::readVolume($this->componentId);
        set(float $value) {
            self::writeVolume($this->componentId, $value);
        }
    }

    /** Returns the shared volume of placed sounds for this game session. Defaults to 1. */
    public static function getVolume(): float
    {
        return self::readVolume(null);
    }

    /**
     * Changes the volume of placed sounds across camera and listener switches.
     *
     * @param float $volume A finite value clamped between 0 (silent) and 1 (full volume).
     */
    public static function setVolume(float $volume): void
    {
        self::writeVolume(null, $volume);
    }

    private static function readVolume(?int $id): float
    {
        $volume = NativeEngine::call('audio_listener_get_volume', $id);
        if ($volume === false) {
            throw new RuntimeException('Cannot read the Audio Listener volume.');
        }

        return (float) $volume;
    }

    private static function writeVolume(?int $id, float $volume): void
    {
        if (!is_finite($volume)) {
            throw new InvalidArgumentException('Listener volume must be finite.');
        }
        if (!NativeEngine::call('audio_listener_set_volume', $id, max(0.0, min(1.0, $volume)))) {
            throw new RuntimeException('Cannot change the Audio Listener volume.');
        }
    }
}
