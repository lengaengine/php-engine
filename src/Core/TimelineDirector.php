<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use ValueError;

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
     * Forward jumps run only cues marked Run on forward seek. Backward jumps
     * run no cues and do not undo script effects. Later playback can run cues again.
     * A playing sequence continues with audio at the new position. Before play()
     * or while paused, the sequence waits there until you call play().
     * Timelines do not loop. A jump to or past the end finishes the sequence.
     * When cues request jumps, the last request wins after all cues at that time.
     *
     * @param float $seconds Absolute time from the start of the sequence.
     * @throws ValueError If the target is negative or not finite.
     */
    public function seek(float $seconds): void
    {
        if (!is_finite($seconds) || $seconds < 0.0) {
            throw new ValueError('TimelineDirector::seek(): $seconds must be finite and non-negative.');
        }

        NativeEngine::call('timeline_control', $this->componentId, 'seek', $seconds);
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
