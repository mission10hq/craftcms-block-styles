<?php

declare(strict_types=1);

namespace mission10\blockstyles\tests;

use CraftCms\Cms\Entry\Data\EntryType;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Field\Matrix;
use CraftCms\Cms\Field\PlainText;
use CraftCms\Cms\FieldLayout\LayoutElements\CustomField;
use CraftCms\Cms\Plugin\Testing\PluginTestCase;
use CraftCms\Cms\Support\Facades\EntryTypes;
use CraftCms\Cms\Support\Facades\Fields;
use mission10\blockstyles\fields\BlockStyle;
use mission10\blockstyles\fields\BlockTheme;

abstract class TestCase extends PluginTestCase
{
    protected const STYLES = [
        'default' => 1,
        'blocks' => [
            'hero' => 4,
            'text' => [['label' => 'Left', 'value' => 'left'], ['label' => 'Right', 'value' => 'right']],
        ],
        'inner' => ['inner' => 3],
    ];

    protected BlockStyle $style;

    protected BlockTheme $theme;

    protected Matrix $blocks;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'craft.block-styles' => self::STYLES,
            'craft.block-themes' => [
                'default' => [['label' => 'Light', 'value' => 'light'], ['label' => 'Dark', 'value' => 'dark']],
                'blocks' => ['hero' => true],
            ],
        ]);

        $this->style = $this->makeField(BlockStyle::class, 'Style', 'style');
        $this->theme = $this->makeField(BlockTheme::class, 'Theme', 'theme');
        $headline = $this->makeField(PlainText::class, 'Headline', 'headline');

        $hero = $this->makeType('hero', [$headline, $this->style, $this->theme]);
        $text = $this->makeType('text', [$this->style]);
        $this->blocks = $this->makeField(Matrix::class, 'Blocks', 'blocks', ['entryTypes' => [$hero->uid, $text->uid]]);
    }

    protected function makeField(string $class, string $name, string $handle, array $extra = []): mixed
    {
        $field = Fields::createField(['type' => $class, 'name' => $name, 'handle' => $handle, ...$extra]);
        $this->assertTrue(Fields::saveField($field));

        return $field;
    }

    protected function makeType(string $handle, array $fields): EntryType
    {
        $type = new EntryType(['name' => ucfirst($handle), 'handle' => $handle, 'hasTitleField' => false]);
        $type->setFieldLayout(Fields::createLayout(['tabs' => [['name' => 'Content', 'elements' => array_map(
            fn ($field): array => ['type' => CustomField::class, 'fieldUid' => $field->uid],
            $fields,
        )]]]));
        $this->assertTrue(EntryTypes::saveEntryType($type));

        return $type;
    }

    /** A block that sits in the Matrix field, as an entry in the editor would. */
    protected function block(string $typeHandle): Entry
    {
        $entry = new Entry;
        $entry->fieldId = $this->blocks->id;
        $entry->typeId = EntryTypes::getEntryTypeByHandle($typeHandle)->id;

        return $entry;
    }
}
