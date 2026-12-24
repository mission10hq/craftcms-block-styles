<?php

declare(strict_types=1);

namespace mission10\blockstyles\tests;

use CraftCms\Cms\Element\Validation\ElementRules;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Section\Data\Section;
use CraftCms\Cms\Section\Data\SectionSiteSettings;
use CraftCms\Cms\Section\Enums\SectionType;
use CraftCms\Cms\Support\Facades\Drafts;
use CraftCms\Cms\Support\Facades\Elements;
use CraftCms\Cms\Support\Facades\EntryTypes;
use CraftCms\Cms\Support\Facades\Sections;
use CraftCms\Cms\Support\Facades\Sites;
use Illuminate\Support\Facades\DB;

class SavedValueTest extends TestCase
{
    private function savePage(string $style): Entry
    {
        $page = $this->makeType('page', [$this->blocks]);
        $section = new Section(['name' => 'Pages', 'handle' => 'pages', 'type' => SectionType::Channel, 'entryTypes' => [$page]]);
        $section->setSiteSettings([new SectionSiteSettings(['siteId' => Sites::getPrimarySite()->id, 'hasUrls' => false])]);
        $this->assertTrue(Sections::saveSection($section));

        $entry = new Entry;
        $entry->sectionId = $section->id;
        $entry->typeId = $page->id;
        $entry->setFieldValues(['blocks' => ['new1' => ['type' => 'hero', 'fields' => ['style' => $style]]]]);
        $this->assertTrue(Elements::saveElement($entry), json_encode($entry->errors()->all()));

        return $entry;
    }

    public function test_values_are_stored_as_plain_strings_keyed_by_layout_element_like_craft_5(): void
    {
        $page = $this->savePage('four');
        $block = $page->blocks->one();

        $raw = json_decode((string) DB::table('elements_sites')->where('elementId', $block->id)->value('content'), true);

        $this->assertContains('four', $raw);
        $this->assertSame('four', $block->style);
        $this->assertIsString($block->style);
    }

    public function test_an_entry_saved_before_the_option_was_removed_can_still_be_saved(): void
    {
        $page = $this->savePage('four');
        config(['craft.block-styles.blocks.hero' => 2]);

        $block = Entry::find()->id($page->blocks->one()->id)->one();
        $this->assertSame('four', $block->style);
        $this->assertTrue(Elements::saveElement($block), json_encode($block->errors()->all()));
        $this->assertSame('four', Entry::find()->id($block->id)->one()->style);
    }

    public function test_a_value_that_is_neither_an_option_nor_already_saved_is_rejected(): void
    {
        $page = $this->savePage('four');
        $block = Entry::find()->id($page->blocks->one()->id)->one();

        $block->setFieldValue('style', '../../x');

        $this->assertFalse(Elements::saveElement($block));
        $this->assertSame(['Style is invalid.'], $block->errors()->get('style'));
    }

    public function test_a_value_autosaved_in_a_draft_is_still_rejected_when_the_draft_is_checked(): void
    {
        $page = $this->savePage('four');
        $published = $page->blocks->one();
        $draft = Drafts::createDraft($published, 1);
        $new = $this->block('hero');
        $new->setOwner(Drafts::createDraft($page, 1));

        foreach ([$draft, $new] as $block) {
            $block->setFieldValue('style', '../../x');
            $block->ruleset->useScenario(ElementRules::SCENARIO_ESSENTIALS);
            $this->assertTrue(Elements::saveElement($block), json_encode($block->errors()->all()));

            $saved = Entry::find()->id($block->id)->drafts(null)->status(null)->one();
            $this->assertSame('../../x', $saved->style);
            $this->assertFalse($saved->validate());
            $this->assertSame(['Style is invalid.'], $saved->errors()->get('style'));

            $saved->setPrimaryOwnerId($page->id);
            $saved->setOwnerId($page->id);
            $this->assertFalse($saved->validate());
        }
    }

    public function test_a_draft_of_a_page_keeps_a_removed_option_on_a_block_it_did_not_change(): void
    {
        $page = $this->savePage('four');
        $draft = Drafts::createDraft($page, 1);
        config(['craft.block-styles.blocks.hero' => 2]);

        $draft = Entry::find()->id($draft->id)->drafts()->status(null)->one();
        $block = $draft->blocks->one();

        $this->assertSame($page->blocks->one()->id, $block->id);
        $this->assertSame($draft->id, $block->getOwnerId());
        $this->assertTrue($block->validate(), json_encode($block->errors()->all()));

        $draft->setAuthorIds([1]);
        $draft->ruleset->useScenario(ElementRules::SCENARIO_LIVE);
        $this->assertTrue($draft->validate(), json_encode($draft->errors()->all()));
        $this->assertSame('four', Drafts::applyDraft($draft)->blocks->one()->style);
    }
}
