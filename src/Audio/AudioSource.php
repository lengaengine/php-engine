<?php

declare(strict_types=1);

namespace Lenga\Engine\Audio;

use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Audio\Enumeration\AudioPauseGroup;
use Lenga\Engine\Core\Component;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\NativeEngine;
use RuntimeException;

use function is_array;

/**
 * Plays an audio clip from a GameObject.
 *
 * Add an Audio Source to a GameObject, assign its clip in the Inspector or
 * from a script, then call {@see AudioSource::play()} when the sound should be
 * heard. Turn on {@see AudioSource::$playOnAwake} and {@see AudioSource::$loop}
 * for music and ambience that should start with the scene and repeat.
 *
 * Disabling the source or deactivating its GameObject or a parent stops
 * all its sounds. To let an effect finish when you return an object to a
 * pool, play it on a separate active GameObject at the effect position.
 *
 * ```php
 * use Lenga\Engine\Audio\AudioSource;
 * use Lenga\Engine\Core\Behaviour;
 * use Lenga\Engine\Core\Input;
 * use Lenga\Engine\Enumerations\KeyCode;
 *
 * final class JumpSound extends Behaviour
 * {
 *     private ?AudioSource $audio = null;
 *
 *     public function start(): void
 *     {
 *         $this->audio = $this->gameObject->getComponent(AudioSource::class);
 *     }
 *
 *     public function update(): void
 *     {
 *         if (Input::getKeyDown(KeyCode::SPACE)) {
 *             $this->audio?->play();
 *         }
 *     }
 * }
 * ```
 *
 * Route the source through an {@see AudioMixer} with
 * {@see AudioSource::setOutput()} to balance groups of sounds such as music
 * and effects together.
 */
final class AudioSource extends Component
{
    /**
     * Wraps the native component with the given instance ID.
     *
     * @internal The engine creates component wrappers. Get one with
     *     {@see GameObject::getComponent()} or add one with {@see GameObject::addComponent()}.
     *
     * @param GameObject $gameObject GameObject the component is attached to.
     * @param int $componentId Native instance ID of the component.
     */
    public function __construct(GameObject $gameObject, int $componentId)
    {
        parent::__construct($gameObject, $componentId, 'AudioSource');
    }

    /**
     * The audio clip this source plays, or null when none is assigned.
     *
     * To choose between several sounds from a script, expose {@see AudioClip}
     * fields on your Behaviour, assign them in the Inspector, then set this
     * property to one of them before calling {@see AudioSource::play()}.
     */
    public ?AudioClip $clip {
        get {
            return AudioClip::fromSerializedReference($this->getState()['clip'] ?? null);
        }

        set(?AudioClip $value) {
            NativeEngine::call('audio_source_set_clip', $this->componentId, $value?->__serialize());
        }
    }

    /**
     * The audio mixer this source plays through, or null to play through the default output.
     *
     * Setting it keeps the current {@see AudioSource::$outputChannelId}. To
     * change the mixer and the channel together, call
     * {@see AudioSource::setOutput()}.
     */
    public ?AudioMixer $outputAudioMixer {
        get {
            return AudioMixer::fromSerializedReference($this->getState()['outputAudioMixer'] ?? null);
        }

        set(?AudioMixer $value) {
            NativeEngine::call(
                'audio_source_set_output',
                $this->componentId,
                $value?->__serialize(),
                $this->outputChannelId,
            );
        }
    }

    /**
     * The ID of the mixer channel this source plays through.
     *
     * Setting it keeps the current {@see AudioSource::$outputAudioMixer}.
     * Defaults to `master`.
     */
    public string $outputChannelId {
        get {
            return (string) ($this->getState()['outputChannelId'] ?? 'master');
        }

        set(string $value) {
            NativeEngine::call(
                'audio_source_set_output',
                $this->componentId,
                $this->outputAudioMixer?->__serialize(),
                $value,
            );
        }
    }

    /**
     * Whether the source starts playing on its own when the scene starts.
     *
     * Turn it on for background music and ambience. Leave it off for sounds
     * your scripts start with {@see AudioSource::play()}. Defaults to `false`.
     */
    public bool $playOnAwake {
        get {
            return (bool) ($this->getState()['playOnAwake'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('audio_source_set_play_on_awake', $this->componentId, $value);
        }
    }

    /**
     * Whether the clip starts again from the beginning each time it ends.
     *
     * Defaults to `false`.
     */
    public bool $loop {
        get {
            return (bool) ($this->getState()['loop'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('audio_source_set_loop', $this->componentId, $value);
        }
    }

    /**
     * How loud this source plays, from `0.0` for silence to `1.0` for the clip's full volume.
     *
     * Values outside that range are clamped. Defaults to `1.0`.
     */
    #[Range(0, 1)]
    public float $volume {
        get {
            return (float) ($this->getState()['volume'] ?? 1.0);
        }

        set(float $value) {
            NativeEngine::call('audio_source_set_volume', $this->componentId, $value);
        }
    }

    /**
     * How fast and how high the clip plays, as a multiplier of its original pitch.
     *
     * `1.0` plays the clip as recorded. Higher values play faster and higher,
     * lower values slower and lower. Values below `0.01` are raised to `0.01`.
     * Defaults to `1.0`.
     */
    #[Range(0.01, 3)]
    public float $pitch {
        get {
            return (float) ($this->getState()['pitch'] ?? 1.0);
        }

        set(float $value) {
            NativeEngine::call('audio_source_set_pitch', $this->componentId, $value);
        }
    }

    /**
     * Placement of this clip and its overlapping sounds. Unplaced sounds ignore listener movement.
     *
     * Set `$source->spatial = new SpatialAudio(SpatialMode::World, 2, 80);`
     * to follow this GameObject in 3D and fade between 2 and 80 world units.
     * Import {@see \Lenga\Engine\Audio\Enumeration\SpatialMode} for the mode names.
     */
    public SpatialAudio $spatial {
        get {
            $settings = NativeEngine::call('audio_source_get_spatial', $this->componentId);
            if (!is_array($settings)) {
                throw new RuntimeException('Cannot read spatial settings for this Audio Source.');
            }

            return SpatialAudio::fromNative($settings);
        }

        set(SpatialAudio $value) {
            if (!NativeEngine::call(
                'audio_source_set_spatial',
                $this->componentId,
                $value->mode->value,
                $value->rolloff->value,
                $value->nearDistance,
                $value->farDistance,
                $value->blend,
                $value->doppler,
            )) {
                throw new RuntimeException('Cannot apply spatial settings to this Audio Source.');
            }
        }
    }

    /**
     * Controls whether this source pauses when gameplay is paused.
     *
     * Defaults to {@see AudioPauseGroup::IgnoreGameplayPause} so existing sounds
     * keep playing unless set to {@see AudioPauseGroup::Gameplay}.
     */
    public AudioPauseGroup $pauseGroup {
        get {
            $raw = $this->getState()['pauseGroup'] ?? AudioPauseGroup::IgnoreGameplayPause->value;

            return AudioPauseGroup::tryFrom((string) $raw) ?? AudioPauseGroup::IgnoreGameplayPause;
        }

        set(AudioPauseGroup $value) {
            NativeEngine::call('audio_source_set_pause_group', $this->componentId, $value->value);
        }
    }

    /**
     * Whether the source is playing its clip right now.
     *
     * Tracks the primary clip started by play() or Play On Awake. Overlapping
     * sounds started with playOneShot() can be audible while this is false.
     */
    public bool $isPlaying {
        get {
            return (bool) ($this->getState()['isPlaying'] ?? false);
        }
    }

    /**
     * Returns whether the source is playing its clip right now.
     *
     * @deprecated Use the {@see AudioSource::$isPlaying} property instead.
     */
    public function isPlaying(): bool
    {
        return $this->isPlaying;
    }

    /**
     * Whether the source was manually paused or its primary clip is suspended.
     * On the Web, an accepted clip waiting for browser audio also counts as paused.
     * Use isStopped to check when the source is free for another primary clip.
     * A placed clip waits for the listener to return if the active camera disappears
     * and there is no enabled Audio Listener.
     */
    public bool $isPaused {
        get {
            return (bool) ($this->getState()['isPaused'] ?? false);
        }
    }

    /**
     * Whether the primary clip is idle and the source is free of a manual pause.
     * A one-shot can still be playing when this is true.
     */
    public bool $isStopped {
        get {
            $state = $this->getState();

            return !($state['isPlaying'] ?? false) && !($state['isPaused'] ?? false);
        }
    }

    /**
     * Starts the assigned clip from the beginning.
     *
     * A clip that is already playing restarts. A placed clip without a
     * listener waits for one to become available.
     *
     * @return bool True when playback is accepted, including a deferred start.
     *     False if the source is disabled, its GameObject is inactive or the clip cannot play.
     */
    public function play(): bool
    {
        return (bool) NativeEngine::call('audio_source_play', $this->componentId);
    }

    /**
     * Plays a non-looping copy of a clip without restarting the source's current playback.
     *
     * Multiple calls can overlap using this source's mixer routing, volume, pitch, and
     * {@see AudioSource::$pauseGroup}. When `$clip` is null, the source's assigned
     * {@see AudioSource::$clip} plays. Placed one-shots follow this GameObject
     * until they finish. A new request while paused or without a required
     * listener is discarded, so it won't play late on resume.
     *
     * @param AudioClip|null $clip Clip to play, or null to use this source's assigned clip.
     * @param float $volumeScale Multiplier applied to this source's volume for this playback. Defaults to `1.0`.
     * @return bool False if the source is disabled, inactive, suspended or unable to play the clip.
     */
    public function playOneShot(?AudioClip $clip = null, float $volumeScale = 1.0): bool
    {
        return (bool) NativeEngine::call(
            'audio_source_play_one_shot',
            $this->componentId,
            $clip?->__serialize(),
            $volumeScale,
        );
    }

    /**
     * Pauses playback and keeps the clip position, so {@see AudioSource::resume()} continues from there.
     *
     * @return bool True when the source is now paused, including when it was paused already. False when nothing was playing.
     */
    public function pause(): bool
    {
        return (bool) NativeEngine::call('audio_source_pause', $this->componentId);
    }

    /**
     * Continues playback from where {@see AudioSource::pause()} stopped it.
     *
     * Gameplay pause and a missing listener can still hold playback after resume().
     *
     * @return bool False if the source is inactive or unavailable, or playback cannot resume.
     */
    public function resume(): bool
    {
        return (bool) NativeEngine::call('audio_source_resume', $this->componentId);
    }

    /**
     * Stops the primary clip and all overlapping sounds on this source.
     *
     * The next {@see AudioSource::play()} starts from the beginning.
     *
     * @return bool False when the component no longer exists.
     */
    public function stop(): bool
    {
        return (bool) NativeEngine::call('audio_source_stop', $this->componentId);
    }

    /**
     * Sends this source through a mixer channel, setting the mixer and the channel together.
     *
     * ```php
     * $this->source?->setOutput($this->mainMixer, 'channel-1');
     * ```
     *
     * @param AudioMixer|null $mixer The mixer to play through, or null for the default output.
     * @param string $channelId ID of a channel saved on the mixer. An empty string uses `master`. Defaults to `master`.
     * @return bool False when the component no longer exists.
     */
    public function setOutput(?AudioMixer $mixer, string $channelId = 'master'): bool
    {
        return (bool) NativeEngine::call(
            'audio_source_set_output',
            $this->componentId,
            $mixer?->__serialize(),
            $channelId,
        );
    }

    /**
     * @return array{
     *     clip?: array{__lengaAssetKind: string, assetPath: string}|null,
     *     outputAudioMixer?: array{__lengaAssetKind: string, assetPath: string}|null,
     *     outputChannelId?: string,
     *     playOnAwake?: bool,
     *     loop?: bool,
     *     volume?: float,
     *     pitch?: float,
     *     pauseGroup?: string,
     *     isPlaying?: bool,
     *     isPaused?: bool,
     *     enabled?: bool
     * }
     */
    private function getState(): array
    {
        /** @var array{
         *     clip?: array{__lengaAssetKind: string, assetPath: string}|null,
         *     outputAudioMixer?: array{__lengaAssetKind: string, assetPath: string}|null,
         *     outputChannelId?: string,
         *     playOnAwake?: bool,
         *     loop?: bool,
         *     volume?: float,
         *     pitch?: float,
         *     pauseGroup?: string,
         *     isPlaying?: bool,
         *     isPaused?: bool,
         *     enabled?: bool
         * } $state
         */
        $state = NativeEngine::call('audio_source_get_state', $this->componentId);

        return is_array($state) ? $state : [];
    }
}
