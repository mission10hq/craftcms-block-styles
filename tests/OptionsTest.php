<?php

declare(strict_types=1);

namespace mission10\blockstyles\tests;

use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Ui\Controls\Choice;
use CraftCms\Cms\Field\FieldContext;
use mission10\blockstyles\fields\BlockStyle;

class OptionsTest extends TestCase
{
    private function values(array $options): array
    {
        return array_column($options, 'value');
    }

    private function optionValues(BlockStyle $field, ?Entry $entry, mixed $value = null): array
    {
        $control = $field->uiControl(new FieldContext('style', $value, $entry));
        $this->assertInstanceOf(Choice::class, $control);

        return $this->values($control->props($value)['options']);
    }

    public function test_numbers_become_spelled_out_options(): void
    {
        $this->assertSame(['one', 'two', 'three', 'four'], $this->optionValues($this->style, $this->block('hero')));
    }

    public function test_arrays_are_used_as_they_are(): void
    {
        $this->assertSame(['left', 'right'], $this->optionValues($this->style, $this->block('text')));
    }

    public function test_numbers_past_twenty_camel_case_like_craft_5(): void
    {
        config(['craft.block-styles.blocks.hero' => 22]);

        $values = $this->optionValues($this->style, $this->block('hero'));

        $this->assertSame('twentyOne', $values[20]);
        $this->assertSame('twentyTwo', $values[21]);
    }

    public function test_an_element_outside_a_nested_field_gets_the_default(): void
    {
        $this->assertSame(['one'], $this->optionValues($this->style, new Entry));
        $this->assertFalse($this->style->hasOptionsFor(new Entry));
    }

    public function test_style_is_hidden_below_two_options_and_theme_when_not_enabled(): void
    {
        config(['craft.block-styles.blocks.hero' => 1]);

        $this->assertFalse($this->style->hasOptionsFor($this->block('hero')));
        $this->assertTrue($this->theme->hasOptionsFor($this->block('hero')));
        $this->assertFalse($this->theme->hasOptionsFor($this->block('text')));
    }

    public function test_it_reads_the_config_with_no_options_without_failing(): void
    {
        config(['craft.block-styles' => null, 'craft.block-themes' => null]);

        $this->assertSame(['one', 'two'], $this->optionValues($this->style, $this->block('hero')));
        $this->assertFalse($this->theme->hasOptionsFor($this->block('hero')));
    }

    public function test_an_unsaved_value_shows_the_first_option(): void
    {
        $control = $this->style->uiControl(new FieldContext('style', null, $this->block('hero')));

        $this->assertSame('one', $control->props()['options'][0]['value']);
        $this->assertNull($this->style->normalizeValue(null, null));
        $this->assertNull($this->style->normalizeValue('', null));
    }

    public function test_a_value_no_longer_in_the_config_stays_selectable(): void
    {
        $values = $this->optionValues($this->style, $this->block('hero'), 'seven');

        $this->assertSame(['one', 'two', 'three', 'four', 'seven'], $values);
    }

    public function test_the_stale_value_warning_does_not_repeat_the_value(): void
    {
        $entry = $this->block('hero');
        $entry->setFieldValue('style', '<script>alert(1)</script>');

        $warning = $this->style->uiWarning($entry);

        $this->assertNotNull($warning);
        $this->assertStringNotContainsString('script', $warning);
        $this->assertNull($this->style->uiWarning($this->block('hero')));
    }

    public function test_values_are_strings(): void
    {
        $this->assertSame('four', $this->style->normalizeValue('four', null));
        $this->assertSame('1', $this->style->normalizeValue(1, null));
        $this->assertNull($this->style->normalizeValue(['x'], null));
    }

    public function test_search_keywords_and_preview_use_the_label_and_escape(): void
    {
        $entry = $this->block('text');

        $this->assertSame('left Left', $this->style->getSearchKeywords('left', $entry));
        $this->assertSame('Left', $this->style->getPreviewHtml('left', $entry));
        $this->assertSame('&lt;b&gt;', $this->style->getPreviewHtml('<b>', $entry));
        $this->assertSame('', $this->style->getPreviewHtml(null, $entry));
    }

    public function test_validation_rejects_unknown_values_but_keeps_options_and_empty(): void
    {
        $entry = $this->block('hero');
        $rule = $this->style->getElementRules($entry)[0];
        $failed = false;
        $fail = function () use (&$failed): void {
            $failed = true;
        };

        $rule('style', 'four', $fail);
        $rule('style', null, $fail);
        $this->assertFalse($failed);

        $rule('style', '../../etc', $fail);
        $this->assertTrue($failed);
    }
}
