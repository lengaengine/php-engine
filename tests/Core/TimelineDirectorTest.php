<?php

declare(strict_types=1);

namespace {
    function lenga_internal_timeline_get_state(int $id): array
    {
        return ['state' => 'Playing', 'duration' => 5.25, 'time' => 1.5];
    }

    function lenga_internal_timeline_control(int $id, string $action, ?float $seconds = null): bool
    {
        $GLOBALS['timelineActions'][] = func_get_args();
        return true;
    }
}

namespace Lenga\Engine\Tests\Core {
    use Lenga\Engine\Core\GameObject;
    use Lenga\Engine\Core\TimelineDirector;
    use Lenga\Engine\Core\TimelineState;
    use PHPUnit\Framework\TestCase;
    use ValueError;

    final class TimelineDirectorTest extends TestCase
    {
        protected function tearDown(): void
        {
            TimelineDirector::releaseNativeDirector(7);
            TimelineDirector::releaseNativeDirector(8);
            unset($GLOBALS['timelineActions']);
        }

        public function testControlsAndReadOnlySnapshot(): void
        {
            $director = new TimelineDirector(new GameObject('Intro'), 7, 'TimelineDirector');
            $director->play();
            $director->pause();
            $director->seek(3.75);
            $director->seek(0.0);
            $director->skip();
            $director->stop();
            self::assertSame([
                [7, 'play'], [7, 'pause'], [7, 'seek', 3.75], [7, 'seek', 0.0], [7, 'skip'], [7, 'stop'],
            ], $GLOBALS['timelineActions']);
            self::assertSame(1.5, $director->time);
            self::assertSame(5.25, $director->duration);
            self::assertSame(TimelineState::Playing, $director->state);
        }

        public function testInvalidTimesFailBeforeNativeDispatch(): void
        {
            $director = new TimelineDirector(new GameObject('Intro'), 7, 'TimelineDirector');
            foreach ([-0.01, INF, -INF, NAN] as $seconds) {
                try {
                    $director->seek($seconds);
                    self::fail('Expected an invalid time to be rejected.');
                } catch (ValueError $error) {
                    self::assertStringContainsString('TimelineDirector::seek()', $error->getMessage());
                    self::assertStringContainsString('$seconds', $error->getMessage());
                }
            }
            self::assertArrayNotHasKey('timelineActions', $GLOBALS);
        }

        public function testDifferentWrappersObserveTheSameNativeLifetime(): void
        {
            $owner = new GameObject('Intro');
            $first = new TimelineDirector($owner, 7, 'TimelineDirector');
            $second = new TimelineDirector($owner, 7, 'TimelineDirector');
            $other = new TimelineDirector($owner, 8, 'TimelineDirector');
            $count = 0;
            $first->onFinished->add(static function () use (&$count): void {
                ++$count;
            });
            self::assertSame($first->onFinished, $second->onFinished);
            self::assertNotSame($other->onFinished, $second->onFinished);
            self::assertSame([[7, 'watch'], [8, 'watch']], $GLOBALS['timelineActions']);
            unset($first);
            TimelineDirector::dispatchFinished(8);
            TimelineDirector::dispatchFinished(7);
            $signal = $second->onFinished;
            TimelineDirector::releaseNativeDirector(7);
            TimelineDirector::dispatchFinished(7);
            self::assertSame(1, $count);
            self::assertFalse($signal->hasListeners());
        }
    }
}
