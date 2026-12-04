<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Attributes\HideInInspector;
use Lenga\Engine\Attributes\NonSerialized;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\SerializeField;
use Lenga\Engine\Attributes\SerializeReference;
use Lenga\Engine\Audio\AudioClip;
use Lenga\Engine\Audio\AudioMixer;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Interfaces\RendererInterface;
use Lenga\Engine\UI\Canvas;
use Lenga\Engine\UI\Text;
use Lenga\Engine\Internal\ScriptDescriptions;
use Lenga\Engine\Internal\SerializedProperties;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

enum SavedRuleMood: string
{
    case Calm = 'calm';
    case Angry = 'angry';
}

enum SavedRuleLane
{
    case Left;
    case Right;
}

abstract class SavedRuleBase extends Behaviour
{
    public float $baseSpeed = 1.5;

    #[SerializeField]
    protected int $baseLives = 3;

    #[SerializeField]
    private int $hiddenInBase = 0;
}

final class SavedRuleBehaviour extends SavedRuleBase
{
    public int $_speed = 1;

    #[Range(0, 10)]
    public float $speed = 2.0;

    #[SerializeField]
    private string $tag = 'enemy';

    #[HideInInspector]
    public string $lockId = 'gate-a';

    #[NonSerialized]
    public int $currentHealth = 0;

    public readonly int $seed;

    public static int $count = 0;

    private int $unmarked = 0;

    /** Worked out from other values: stores nothing. */
    public float $pace {
        get => $this->speed * 2.0;
    }

    /** A hook over a stored value: saved. */
    public int $score = 0 {
        set => max(0, $value);
    }

    public SavedRuleMood $mood = SavedRuleMood::Angry;

    public ?SavedRuleLane $lane = SavedRuleLane::Right;

    public function __construct()
    {
        $this->seed = 7;
    }
}

enum SavedRuleText: string
{
    case Valid = 'valid';
    case Binary = "\xff";
}

final class UnsupportedSceneDefaults
{
    #[Range(-INF, 10)]
    public float $nonFinite = INF;

    public string $binary = "\xff";

    public array $invalidArray = [NAN];

    public SavedRuleText $text = SavedRuleText::Binary;

    public ?string $validNull = null;
}

interface SavedRuleStrategy
{
}

final class SavedRuleSingleShot implements SavedRuleStrategy
{
    public int $rounds = 1;
}

final class SavedRuleTarget extends Behaviour
{
}

/** Properties of each type a scene can hold, and of types it can't. */
final class SavedRuleTypes extends Behaviour
{
    public $untyped = 1;

    public mixed $anything = null;

    public iterable $steps = [];

    public int|string $code = 0;

    public Vector3 $offset;

    public Color $tint;

    public ?AudioClip $clip = null;

    public ?AudioMixer $mixer = null;

    public ?GameObject $target = null;

    public ?Transform $pivot = null;

    public ?SavedRuleTarget $follow = null;

    public ?RendererInterface $renderer = null;

    public ?Canvas $hud = null;

    public ?Text $label = null;

    public SavedRuleMood $mood = SavedRuleMood::Calm;

    #[SerializeReference]
    public ?SavedRuleStrategy $savedStrategy = null;

    #[SerializeReference]
    public ?SavedRuleSingleShot $savedShot = null;

    /** Set by code: an interface without #[SerializeReference]. */
    #[HideInInspector]
    public SavedRuleStrategy $strategy {
        get => $this->strategy;
        set => $this->strategy = $value;
    }

    public ?SavedRuleSingleShot $plainObject = null;

    public ?object $anyObject = null;

    public int|SavedRuleSingleShot $mixedUnion = 0;

    public ?\Countable $countable = null;

    public (\Countable&\Iterator)|null $both = null;
}

/**
 * The one rule for which script properties a scene saves, and the
 * description the editor reads.
 */
final class SerializedPropertiesTest extends TestCase
{
    public function testTheRuleSavesStoredPublicAndSerializeFieldPropertiesOnly(): void
    {
        $described = SerializedProperties::describe(SavedRuleBehaviour::class);
        $names = array_column($described['properties'], 'name');

        self::assertSame(['baseSpeed', 'baseLives', 'speed', 'tag', 'lockId', 'score', 'mood', 'lane'], $names);
    }

    public function testTheDescriptionListsEachUnsavedPropertyWithItsReason(): void
    {
        $unsaved = array_column(SerializedProperties::describe(SavedRuleBehaviour::class)['unsaved'], 'reason', 'name');

        self::assertSame('it has #[NonSerialized]', $unsaved['currentHealth']);
        self::assertSame('it is readonly', $unsaved['seed']);
        self::assertSame('it is static', $unsaved['count']);
        self::assertSame('it is not public and has no #[SerializeField]', $unsaved['unmarked']);
        self::assertSame('it is worked out by its hooks and stores nothing', $unsaved['pace']);
        self::assertArrayNotHasKey('speed', $unsaved);
        // A base class's private property isn't the subclass's, saved or not.
        self::assertArrayNotHasKey('hiddenInBase', $unsaved);
    }

    public function testReservedPropertyNamesAreNeitherDescribedAsSavedNorApplied(): void
    {
        $description = SerializedProperties::describe(SavedRuleBehaviour::class);
        self::assertNotContains('_speed', array_column($description['properties'], 'name'));
        self::assertSame(
            'its name starts with an underscore reserved for scene data',
            array_column($description['unsaved'], 'reason', 'name')['_speed'],
        );

        $script = new SavedRuleBehaviour();
        new ReflectionMethod(Behaviour::class, 'internalApplyProperties')->invoke($script, [
            '_speed' => 9,
            'speed' => 4.5,
        ]);
        self::assertSame(1, $script->_speed);
        self::assertSame(4.5, $script->speed);
    }

    public function testAnEnumPropertyCarriesItsCasesAndDefaultAsASceneSavesThem(): void
    {
        $mood = $this->property('mood');
        self::assertSame('angry', $mood['default']);
        self::assertSame([
            'backed' => true,
            'cases' => [['name' => 'Calm', 'value' => 'calm'], ['name' => 'Angry', 'value' => 'angry']],
        ], $mood['enum']);

        $lane = $this->property('lane');
        self::assertSame('Right', $lane['default']);
        self::assertTrue($lane['nullable']);
        self::assertSame([
            'backed' => false,
            'cases' => [['name' => 'Left', 'value' => 'Left'], ['name' => 'Right', 'value' => 'Right']],
        ], $lane['enum']);
    }

    public function testTheEntryPointDescribesEachClassAsJson(): void
    {
        $json = ScriptDescriptions::describeJson(['\\' . SavedRuleBehaviour::class, 'Game\\NoSuchScript']);
        $descriptions = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        $described = $descriptions['\\' . SavedRuleBehaviour::class];
        self::assertSame(
            ['baseSpeed', 'baseLives', 'speed', 'tag', 'lockId', 'score', 'mood', 'lane'],
            array_column($described['properties'], 'name'),
        );
        self::assertContains('pace', array_column($described['unsaved'], 'name'));
        self::assertSame(
            ['error' => "No class Game\\NoSuchScript is declared, or the project's autoloader can't find it."],
            $descriptions['Game\\NoSuchScript'],
        );
        // A float default stays a float, so a type check reads it as one.
        self::assertStringContainsString('"default":2.0', $json);
    }

    public function testTheEntryPointLoadsAClassThroughTheAutoloader(): void
    {
        $asked = [];
        $loader = static function (string $className) use (&$asked): void {
            $asked[] = $className;
            if ($className === 'DescribeFixture\\Autoloaded') {
                eval('namespace DescribeFixture; final class Autoloaded { public int $lives = 3; }');
            }
        };
        spl_autoload_register($loader);
        try {
            $descriptions = json_decode(
                ScriptDescriptions::describeJson(['DescribeFixture\\Autoloaded']),
                true,
                flags: JSON_THROW_ON_ERROR,
            );
        } finally {
            spl_autoload_unregister($loader);
        }

        self::assertSame(['DescribeFixture\\Autoloaded'], $asked);
        self::assertSame(3, $descriptions['DescribeFixture\\Autoloaded']['properties'][0]['default']);
    }

    public function testUnrepresentableValuesAreOmittedWithoutBreakingTheClassBatch(): void
    {
        $descriptions = json_decode(
            ScriptDescriptions::describeJson([UnsupportedSceneDefaults::class, SavedRuleBehaviour::class]),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $properties = array_column($descriptions[UnsupportedSceneDefaults::class]['properties'], null, 'name');

        foreach (['nonFinite', 'binary', 'invalidArray', 'text'] as $name) {
            self::assertArrayNotHasKey('default', $properties[$name]);
        }
        self::assertSame([['name' => Range::class, 'arguments' => [1 => 10]]], $properties['nonFinite']['attributes']);
        self::assertSame([['name' => 'Valid', 'value' => 'valid']], $properties['text']['enum']['cases']);
        self::assertArrayHasKey('default', $properties['validNull']);
        self::assertNull($properties['validNull']['default']);
        self::assertArrayHasKey('properties', $descriptions[SavedRuleBehaviour::class]);
    }

    public function testAClassThatFailsToLoadIsReportedWithTheReason(): void
    {
        $loader = static function (string $className): void {
            if ($className === 'DescribeFixture\\Broken') {
                throw new \RuntimeException('the script has a syntax error');
            }
        };
        spl_autoload_register($loader);
        try {
            $descriptions = json_decode(
                ScriptDescriptions::describeJson(['DescribeFixture\\Broken']),
                true,
                flags: JSON_THROW_ON_ERROR,
            );
        } finally {
            spl_autoload_unregister($loader);
        }

        self::assertSame(
            ['error' => 'DescribeFixture\\Broken can\'t be loaded: the script has a syntax error'],
            $descriptions['DescribeFixture\\Broken'],
        );
    }

    public function testHideInInspectorKeepsAPropertySaved(): void
    {
        $lockId = $this->property('lockId');

        self::assertSame('gate-a', $lockId['default']);
        self::assertContains(HideInInspector::class, array_column($lockId['attributes'], 'name'));
    }

    public function testADescribedPropertyCarriesItsTypeDefaultAndAttributeArguments(): void
    {
        $speed = $this->property('speed');

        self::assertSame('float', $speed['type']);
        self::assertSame(['float'], $speed['typeNames']);
        self::assertFalse($speed['nullable']);
        self::assertSame(2.0, $speed['default']);
        self::assertSame([['name' => Range::class, 'arguments' => [0, 10]]], $speed['attributes']);
        self::assertSame(SavedRuleBehaviour::class, $speed['declaringClass']);
        self::assertSame(SavedRuleBase::class, $this->property('baseLives')['declaringClass']);
    }

    public function testEachUnsavedPropertySaysWhy(): void
    {
        $reflection = new \ReflectionClass(SavedRuleBehaviour::class);

        self::assertSame('it is worked out by its hooks and stores nothing',
            SerializedProperties::whyNotSaved($reflection->getProperty('pace')));
        self::assertSame('it is readonly', SerializedProperties::whyNotSaved($reflection->getProperty('seed')));
        self::assertSame('it is static', SerializedProperties::whyNotSaved($reflection->getProperty('count')));
        self::assertSame('it has #[NonSerialized]',
            SerializedProperties::whyNotSaved($reflection->getProperty('currentHealth')));
        self::assertSame('it is not public and has no #[SerializeField]',
            SerializedProperties::whyNotSaved($reflection->getProperty('unmarked')));
        self::assertNull(SerializedProperties::whyNotSaved($reflection->getProperty('score')));
    }

    public function testASceneSavesOnlyPropertiesOfATypeItCanHold(): void
    {
        $described = SerializedProperties::describe(SavedRuleTypes::class);

        self::assertSame([
            'untyped', 'anything', 'steps', 'code', 'offset', 'tint', 'clip', 'mixer', 'target', 'pivot',
            'follow', 'renderer', 'hud', 'label', 'mood', 'savedStrategy', 'savedShot',
        ], array_column($described['properties'], 'name'));

        $unsaved = array_column($described['unsaved'], 'reason', 'name');
        self::assertSame(
            'its type, ' . SavedRuleStrategy::class . ', is not one a scene can hold '
            . '(an object it saves needs #[SerializeReference])',
            $unsaved['strategy'],
        );
        foreach (['plainObject', 'anyObject', 'mixedUnion', 'countable', 'both'] as $name) {
            self::assertArrayHasKey($name, $unsaved);
            self::assertStringStartsWith('its type, ', $unsaved[$name]);
        }
    }

    public function testHideInInspectorDoesNotDecideWhetherATypeIsSaved(): void
    {
        $reflection = new \ReflectionClass(SavedRuleTypes::class);

        self::assertNotNull(SerializedProperties::whyNotSaved($reflection->getProperty('strategy')));
        self::assertNotNull(SerializedProperties::whyNotSaved($reflection->getProperty('plainObject')));
        self::assertNull(SerializedProperties::whyNotSaved($reflection->getProperty('savedStrategy')));
        self::assertNull(SerializedProperties::whyNotSaved(
            new \ReflectionClass(SavedRuleBehaviour::class)->getProperty('lockId'),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function property(string $name): array
    {
        foreach (SerializedProperties::describe(SavedRuleBehaviour::class)['properties'] as $entry) {
            if ($entry['name'] === $name) {
                return $entry;
            }
        }
        self::fail("{$name} is not described");
    }
}
