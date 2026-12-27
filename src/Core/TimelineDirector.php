<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

/** Controls a sequence authored in the Timeline editor. */
final class TimelineDirector extends Component
{
    /** @var array<int, Signal> One signal per live director across component lookups. */
    private static array $signals = [];

    /** Current playback position in seconds. */
    public float $time {
        get => NativeEngine::call('timeline_get_state', $this->componentId)['time'];
    }

    /** Length of the sequence in seconds. */
    public float $duration {
        get => NativeEngine::call('timeline_get_state', $this->componentId)['duration'];
    }

    /** Current playback state, including completion after a skip. */
    public TimelineState $state {
        get => TimelineState::from(NativeEngine::call('timeline_get_state', $this->componentId)['state']);
    }

    /** Fires without arguments after the final pose and cues, once per completion. */
    public Signal $onFinished {
        get {
            if (!isset(self::$signals[$this->componentId])) {
                NativeEngine::call('timeline_control', $this->componentId, 'watch');
                self::$signals[$this->componentId] = new Signal();
            }

            return self::$signals[$this->componentId];
        }
    }

    /** Start or resume the sequence. Call stop() before replaying a completed sequence. */
    public function play(): void
    {
        NativeEngine::call('timeline_control', $this->componentId, 'play');
    }

    /** Hold the current position until play() resumes the sequence. */
    public function pause(): void
    {
        NativeEngine::call('timeline_control', $this->componentId, 'pause');
    }

    /** Reset playback to zero without firing onFinished. */
    public function stop(): void
    {
        NativeEngine::call('timeline_control', $this->componentId, 'stop');
    }

    /**
     * Jump to an absolute time in seconds and show the shot and animation there.
     * Skipped cues run only if you enable Run on forward seek in the Timeline editor.
     * A playing sequence continues with audio at the new position. Before play()
     * or while paused, the sequence waits there until you call play().
     * Timelines do not loop. A jump to or past the end finishes the sequence.
     * A seek from a cue during evaluation has no effect.
     *
     * @param float $seconds Target time from the start, at or after the current time.
     * @throws \ValueError If the target is not finite or would move playback backwards.
     */
    public function seekForward(float $seconds): void
    {
        NativeEngine::call('timeline_control', $this->componentId, 'seekForward', $seconds);
    }

    /** Apply the final pose and deliver remaining cues marked for forward seeks. */
    public function skip(): void
    {
        NativeEngine::call('timeline_control', $this->componentId, 'skip');
    }

    /** @internal Deliver completion for the native component ID. */
    public static function dispatchFinished(int $id): void
    {
        (self::$signals[$id] ?? null)?->dispatch();
    }

    /** @internal Release listeners after native component destruction. */
    public static function releaseNativeDirector(int $id): void
    {
        (self::$signals[$id] ?? null)?->clear();
        unset(self::$signals[$id]);
    }
}
