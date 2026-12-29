# Control a cutscene from PHP

Use a Timeline Director to play an authored sequence and hand control back to
the player when it finishes. Attach the behaviour below to the same GameObject
as the director. Turn off automatic playback if the script controls the start.

```php
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\TimelineDirector;

final class Intro extends Behaviour
{
    public function start(): void
    {
        $director = $this->gameObject->getComponent(TimelineDirector::class);
        if (!$director instanceof TimelineDirector) {
            return;
        }
        $director->onFinished->once(function (): void {
            // Enable player input here.
        });
        $director->play();
    }
}
```

Read `time` and `duration` in seconds. Compare `state` with
`Lenga\Engine\Core\TimelineState` cases: Stopped, Playing, Paused or Completed.

- `pause()` holds the current position. Call `play()` to resume.
- `skip()` jumps to the final pose and delivers remaining forward-seek cues.
  Playback-only cues are skipped. Repeated skips at the end have no effect.
- `onFinished` fires without arguments when playback, a skip or a seek reaches the end.
  Use `add()` for every completion and dispose the returned subscription
  when the listener no longer needs it.
- `stop()` resets playback to zero without firing the signal. To replay a
  completed sequence, call `stop()` then `play()`.

If the callback never runs, check that the director is enabled and its camera
and actor bindings point to objects in the scene. Subscribe before starting:
a zero-length sequence can finish immediately.

## Jump to a shot or replay it

If the last shot starts 12 seconds into the cutscene, use its start time:

```php
$director->seek(12.0);
```

The camera and animation move to that point immediately. Playback continues
with audio at the new position. Before playback or while paused, call `play()`
to continue. Enable **Run on forward seek** for any cue that must run during
the jump, such as handing control back to the player. Other skipped cues stay silent.

Timelines do not loop. A target past the end finishes the sequence once.
Seeking to the current time does nothing. Negative or non-finite times raise
`ValueError`. Seeking back from the end leaves the sequence paused. Call
`play()` to resume and receive `onFinished` again at the next completion.

Seeking back runs no cues and does not undo what a script did. A cue exactly
at the destination counts as passed. Later cues can run again as playback
crosses them. For example, check whether the player already received a reward
before granting it again. If several cues at the same time call `seek()`, the
last request takes effect after that group finishes.
