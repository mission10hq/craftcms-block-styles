<?php

declare(strict_types=1);

namespace mission10\blockstyles\tests;

use CraftCms\Cms\Support\Facades\EntryTypes;

class ConditionTest extends TestCase
{
    private function uidOf(string $typeHandle, string $fieldHandle): string
    {
        return EntryTypes::getEntryTypeByHandle($typeHandle)->getFieldLayout()->getFieldByHandle($fieldHandle)->layoutElement->uid;
    }

    private function values(array $options): array
    {
        return array_column($options, 'value');
    }

    public function test_a_blocks_own_styles_are_offered_not_just_the_default(): void
    {
        $options = $this->style->getConditionOptions($this->uidOf('hero', 'style'));

        $this->assertSame(['one', 'two', 'three', 'four'], $this->values($options));
        $this->assertSame(['left', 'right'], $this->values($this->style->getConditionOptions($this->uidOf('text', 'style'))));
    }

    public function test_a_layout_that_cant_be_tied_to_a_block_offers_every_configured_style(): void
    {
        $all = $this->values($this->style->getConditionOptions('00000000-0000-4000-8000-000000000000'));

        $this->assertSame(['one', 'two', 'three', 'four', 'left', 'right'], $all);
        $this->assertSame($all, $this->values($this->style->getConditionOptions()));
    }

    public function test_a_default_that_is_a_number_does_not_fail(): void
    {
        config(['craft.block-styles' => ['default' => 3]]);

        $this->assertSame(['one', 'two', 'three'], $this->values($this->style->getConditionOptions()));
    }

    public function test_theme_offers_its_shared_list(): void
    {
        $this->assertSame(['light', 'dark'], $this->values($this->theme->getConditionOptions($this->uidOf('hero', 'theme'))));
    }

    public function test_every_field_type_uses_the_condition_rule(): void
    {
        $this->assertSame(\mission10\blockstyles\conditions\BlockStyleConditionRule::class, $this->style->getElementConditionRuleType());
    }
}
