<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/NativeUiTestDoubles.php';

    lenga_ui_test_declare_setters('element', ['group']);
}

namespace Lenga\Engine\Tests\UI {
    use Lenga\Engine\UI\UIElement;
    use PHPUnit\Framework\TestCase;

    final class UIGroupTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_ui_test_state'] = ['nextId' => 80, 'elements' => [], 'calls' => [], 'created' => []];
            UIElement::releaseNativeElements([31, 32]);
        }

        private function makeElement(int $id, string $type, array $state = []): UIElement
        {
            $GLOBALS['lenga_ui_test_state']['elements'][$id] = ['id' => $id, 'type' => $type, 'name' => 'Panel'] + $state;

            return UIElement::fromNativeLookupData(['id' => $id, 'type' => $type, 'name' => 'Panel', 'canvasId' => 3]);
        }

        public function testAnElementWithoutGroupValuesReadsTheDefaults(): void
        {
            $panel = $this->makeElement(31, 'Image');

            self::assertSame(1.0, $panel->group->alpha);
            self::assertTrue($panel->group->interactable);
            self::assertTrue($panel->group->blocksRaycasts);
            self::assertSame(31, $panel->group->getElementId());
        }

        public function testGroupValuesReadTheEngineState(): void
        {
            $panel = $this->makeElement(31, 'Image', [
                'group' => ['alpha' => 0.25, 'interactable' => false, 'blocksRaycasts' => false],
            ]);

            self::assertSame(0.25, $panel->group->alpha);
            self::assertFalse($panel->group->interactable);
            self::assertFalse($panel->group->blocksRaycasts);
        }

        public function testSettingOneValueKeepsTheOthers(): void
        {
            $panel = $this->makeElement(31, 'Image', [
                'group' => ['alpha' => 0.25, 'interactable' => false, 'blocksRaycasts' => true],
            ]);

            $panel->group->alpha = 0.75;
            $panel->group->interactable = true;
            $panel->group->blocksRaycasts = false;

            self::assertSame([
                ['group', 31, 0.75, false, true],
                ['group', 31, 0.25, true, true],
                ['group', 31, 0.25, false, false],
            ], $GLOBALS['lenga_ui_test_state']['calls']);
        }

        public function testInteractableInHierarchyReadsTheEngineState(): void
        {
            $button = $this->makeElement(31, 'Button', ['interactable' => true, 'interactableInHierarchy' => false]);
            $label = $this->makeElement(32, 'Text');

            self::assertTrue($button->interactable);
            self::assertFalse($button->interactableInHierarchy);
            self::assertFalse($label->interactableInHierarchy);
        }
    }
}