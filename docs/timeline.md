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
- `onFinished` fires without arguments after natural completion or a skip.
  Use `add()` for every completion and dispose the returned subscription
  when the listener no longer needs it.
- `stop()` resets playback to zero without firing the signal. To replay a
  completed sequence, call `stop()` then `play()`.

If the callback never runs, check that the director is enabled and its camera
and actor bindings point to objects in the scene. Subscribe before starting:
a zero-length sequence can finish immediately.
