<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Attributes\NonSerialized;
use Lenga\Engine\Attributes\SerializeField;
use Lenga\Engine\Attributes\SerializeReference;
use Lenga\Engine\Audio\AudioSource;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Signal;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Internal\BehaviourBridge;
use LogicException;
use PHPUnit\Framework\TestCase;

final class FlightSettings
{
    #[SerializeReference]
    public ?FlightSettings $next = null;
    public ?Vector3 $offset = null;
    public ?Transform $anchor = null;
}

final class FlightCopyProbe extends Behaviour
{
    public ?GameObject $destination = null;
    public ?FlightCopyProbe $wing = null;
    public ?AudioSource $engine = null;
    public array $links = [];
    public ?int $count = 8;
    public int $unassigned;
    public int $speed = 2 {
        get => $this->speed + 1;
        set => $value * 2;
    }

    #[SerializeReference]
    public ?FlightSettings $settings = null;

    #[SerializeField]
    private int $limit = 1;
    private int $elapsed = 0;

    #[NonSerialized]
    public int $ticks = 0;
    public Signal $signal;

    public function advance(): void
    {
        $this->speed = 5;
        $this->count = null;
        $this->elapsed++;
        $this->limit++;
        $this->ticks++;
        $this->signal = new Signal();
    }

    public function state(): array
    {
        return [$this->limit, $this->elapsed, $this->ticks, isset($this->signal), isset($this->unassigned)];
    }
}

final class InstancePropertiesTest extends TestCase
{
    public function testCopiesCurrentBackingValuesWithoutCallingHooksOrTransferringRuntimeState(): void
    {
        $source = new FlightCopyProbe();
        $source->advance();
        $target = new FlightCopyProbe();
        BehaviourBridge::copyProperties([[$source, $target]], [], []);
        self::assertSame(11, $target->speed);
        self::assertNull($target->count);
        self::assertSame([2, 0, 0, false, false], $target->state());
        self::assertSame([2, 1, 1, true, false], $source->state());
    }

    public function testRemapsExactComponentsAndNestedLinksWithinOneHierarchy(): void
    {
        $source = new FlightCopyProbe();
        $target = new FlightCopyProbe();
        $wing = new FlightCopyProbe();
        $copyWing = new FlightCopyProbe();
        BehaviourBridge::attachComponentId($wing, 16);
        BehaviourBridge::attachComponentId($copyWing, 26);
        $owner = new GameObject('Wing', instanceId: 10);
        BehaviourBridge::attachGameObject($wing, $owner);
        BehaviourBridge::attachGameObject($copyWing, new GameObject('Wing copy', instanceId: 20));
        $outside = new GameObject('City', instanceId: 11);
        $external = new AudioSource($outside, 99);
        $source->wing = $wing;
        $source->destination = $owner;
        $source->engine = new AudioSource($owner, 15);
        $source->links = ['peer' => [$source->engine, new AudioSource($owner, 14)], 9 => $external,
            'city' => $outside, 'anchor' => $outside->transform];
        $settings = $source->settings = $wing->settings = new FlightSettings();
        $settings->next = $settings;
        $settings->anchor = $owner->transform;
        $settings->offset = new Vector3(3, 5, 7);

        BehaviourBridge::copyProperties([[$source, $target], [$wing, $copyWing]], [
            10 => ['id' => 20, 'transformId' => 21],
        ], [
            14 => ['id' => 24, 'type' => 'AudioSource'],
            15 => ['id' => 25, 'type' => 'AudioSource', 'gameObjectId' => 20, 'sceneComponentId' => 'right'],
            16 => $copyWing,
        ]);

        self::assertSame($copyWing, $target->wing);
        self::assertSame(20, $target->destination->getInstanceId());
        self::assertSame($target->destination, $target->engine->gameObject);
        self::assertSame(25, $target->engine->getInstanceId());
        self::assertSame('right', $target->engine->getSceneComponentId());
        self::assertSame($target->engine, $target->links['peer'][0]);
        self::assertSame(24, $target->links['peer'][1]->getInstanceId());
        self::assertSame($outside, $target->links['city']);
        self::assertSame($external, $target->links[9]);
        self::assertSame($outside->transform, $target->links['anchor']);
        self::assertSame($target->destination->transform, $target->settings->anchor);
        self::assertSame($target->settings, $copyWing->settings);
        self::assertSame($target->settings, $target->settings->next);
        self::assertNotSame($settings, $target->settings);
        $target->settings->offset->x = 42;
        self::assertSame(3.0, $settings->offset->x);
        self::assertSame(15, $source->engine->getInstanceId());
    }

    public function testLiveLinksKeepTheSelectedUnkeyedAudioSourceAcrossTwoCopies(): void
    {
        $source = new FlightCopyProbe();
        $owner = new GameObject('Engine', instanceId: 10);
        $source->links = [new AudioSource($owner, 14), new AudioSource($owner, 15)];
        $source->engine = $source->links[1];

        // Native handles can be allocated in a different order on each copy.
        foreach ([[10, 14, 15, 20, 25, 24], [20, 25, 24, 30, 34, 35]] as [$from, $a, $b, $to, $first, $second]) {
            $target = new FlightCopyProbe();
            BehaviourBridge::copyProperties([[$source, $target]], [$from => ['id' => $to]], [
                $a => ['id' => $first, 'type' => 'AudioSource', 'gameObjectId' => $to],
                $b => ['id' => $second, 'type' => 'AudioSource', 'gameObjectId' => $to],
            ]);

            self::assertSame($first, $target->links[0]->getInstanceId());
            self::assertSame($second, $target->engine->getInstanceId());
            self::assertSame($target->links[1], $target->engine);
            self::assertSame($to, $target->engine->gameObject->getInstanceId());
            self::assertNull($target->engine->getSceneComponentId());
            self::assertSame($b, $source->engine->getInstanceId());
            $source = $target;
        }
    }

    public function testMissingInternalComponentCannotLinkBackToTheSourceOrItsSibling(): void
    {
        $source = new FlightCopyProbe();
        $source->engine = new AudioSource(new GameObject('Wing', instanceId: 10), 15);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Incomplete copy of component 15 on GameObject 10');
        BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [
            10 => ['id' => 20],
        ], [
            14 => ['id' => 24, 'gameObjectId' => 20, 'type' => 'AudioSource'],
        ]);
    }

    public function testMissingOwnerCannotAttachANewWrapperToTheOriginal(): void
    {
        $source = new FlightCopyProbe();
        $source->engine = new AudioSource(new GameObject('Wing', instanceId: 10), 15);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Incomplete copy of component 15 on GameObject 10');
        BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [], [
            15 => ['id' => 25, 'gameObjectId' => 20, 'type' => 'AudioSource'],
        ]);
    }

    public function testNestedComponentCannotResolveToAnotherCopiedOwner(): void
    {
        $source = new FlightCopyProbe();
        $source->links = ['audio' => [new AudioSource(new GameObject('Wing', instanceId: 10), 15)]];
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Copied component 15 belongs to a different GameObject');
        BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [
            10 => ['id' => 20],
            11 => ['id' => 21],
        ], [
            15 => ['id' => 25, 'gameObjectId' => 21, 'type' => 'AudioSource'],
        ]);
    }

    public function testInternalObjectLinkRequiresADistinctLiveId(): void
    {
        $source = new FlightCopyProbe();
        $source->destination = new GameObject('Wing', instanceId: 10);
        foreach ([null, 0, 10, 11] as $id) {
            try {
                BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [
                    10 => ['id' => $id],
                    11 => ['id' => 21],
                ], []);
                self::fail('An internal link accepted a missing or original object ID.');
            } catch (LogicException $error) {
                self::assertSame('Invalid copy of GameObject 10.', $error->getMessage());
            }
        }
    }

    public function testCopiedAudioSourceCannotPlayAnOriginalComponentThroughANewOwner(): void
    {
        $source = new FlightCopyProbe();
        $source->engine = new AudioSource(new GameObject('Wing', instanceId: 10), 15);
        foreach ([null, 0, 15, 16] as $id) {
            try {
                BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [
                    10 => ['id' => 20],
                ], [
                    15 => ['id' => $id, 'gameObjectId' => 20, 'type' => 'AudioSource'],
                    16 => ['id' => 26, 'gameObjectId' => 20, 'type' => 'AudioSource'],
                ]);
                self::fail('A copied component needs its own ID even on the correct owner.');
            } catch (LogicException $error) {
                self::assertSame('Invalid copy of component 15.', $error->getMessage());
            }
        }
    }

    public function testCopiedScriptCannotKeepItsOriginalComponentIdOnANewOwner(): void
    {
        $source = new FlightCopyProbe();
        $source->wing = new FlightCopyProbe();
        $copy = new FlightCopyProbe();
        BehaviourBridge::attachGameObject($source->wing, new GameObject('Wing', instanceId: 10));
        BehaviourBridge::attachGameObject($copy, new GameObject('Wing copy', instanceId: 20));
        BehaviourBridge::attachComponentId($source->wing, 16);
        BehaviourBridge::attachComponentId($copy, 16);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Invalid copy of component 16.');
        BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [10 => ['id' => 20]], [16 => $copy]);
    }

    public function testAttachedScriptCannotPointBackToTheOriginalOwner(): void
    {
        $source = new FlightCopyProbe();
        $source->wing = new FlightCopyProbe();
        BehaviourBridge::attachComponentId($source->wing, 16);
        BehaviourBridge::attachGameObject($source->wing, new GameObject('Wing', instanceId: 10));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Copied component 16 belongs to a different GameObject');
        BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [
            10 => ['id' => 20],
        ], [16 => $source->wing]);
    }

    public function testCachedComponentCannotBeReusedForAnotherOwner(): void
    {
        $source = new FlightCopyProbe();
        $source->links = [
            new AudioSource(new GameObject('Left', instanceId: 10), 15),
            new AudioSource(new GameObject('Right', instanceId: 11), 15),
        ];

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Copied component 15 belongs to a different GameObject');
        BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [
            10 => ['id' => 20],
            11 => ['id' => 21],
        ], [
            15 => ['id' => 25, 'gameObjectId' => 20, 'type' => 'AudioSource'],
        ]);
    }

    public function testRejectsRecursiveArraysWithoutLooping(): void
    {
        $source = new FlightCopyProbe();
        $source->links[] = &$source->links;
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('recursive list');
        BehaviourBridge::copyProperties([[$source, new FlightCopyProbe()]], [], []);
    }
}
