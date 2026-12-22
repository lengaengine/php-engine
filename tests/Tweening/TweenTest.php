<?php

declare(strict_types=1);

namespace {
    // A stand-in for the engine's tween system: it records what the PHP API
    // asks for and answers the way the engine does.

    /**
     * @param array<string, int|string> $target
     * @param list<float> $to
     * @param array<string, mixed> $options
     */
    function lenga_internal_tween_create(array $target, array $to, float $duration, array $options): int
    {
        $state = &$GLOBALS['lenga_tween_test_state'];
        $id = ++$state['nextId'];
        $state['created'][$id] = compact('target', 'to', 'duration', 'options');
        $state['states'][$id] = 'Pending';

        return $id;
    }

    function lenga_internal_tween_sequence_create(): int
    {
        $state = &$GLOBALS['lenga_tween_test_state'];
        $id = ++$state['nextId'];
        $state['sequences'][$id] = ['steps' => [], 'callbacks' => 0, 'played' => null];
        $state['states'][$id] = 'Pending';

        return $id;
    }

    function lenga_internal_tween_sequence_append(int $sequenceId, int $tweenId, bool $join): bool
    {
        $state = &$GLOBALS['lenga_tween_test_state'];
        if (!isset($state['sequences'][$sequenceId], $state['created'][$tweenId])
            || ($state['created'][$tweenId]['options']['loops'] ?? 1) < 0
            || isset($state['joined'][$tweenId])) {
            return false;
        }
        $state['joined'][$tweenId] = true;
        $state['sequences'][$sequenceId]['steps'][] = [$join ? 'with' : 'then', $tweenId];

        return true;
    }

    function lenga_internal_tween_sequence_append_interval(int $sequenceId, float $seconds): bool
    {
        $state = &$GLOBALS['lenga_tween_test_state'];
        $state['sequences'][$sequenceId]['steps'][] = ['wait', $seconds];

        return true;
    }

    function lenga_internal_tween_sequence_append_callback(int $sequenceId): ?int
    {
        $state = &$GLOBALS['lenga_tween_test_state'];
        $state['sequences'][$sequenceId]['steps'][] = ['call', $state['sequences'][$sequenceId]['callbacks']];

        return $state['sequences'][$sequenceId]['callbacks']++;
    }

    /**
     * @param array<string, mixed> $options
     */
    function lenga_internal_tween_sequence_play(int $sequenceId, array $options): bool
    {
        $state = &$GLOBALS['lenga_tween_test_state'];
        $state['sequences'][$sequenceId]['played'] = $options;

        return true;
    }

    function lenga_internal_tween_pause(int $id): bool
    {
        return lenga_tween_test_control($id, 'Paused');
    }

    function lenga_internal_tween_resume(int $id): bool
    {
        return lenga_tween_test_control($id, 'Playing');
    }

    function lenga_internal_tween_cancel(int $id): bool
    {
        $GLOBALS['lenga_tween_test_state']['cancelled'][] = $id;

        return lenga_tween_test_control($id, 'Cancelled');
    }

    function lenga_internal_tween_complete(int $id): bool
    {
        return lenga_tween_test_control($id, 'Completed');
    }

    function lenga_internal_tween_state(int $id): ?string
    {
        return $GLOBALS['lenga_tween_test_state']['states'][$id] ?? null;
    }

    function lenga_internal_tween_get_time_scale(int $id): ?float
    {
        $state = $GLOBALS['lenga_tween_test_state'];

        return isset($state['states'][$id]) ? ($state['timeScales'][$id] ?? 1.0) : null;
    }

    function lenga_internal_tween_set_time_scale(int $id, float $scale): bool
    {
        $state = &$GLOBALS['lenga_tween_test_state'];
        if (!isset($state['states'][$id])) {
            return false;
        }
        $state['timeScales'][$id] = $scale;

        return true;
    }

    /**
     * @param array<string, int|string> $target
     */
    function lenga_internal_tween_cancel_all(array $target): int
    {
        $GLOBALS['lenga_tween_test_state']['cancelAll'][] = $target;

        return 0;
    }

    function lenga_internal_tween_group_control(string $group, string $action): int
    {
        $GLOBALS['lenga_tween_test_state']['groups'][] = [$group, $action];

        return 2;
    }

    function lenga_internal_scene_set_post_processing_override_weight(string $key, float $weight): bool
    {
        $GLOBALS['lenga_tween_test_state']['scene'][] = ['weight', $key, $weight];

        return $key === 'damage';
    }

    function lenga_internal_scene_get_post_processing_override_weight(string $key): ?float
    {
        return $key === 'damage' ? 0.25 : null;
    }

    function lenga_internal_skybox_set_exposure(float $exposure): bool
    {
        $GLOBALS['lenga_tween_test_state']['scene'][] = ['exposure', $exposure];

        return true;
    }

    function lenga_internal_skybox_clear_exposure(): bool
    {
        $GLOBALS['lenga_tween_test_state']['scene'][] = ['clearExposure'];

        return true;
    }

    function lenga_internal_skybox_get_exposure(): ?float
    {
        return 1.5;
    }

    function lenga_tween_test_control(int $id, string $newState): bool
    {
        $state = &$GLOBALS['lenga_tween_test_state'];
        if (!isset($state['states'][$id])) {
            return false;
        }
        $state['states'][$id] = $newState;

        return true;
    }

    if (!function_exists('lenga_internal_script_exception_report')) {
        function lenga_internal_script_exception_report(\Throwable $throwable, string $context): void
        {
            $GLOBALS['lenga_script_exception_reports'][] = [
                'class' => $throwable::class,
                'message' => $throwable->getMessage(),
                'context' => $context,
            ];
        }
    }
}

namespace Lenga\Engine\Tests\Tweening {
    use Lenga\Engine\Audio\AudioSource;
    use Lenga\Engine\Core\Behaviour;
    use Lenga\Engine\Core\Camera;
    use Lenga\Engine\Core\Color;
    use Lenga\Engine\Core\DirectionalLight;
    use Lenga\Engine\Core\GameObject;
    use Lenga\Engine\Core\MeshRenderer;
    use Lenga\Engine\Core\PointLight;
    use Lenga\Engine\Core\PointLight2D;
    use Lenga\Engine\Core\Quaternion;
    use Lenga\Engine\Core\Transform;
    use Lenga\Engine\Core\Vector2;
    use Lenga\Engine\Core\Vector3;
    use Lenga\Engine\Core\WaitForTween;
    use Lenga\Engine\Internal\BehaviourBridge;
    use Lenga\Engine\Internal\TweenDispatcher;
    use Lenga\Engine\Rendering\PostProcessing;
    use Lenga\Engine\Rendering\Skybox;
    use Lenga\Engine\Tweening\EasingFunction;
    use Lenga\Engine\UI\Text;
    use Lenga\Engine\Tweening\LoopMode;
    use Lenga\Engine\Tweening\Tween;
    use Lenga\Engine\Tweening\TweenHandle;
    use Lenga\Engine\Tweening\TweenOptions;
    use Lenga\Engine\Tweening\TweenState;
    use LogicException;
    use PHPUnit\Framework\TestCase;
    use RuntimeException;

    final class TweenCallbackOwner extends Behaviour
    {
        public int $completions = 0;
        public float $value = 0.0;

        public function startFade(): TweenHandle
        {
            return Tween::valueTo(
                0.0,
                1.0,
                0.5,
                fn (float $value) => $this->value = $value,
                TweenOptions::make()->onComplete(fn () => ++$this->completions),
            );
        }
    }

    final class TweenTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_tween_test_state'] = [
                'nextId' => 100,
                'created' => [],
                'states' => [],
                'sequences' => [],
                'joined' => [],
                'cancelled' => [],
                'cancelAll' => [],
                'timeScales' => [],
                'groups' => [],
                'scene' => [],
            ];
            $GLOBALS['lenga_script_exception_reports'] = [];
        }

        protected function tearDown(): void
        {
            // The engine releases every tween it created; do the same so no
            // callbacks of this test stay registered for the next one.
            $events = [];
            foreach (array_keys($this->state()['states']) as $id) {
                $events[] = [$id, TweenDispatcher::EVENT_RELEASE, [], 0, 'Cancelled'];
            }
            TweenDispatcher::dispatch($events);
            gc_collect_cycles();
        }

        public function testOptionsReachTheEngineAsOneSetOfSettings(): void
        {
            $handle = Tween::valueTo(
                2.0,
                8.0,
                1.5,
                static function (float $value): void {
                },
                TweenOptions::make()
                    ->delay(0.25)
                    ->ease(EasingFunction::EaseOutBack)
                    ->unscaled()
                    ->relative()
                    ->loop(3, LoopMode::PingPong)
                    ->replace()
                    ->group('hud')
                    ->onComplete(static function (): void {
                    }),
            );

            $created = $this->state()['created'][$handle->id];
            self::assertSame(['type' => 'value', 'dimensions' => 1], $created['target']);
            self::assertSame([8.0], $created['to']);
            self::assertSame(1.5, $created['duration']);
            self::assertSame([
                'delay' => 0.25,
                'easing' => 'EaseOutBack',
                'unscaled' => true,
                'loops' => 3,
                'loopMode' => 'PingPong',
                'events' => TweenDispatcher::EVENT_UPDATE | TweenDispatcher::EVENT_COMPLETE,
                'group' => 'hud',
                'speedBased' => false,
                'relative' => true,
                'replace' => true,
                'from' => [2.0],
            ], $created['options']);
        }

        public function testPitchAndTimeScaleTweensNameTheirTargets(): void
        {
            $pitch = Tween::audioPitchTo(new AudioSource(new GameObject('Radio', instanceId: 7), 9), 0.5, 1.0, from: 1.0);
            self::assertSame(9, $this->state()['created'][$pitch->id]['target']['id']);
            self::assertSame('audioSourcePitch', $this->state()['created'][$pitch->id]['target']['type']);
            self::assertSame([1.0], $this->state()['created'][$pitch->id]['options']['from']);

            $slowMotion = Tween::timeScaleTo(0.2, 0.1, TweenOptions::make()->speedBased());
            self::assertSame(['type' => 'timeScale'], $this->state()['created'][$slowMotion->id]['target']);
            self::assertTrue($this->state()['created'][$slowMotion->id]['options']['speedBased']);
            self::assertNull($this->state()['created'][$slowMotion->id]['options']['from']);
        }

        public function testGroupControlsReachTheEngine(): void
        {
            self::assertSame(2, Tween::pauseGroup('menu'));
            self::assertSame(2, Tween::resumeGroup('menu'));
            self::assertSame(2, Tween::cancelGroup('menu'));
            self::assertSame(2, Tween::completeGroup('decor'));
            self::assertSame(
                [['menu', 'pause'], ['menu', 'resume'], ['menu', 'cancel'], ['decor', 'complete']],
                $this->state()['groups'],
            );
        }

        public function testASpeedBasedSequenceIsRefused(): void
        {
            $sequence = Tween::sequence()->wait(1.0);

            $this->expectException(LogicException::class);
            $sequence->play(TweenOptions::make()->speedBased());
        }

        public function testRotationTweensSendQuaternionsAndLookAtSendsThePoint(): void
        {
            $transform = new Transform(nativeId: 5);
            $turn = Tween::rotateToQuaternion($transform, new Quaternion(0.0, 0.5, 0.0, 0.75), 1.0, from: Quaternion::identity());
            $created = $this->state()['created'][$turn->id];
            self::assertSame(['type' => 'transform', 'id' => 5, 'property' => 'worldRotation'], $created['target']);
            self::assertSame([0.0, 0.5, 0.0, 0.75], $created['to']);
            self::assertSame([0.0, 0.0, 0.0, 1.0], $created['options']['from']);

            $local = Tween::rotateLocalToQuaternion($transform, Quaternion::identity(), 1.0);
            self::assertSame('localRotation', $this->state()['created'][$local->id]['target']['property']);

            $face = Tween::lookAtTo($transform, new Vector3(1.0, 2.0, 3.0), 0.5);
            $created = $this->state()['created'][$face->id];
            self::assertSame('worldRotation', $created['target']['property']);
            self::assertSame([1.0, 2.0, 3.0], $created['to']);
            self::assertTrue($created['options']['lookAt']);
            self::assertNull($created['options']['lookAtUp']);

            $bank = Tween::lookAtTo($transform, new Vector3(1.0, 2.0, 3.0), 0.5, worldUp: new Vector3(1.0, 0.0, 0.0));
            self::assertSame([1.0, 0.0, 0.0], $this->state()['created'][$bank->id]['options']['lookAtUp']);
        }

        public function testLightCameraAndMaterialTweensNameTheirTargets(): void
        {
            $lamp = new PointLight(new GameObject('Lamp', instanceId: 3), 11);
            $glow = new PointLight2D(new GameObject('Glow', instanceId: 4), 12);
            $sun = new DirectionalLight(new GameObject('Sun', instanceId: 5), 13);
            $camera = new Camera(new GameObject('Camera', instanceId: 6), 14);
            $crate = new MeshRenderer(new GameObject('Crate', instanceId: 8), 15);

            $handles = [
                Tween::lightIntensityTo($lamp, 2.0, 1.0),
                Tween::lightColorTo($sun, ['r' => 255, 'g' => 128, 'b' => 0], 1.0),
                Tween::lightRangeTo($lamp, 4.0, 1.0),
                Tween::lightRadiusTo($glow, 6.0, 1.0, from: 2.0),
                Tween::cameraFieldOfViewTo($camera, 30.0, 1.0),
                Tween::cameraOrthographicSizeTo($camera, 3.0, 1.0),
                Tween::materialColorTo($crate, ['r' => 255, 'g' => 0, 'b' => 0], 0.2, slot: 2),
            ];
            $targets = array_map(fn (TweenHandle $handle) => $this->state()['created'][$handle->id]['target'], $handles);

            self::assertSame([
                ['type' => 'light', 'id' => 11, 'property' => 'intensity'],
                ['type' => 'light', 'id' => 13, 'property' => 'color'],
                ['type' => 'light', 'id' => 11, 'property' => 'range'],
                ['type' => 'light', 'id' => 12, 'property' => 'radius'],
                ['type' => 'camera', 'id' => 14, 'property' => 'fieldOfView'],
                ['type' => 'camera', 'id' => 14, 'property' => 'orthographicSize'],
                ['type' => 'materialColor', 'id' => 15, 'slot' => 2],
            ], $targets);
            self::assertSame([255.0, 128.0, 0.0, 255.0], $this->state()['created'][$handles[1]->id]['to']);
            self::assertSame([2.0], $this->state()['created'][$handles[3]->id]['options']['from']);

            Tween::cancelAll($lamp);
            Tween::cancelAll($camera);
            Tween::cancelAll($crate);
            self::assertSame([
                ['type' => 'light', 'id' => 11, 'property' => 'intensity'],
                ['type' => 'camera', 'id' => 14, 'property' => 'fieldOfView'],
                ['type' => 'materialColor', 'id' => 15, 'slot' => 0],
            ], $this->state()['cancelAll']);
        }

        public function testSceneSettingTweensAndTheirSetters(): void
        {
            $weight = Tween::postProcessingWeightTo('damage', 0.0, 0.4, from: 1.0);
            self::assertSame(['type' => 'postProcessingWeight', 'key' => 'damage'], $this->state()['created'][$weight->id]['target']);
            $dusk = Tween::skyboxExposureTo(0.3, 2.0);
            self::assertSame(['type' => 'skyboxExposure'], $this->state()['created'][$dusk->id]['target']);

            self::assertTrue(PostProcessing::setOverrideWeight('damage', 0.5));
            self::assertFalse(PostProcessing::setOverrideWeight('missing', 0.5));
            self::assertSame(0.25, PostProcessing::getOverrideWeight('damage'));
            self::assertNull(PostProcessing::getOverrideWeight('missing'));
            self::assertTrue(Skybox::setExposure(0.4));
            self::assertTrue(Skybox::clearExposure());
            self::assertSame(1.5, Skybox::getExposure());
            self::assertSame(
                [['weight', 'damage', 0.5], ['weight', 'missing', 0.5], ['exposure', 0.4], ['clearExposure']],
                $this->state()['scene'],
            );
        }

        public function testTextNumbersCarryTheirSeparators(): void
        {
            $text = new Text("Price", 21, 3);
            $price = Tween::uiTextNumberTo($text, 1234.5, 0.4, decimals: 9, suffix: " €", decimalSeparator: ",", thousandsSeparator: ".");
            self::assertSame([
                "decimals" => 6,
                "prefix" => "",
                "suffix" => " €",
                "decimalSeparator" => ",",
                "thousandsSeparator" => ".",
            ], array_intersect_key(
                $this->state()["created"][$price->id]["options"],
                array_flip(["decimals", "prefix", "suffix", "decimalSeparator", "thousandsSeparator"]),
            ));

            $score = Tween::uiTextNumberTo($text, 10.0, 0.4);
            self::assertSame(".", $this->state()["created"][$score->id]["options"]["decimalSeparator"]);
            self::assertSame("", $this->state()["created"][$score->id]["options"]["thousandsSeparator"]);
        }

        public function testGroupAlphaTweensFadeAnElementAndItsChildren(): void
        {
            $panel = new Text("Panel", 22, 3);
            $fade = Tween::uiGroupAlphaTo($panel, 0.0, 0.25, from: 1.0);
            $created = $this->state()["created"][$fade->id];

            self::assertSame(["type" => "uiElement", "id" => 22, "property" => "groupAlpha"], $created["target"]);
            self::assertSame([0.0], $created["to"]);
            self::assertSame(0.25, $created["duration"]);
        }

        public function testAReleasedHandleAnswersWithoutTheEngine(): void
        {
            $handle = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            });
            $handle->timeScale = 2.0;
            TweenDispatcher::dispatch([[$handle->id, TweenDispatcher::EVENT_RELEASE, [], 0, 'Cancelled']]);
            // The engine forgets a released tween; its ID could belong to nothing now.
            $GLOBALS['lenga_tween_test_state']['states'][$handle->id] = 'Playing';

            self::assertSame(TweenState::Cancelled, $handle->state);
            self::assertFalse($handle->pause());
            self::assertFalse($handle->resume());
            self::assertFalse($handle->cancel());
            self::assertFalse($handle->complete());
            self::assertSame(2.0, $handle->timeScale);
            self::assertSame([], $this->state()['cancelled']);
        }

        public function testLoopTreatsZeroAsOnePlayAndNegativeCountsAsForever(): void
        {
            self::assertSame(1, TweenOptions::make()->loop(0)->loops);
            self::assertSame(-1, TweenOptions::make()->loop(-7)->loops);
            self::assertSame(-1, TweenOptions::make()->loop()->loops);
            self::assertSame(LoopMode::Restart, TweenOptions::make()->loop()->loopMode);
        }

        public function testOptionsMethodsReturnCopies(): void
        {
            $base = TweenOptions::make();
            $looped = $base->loop(2);

            self::assertNotSame($base, $looped);
            self::assertSame(1, $base->loops);
            self::assertSame(2, $looped->loops);
        }

        public function testValueTweensHandTheirSetterTheValueType(): void
        {
            $received = [];
            $float = Tween::valueTo(0.0, 1.0, 1.0, function (float $value) use (&$received): void {
                $received[] = $value;
            });
            $vector = Tween::valueVector3To(Vector3::zero(), new Vector3(1.0, 2.0, 3.0), 1.0, function (Vector3 $value) use (&$received): void {
                $received[] = $value;
            });
            $color = Tween::valueColorTo(Color::white(), Color::red(), 1.0, function (Color $value) use (&$received): void {
                $received[] = $value;
            });
            $plane = Tween::valueVector2To(Vector2::zero(), new Vector2(4.0, 5.0), 1.0, function (Vector2 $value) use (&$received): void {
                $received[] = $value;
            });

            self::assertSame(['type' => 'value', 'dimensions' => 4], $this->state()['created'][$color->id]['target']);
            self::assertSame([1.0, 0.0, 0.0, 1.0], $this->state()['created'][$color->id]['to']);

            TweenDispatcher::dispatch([
                [$float->id, TweenDispatcher::EVENT_UPDATE, [0.5], 0, 'Pending'],
                [$vector->id, TweenDispatcher::EVENT_UPDATE, [0.5, 1.0, 1.5], 0, 'Pending'],
                [$color->id, TweenDispatcher::EVENT_UPDATE, [1.0, 0.5, 0.5, 1.0], 0, 'Pending'],
                [$plane->id, TweenDispatcher::EVENT_UPDATE, [2.0, 2.5], 0, 'Pending'],
            ]);

            self::assertSame(0.5, $received[0]);
            self::assertInstanceOf(Vector3::class, $received[1]);
            self::assertSame(1.5, $received[1]->z);
            self::assertInstanceOf(Color::class, $received[2]);
            self::assertSame(0.5, $received[2]->g);
            self::assertInstanceOf(Vector2::class, $received[3]);
            self::assertSame(2.5, $received[3]->y);
        }

        public function testCallbacksRunForTheirEventsInOrder(): void
        {
            $log = [];
            $handle = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            }, TweenOptions::make()
                ->onUpdate(function () use (&$log): void {
                    $log[] = 'update';
                })
                ->onLoopComplete(function () use (&$log): void {
                    $log[] = 'loop';
                })
                ->onComplete(function () use (&$log): void {
                    $log[] = 'complete';
                })
                ->onKill(function () use (&$log): void {
                    $log[] = 'kill';
                }));

            TweenDispatcher::dispatch([
                [$handle->id, TweenDispatcher::EVENT_UPDATE, [0.5], 0, 'Pending'],
                [$handle->id, TweenDispatcher::EVENT_LOOP_COMPLETE, [], 0, 'Pending'],
                [$handle->id, TweenDispatcher::EVENT_COMPLETE, [], 0, 'Pending'],
                [$handle->id, TweenDispatcher::EVENT_KILL, [], 0, 'Pending'],
            ]);

            self::assertSame(['update', 'loop', 'complete', 'kill'], $log);
        }

        public function testReleaseForgetsCallbacksAndKeepsTheOutcomeOnTheHandle(): void
        {
            $completions = 0;
            $handle = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            }, TweenOptions::make()->onComplete(function () use (&$completions): void {
                ++$completions;
            }));
            $before = TweenDispatcher::getRegisteredCount();

            $GLOBALS['lenga_tween_test_state']['states'][$handle->id] = 'Completed';
            TweenDispatcher::dispatch([
                [$handle->id, TweenDispatcher::EVENT_COMPLETE, [], 0, 'Pending'],
                [$handle->id, TweenDispatcher::EVENT_RELEASE, [], 0, 'Completed'],
            ]);
            unset($GLOBALS['lenga_tween_test_state']['states'][$handle->id]);

            self::assertSame(1, $completions);
            self::assertSame($before - 1, TweenDispatcher::getRegisteredCount());
            self::assertSame(TweenState::Completed, $handle->state);
            self::assertTrue($handle->isComplete);
            self::assertFalse($handle->isPlaying);
            self::assertTrue($handle->exists);

            TweenDispatcher::dispatch([[$handle->id, TweenDispatcher::EVENT_COMPLETE, [], 0, 'Pending']]);
            self::assertSame(1, $completions, 'A released tween runs no more callbacks.');
        }

        public function testACallbackThatThrowsIsReportedAndTheOthersStillRun(): void
        {
            $ran = false;
            $failing = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            }, TweenOptions::make()->onComplete(static function (): void {
                throw new RuntimeException('boom');
            }));
            $working = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            }, TweenOptions::make()->onComplete(function () use (&$ran): void {
                $ran = true;
            }));

            TweenDispatcher::dispatch([
                [$failing->id, TweenDispatcher::EVENT_COMPLETE, [], 0, 'Pending'],
                [$working->id, TweenDispatcher::EVENT_COMPLETE, [], 0, 'Pending'],
            ]);

            self::assertTrue($ran);
            self::assertSame('boom', $GLOBALS['lenga_script_exception_reports'][0]['message']);
            self::assertSame('Tween onComplete callback', $GLOBALS['lenga_script_exception_reports'][0]['context']);
        }

        public function testHandlePropertiesFollowTheEngine(): void
        {
            $handle = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            });

            self::assertSame(TweenState::Pending, $handle->state);
            self::assertTrue($handle->isPlaying);
            self::assertTrue($handle->pause());
            self::assertSame(TweenState::Paused, $handle->state);
            self::assertFalse($handle->isPlaying);
            self::assertTrue($handle->resume());
            self::assertTrue($handle->complete());
            self::assertTrue($handle->isComplete);

            $handle->timeScale = 2.5;
            self::assertSame(2.5, $handle->timeScale);
            $handle->timeScale = -1.0;
            self::assertSame(0.0, $handle->timeScale, 'A negative time scale holds the tween still.');
        }

        public function testAHandleToATweenThatCouldNotStartReportsNothing(): void
        {
            $handle = new TweenHandle(0);

            self::assertFalse($handle->exists);
            self::assertNull($handle->state);
            self::assertFalse($handle->isPlaying);
            self::assertFalse($handle->isComplete);
            self::assertFalse($handle->cancel());
            self::assertFalse($handle->wait()->keepWaiting());
        }

        public function testDeprecatedMethodsReadTheProperties(): void
        {
            $handle = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            });

            self::assertSame($handle->id, $handle->getId());
            self::assertSame($handle->isPlaying, $handle->isPlaying());
            self::assertSame($handle->isComplete, $handle->isComplete());
            self::assertSame($handle->exists, $handle->exists());
        }

        public function testWaitingEndsWhenTheTweenStopsPlaying(): void
        {
            $handle = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            });
            $wait = $handle->wait();

            self::assertInstanceOf(WaitForTween::class, $wait);
            self::assertTrue($wait->keepWaiting());
            $handle->cancel();
            self::assertFalse($wait->keepWaiting());
        }

        public function testSequencesHandTheEngineTheirStepsAndRunTheirCalls(): void
        {
            $calls = 0;
            $first = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            });
            $second = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            });
            $joined = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            });

            $handle = Tween::sequence()
                ->then($first)
                ->then($second)
                ->with($joined)
                ->wait(0.5)
                ->call(function () use (&$calls): void {
                    ++$calls;
                })
                ->play(TweenOptions::make()->loop(2));

            $sequence = $this->state()['sequences'][$handle->id];
            self::assertSame([
                ['then', $first->id],
                ['then', $second->id],
                ['with', $joined->id],
                ['wait', 0.5],
                ['call', 0],
            ], $sequence['steps']);
            self::assertSame(2, $sequence['played']['loops']);

            TweenDispatcher::dispatch([[$handle->id, TweenDispatcher::EVENT_CALL, [], 0, 'Pending']]);
            self::assertSame(1, $calls);
        }

        public function testASequenceRefusesTweensThatCannotJoin(): void
        {
            $endless = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            }, TweenOptions::make()->loop());

            $this->expectException(LogicException::class);
            Tween::sequence()->then($endless);
        }

        public function testASequenceTakesNoStepsOnceItPlays(): void
        {
            $sequence = Tween::sequence();
            $sequence->play();

            $this->expectException(LogicException::class);
            $sequence->wait(1.0);
        }

        public function testASequenceNobodyPlayedIsCancelled(): void
        {
            $sequence = Tween::sequence();
            $sequenceId = array_key_last($this->state()['sequences']);
            unset($sequence);

            self::assertContains($sequenceId, $this->state()['cancelled']);
        }

        public function testDestroyingABehaviourDropsItsCallbacksAndStopsItsValueTweens(): void
        {
            $owner = new TweenCallbackOwner();
            $handle = $owner->startFade();
            $kept = 0;
            $other = Tween::valueTo(0.0, 1.0, 1.0, static function (float $value): void {
            }, TweenOptions::make()->onComplete(function () use (&$kept): void {
                ++$kept;
            }));

            BehaviourBridge::invokeLifecycle($owner, 'onDestroy');

            self::assertContains($handle->id, $this->state()['cancelled'], 'A value tween feeding a destroyed behaviour stops.');
            TweenDispatcher::dispatch([
                [$handle->id, TweenDispatcher::EVENT_UPDATE, [0.5], 0, 'Pending'],
                [$handle->id, TweenDispatcher::EVENT_COMPLETE, [], 0, 'Pending'],
                [$other->id, TweenDispatcher::EVENT_COMPLETE, [], 0, 'Pending'],
            ]);
            self::assertSame(0.0, $owner->value);
            self::assertSame(0, $owner->completions);
            self::assertSame(1, $kept, 'Callbacks of other scripts keep running.');
        }

        /**
         * @return array<string, mixed>
         */
        private function state(): array
        {
            return $GLOBALS['lenga_tween_test_state'];
        }
    }
}
