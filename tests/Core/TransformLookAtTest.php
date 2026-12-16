<?php

declare(strict_types=1);

namespace {
    // A stand-in for the engine's native lookAt: it records what the PHP API sends.
    function lenga_internal_transform_look_at_by_id(
        int $transformId,
        float $x,
        float $y,
        float $z,
        float $upX,
        float $upY,
        float $upZ,
    ): bool {
        $GLOBALS['lenga_look_at_test_calls'][] = [$transformId, $x, $y, $z, $upX, $upY, $upZ];

        return true;
    }
}

namespace Lenga\Engine\Tests\Core {
    use Lenga\Engine\Core\Quaternion;
    use Lenga\Engine\Core\Transform;
    use Lenga\Engine\Core\Vector3;
    use PHPUnit\Framework\TestCase;

    final class TransformLookAtTest extends TestCase
    {
        private const string OWN_POSITION_WARNING =
            "lookAt was given a target at the object's own position, so its rotation was left unchanged.";

        private string $logFile = '';
        private string|false $previousLog = false;
        private int $stubLogsBefore = 0;

        protected function setUp(): void
        {
            $GLOBALS['lenga_look_at_test_calls'] = [];
            $this->logFile = (string) tempnam(sys_get_temp_dir(), 'lenga-look-at-');
            $this->previousLog = ini_set('error_log', $this->logFile);
            $this->stubLogsBefore = count($GLOBALS['lenga_require_component_test_state']['logs'] ?? []);
        }

        protected function tearDown(): void
        {
            ini_set('error_log', $this->previousLog === false ? '' : $this->previousLog);
            @unlink($this->logFile);
        }

        public function testWorldUpTurnsTheTopInFallbackMode(): void
        {
            $transform = new Transform(localPosition: new Vector3(1.0, 2.0, 3.0));

            $transform->lookAt(new Vector3(-3.0, 2.0, 3.0), new Vector3(0.0, 0.0, 1.0));

            self::assertVector(new Vector3(-1.0, 0.0, 0.0), $transform->forward, 'faces the point');
            self::assertVector(new Vector3(0.0, 0.0, 1.0), $transform->up, 'top towards the world up');
        }

        public function testUpAlongTheLineOfSightTakesTheShortestTurnFromNegativeZ(): void
        {
            foreach (['straight above' => Vector3::up(), 'straight below' => Vector3::down()] as $where => $direction) {
                $transform = new Transform(localPosition: new Vector3(1.0, 2.0, 3.0));

                $transform->lookAt(Vector3::sum($transform->position, Vector3::scaleNew($direction, 5.0)));

                $expected = Quaternion::fromToRotation(Vector3::back(), $direction);
                self::assertEqualsWithDelta(0.0, Quaternion::angle($expected, $transform->rotation), 0.01, $where);
                self::assertVector($direction, $transform->forward, $where . ' faces the point');
                self::assertVector(new Vector3(0.0, 0.0, $direction->y), $transform->up, $where . ' pitches without turning');
                self::assertVector(Vector3::right(), $transform->right, $where . ' keeps its right on +X');
            }

            $zeroUp = Quaternion::lookRotation(Vector3::forward(), Vector3::zero());
            self::assertEqualsWithDelta(
                0.0,
                Quaternion::angle(Quaternion::fromToRotation(Vector3::back(), Vector3::forward()), $zeroUp),
                0.01,
                'a zero up gives the shortest turn from negative Z',
            );
        }

        public function testOwnPositionWarnsAndKeepsTheRotationInFallbackMode(): void
        {
            $transform = new Transform(localPosition: new Vector3(1.0, 2.0, 3.0), localEulerAngles: new Vector3(0.0, 40.0, 0.0));

            $rotation = $transform->rotation;
            $transform->lookAt(new Vector3(1.0, 2.0, 3.0));

            self::assertEqualsWithDelta(0.0, Quaternion::angle($rotation, $transform->rotation), 0.0001);
            self::assertStringContainsString('Warning: ' . self::OWN_POSITION_WARNING, $this->logged());
        }

        public function testNativeLookAtSendsTheWorldUp(): void
        {
            $transform = new Transform(nativeId: 9);

            $transform->lookAt(new Vector3(1.0, 2.0, 3.0));
            $transform->lookAt(new Vector3(4.0, 5.0, 6.0), new Vector3(1.0, 0.0, 0.0));

            self::assertSame(
                [
                    [9, 1.0, 2.0, 3.0, 0.0, 1.0, 0.0],
                    [9, 4.0, 5.0, 6.0, 1.0, 0.0, 0.0],
                ],
                $GLOBALS['lenga_look_at_test_calls'],
            );
        }

        private static function assertVector(Vector3 $expected, Vector3 $actual, string $message): void
        {
            self::assertEqualsWithDelta([$expected->x, $expected->y, $expected->z], [$actual->x, $actual->y, $actual->z], 0.0001, $message);
        }

        /**
         * What Debug wrote during the test: to PHP's error log outside the
         * runtime, or to the native debug_log another test in this suite
         * stands in for (RequireComponentTest).
         */
        private function logged(): string
        {
            $text = (string) file_get_contents($this->logFile);
            $stubLogs = array_slice($GLOBALS['lenga_require_component_test_state']['logs'] ?? [], $this->stubLogsBefore);
            foreach ($stubLogs as $entry) {
                $text .= ucfirst(($entry['level'] ?? '') === 'warn' ? 'warning' : (string) ($entry['level'] ?? ''))
                    . ': ' . ($entry['message'] ?? '') . "\n";
            }

            return $text;
        }
    }
}
