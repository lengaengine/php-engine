<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Attributes\FormerlySerializedAs;
use Lenga\Engine\Attributes\FormerlySerializedAsAttribute;
use Lenga\Engine\Attributes\HideInInspector;
use Lenga\Engine\Internal\SerializedProperties;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Internal\BehaviourBridge;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class SavedValueReportBehaviour extends Behaviour
{
    public int $lives = 3;

    public Color $tint;

    public static int $sharedCount = 0;

    /** Set by code: a scene can't hold an interface without #[SerializeReference]. */
    #[HideInInspector]
    public SavedValueReportStrategy $strategy {
        get => $this->strategy;
        set => $this->strategy = $value;
    }
}

/** A spawner whose `areaWidth` was renamed `spawnWidth`, and `rate` renamed `spawnRate` twice. */
final class SavedValueRenamedBehaviour extends Behaviour
{
    #[FormerlySerializedAs('areaWidth')]
    public float $spawnWidth = 10.0;

    #[FormerlySerializedAs('rate')]
    #[FormerlySerializedAsAttribute(oldName: 'perSecond')]
    public int $spawnRate = 1;

    /** Not saved: a former name on it gives it no saved value. */
    #[FormerlySerializedAs('cooldown')]
    public static int $cooldownCount = 0;
}

interface SavedValueReportStrategy
{
}

final class SavedValueReportBurst implements SavedValueReportStrategy
{
}

/**
 * A saved script value the script can't use is reported to the developer's
 * log, not skipped without a word.
 */
final class BehaviourSavedValueReportTest extends TestCase
{
    private string $logFile = '';
    private string|false $previousLog = false;
    private int $stubLogsBefore = 0;

    protected function setUp(): void
    {
        $this->logFile = tempnam(sys_get_temp_dir(), 'lenga-saved-values-');
        $this->previousLog = ini_set('error_log', $this->logFile);
        $this->stubLogsBefore = count($GLOBALS['lenga_require_component_test_state']['logs'] ?? []);
    }

    /**
     * What Debug wrote during the test: to PHP's error log outside the
     * runtime, or to the native debug_log a test in this suite stands in
     * for (RequireComponentTest).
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

    protected function tearDown(): void
    {
        ini_set('error_log', $this->previousLog === false ? '' : $this->previousLog);
        @unlink($this->logFile);
    }

    public function testAValueForAPropertyTheScriptDoesNotDeclareIsReported(): void
    {
        $behaviour = new SavedValueReportBehaviour();

        BehaviourBridge::applyProperties($behaviour, ['mainBGM' => 'Assets/Audio/Theme.ogg', 'lives' => 5]);

        self::assertSame(5, $behaviour->lives);
        $log = $this->logged();
        self::assertStringContainsString('Warning:', $log);
        self::assertStringContainsString('"mainBGM", which the script doesn\'t declare', $log);
    }

    public function testAValueThatDoesNotFitThePropertyIsAnErrorAndNotAssigned(): void
    {
        $behaviour = new SavedValueReportBehaviour();

        BehaviourBridge::applyProperties($behaviour, ['lives' => ['not', 'a', 'number']]);

        self::assertSame(3, $behaviour->lives);
        $log = $this->logged();
        self::assertStringContainsString('Error:', $log);
        self::assertStringContainsString('value for "lives" doesn\'t fit the property\'s type', $log);
    }

    public function testAValueForAStaticPropertyIsReportedAndNotUsed(): void
    {
        $behaviour = new SavedValueReportBehaviour();

        BehaviourBridge::applyProperties($behaviour, ['sharedCount' => 9]);

        self::assertSame(0, SavedValueReportBehaviour::$sharedCount);
        self::assertStringContainsString('"sharedCount", which a scene doesn\'t hold because it is static', $this->logged());
    }

    public function testAValueForAPropertyOfATypeASceneCannotHoldIsReportedAndNotUsed(): void
    {
        $behaviour = new SavedValueReportBehaviour();
        $strategy = new SavedValueReportBurst();
        $behaviour->strategy = $strategy;

        BehaviourBridge::applyProperties($behaviour, ['strategy' => null, 'lives' => 4]);

        self::assertSame($strategy, $behaviour->strategy);
        self::assertSame(4, $behaviour->lives);
        $log = $this->logged();
        self::assertStringContainsString(
            'Warning: ' . SavedValueReportBehaviour::class . ': the scene saves a value for "strategy", which a '
            . "scene doesn't hold because its type, " . SavedValueReportStrategy::class . ', is not one a scene can hold',
            $log,
        );
        self::assertStringNotContainsString('Error:', $log);
    }

    public function testAValueSavedUnderAFormerNameIsAppliedToTheRenamedProperty(): void
    {
        $behaviour = new SavedValueRenamedBehaviour();

        BehaviourBridge::applyProperties($behaviour, ['areaWidth' => 24.5, 'perSecond' => 6]);

        self::assertSame(24.5, $behaviour->spawnWidth);
        self::assertSame(6, $behaviour->spawnRate, 'the FormerlySerializedAsAttribute spelling, with a named argument');
        self::assertSame('', $this->logged());
    }

    public function testTheValueUnderTheCurrentNameWinsOverOneUnderAFormerName(): void
    {
        $behaviour = new SavedValueRenamedBehaviour();

        BehaviourBridge::applyProperties($behaviour, ['areaWidth' => 24.5, 'spawnWidth' => 12.0, 'rate' => 3, 'perSecond' => 6]);

        self::assertSame(12.0, $behaviour->spawnWidth);
        self::assertSame(3, $behaviour->spawnRate, 'the first former name the scene holds is used');
        self::assertSame('', $this->logged());
    }

    public function testANameThatIsNeitherDeclaredNorAFormerNameIsStillReported(): void
    {
        $behaviour = new SavedValueRenamedBehaviour();

        BehaviourBridge::applyProperties($behaviour, ['areaHeight' => 4.0, 'cooldown' => 2]);

        self::assertSame(10.0, $behaviour->spawnWidth);
        self::assertSame(0, SavedValueRenamedBehaviour::$cooldownCount);
        $log = $this->logged();
        self::assertStringContainsString('"areaHeight", which the script doesn\'t declare', $log);
        self::assertStringContainsString('"cooldown", which the script doesn\'t declare', $log);
    }

    public function testAFormerNameBelongsOnlyToASavedProperty(): void
    {
        $class = new ReflectionClass(SavedValueRenamedBehaviour::class);

        self::assertSame('spawnRate', SerializedProperties::propertyForFormerName($class, 'perSecond')?->getName());
        self::assertSame(['rate', 'perSecond'], SerializedProperties::formerNames($class->getProperty('spawnRate')));
        self::assertNull(SerializedProperties::propertyForFormerName($class, 'spawnWidth'), 'a current name is no former name');
        self::assertNull(SerializedProperties::propertyForFormerName($class, 'cooldown'), 'a static property takes no saved value');
        self::assertNull(SerializedProperties::propertyForFormerName($class, 'areaHeight'));
    }

    public function testAColourValueThatIsNotAColourIsAnError(): void
    {
        $behaviour = new SavedValueReportBehaviour();

        BehaviourBridge::applyProperties($behaviour, ['tint' => 'red']);

        self::assertSame(['r' => 0, 'g' => 0, 'b' => 0, 'a' => 255], $behaviour->tint->toRGBA());
        self::assertStringContainsString('value for "tint" isn\'t a colour', $this->logged());
    }
}
