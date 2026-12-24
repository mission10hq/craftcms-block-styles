<?php

declare(strict_types=1);

namespace mission10\blockstyles\fields;

use CraftCms\Cms\Database\Table;
use CraftCms\Cms\Element\Contracts\ElementInterface;
use CraftCms\Cms\Element\Contracts\NestedElementInterface;
use CraftCms\Cms\Entry\Data\EntryType;
use CraftCms\Cms\Field\Contracts\ElementContainerFieldInterface;
use CraftCms\Cms\Field\Contracts\InlineEditableFieldInterface;
use CraftCms\Cms\Field\Field;
use CraftCms\Cms\Field\FieldContext;
use CraftCms\Cms\Support\Facades\Elements;
use CraftCms\Cms\Support\Facades\EntryTypes;
use CraftCms\Cms\Support\Facades\Fields;
use CraftCms\Cms\Support\Html;
use CraftCms\Cms\Support\Json;
use CraftCms\Cms\Support\Query;
use CraftCms\Cms\Ui\Contracts\Control;
use CraftCms\Cms\Ui\Controls\Choice;
use CraftCms\Cms\Ui\Nodes\Callout;
use CraftCms\Cms\Ui\Ui;
use CraftCms\Cms\Ui\UiContext;
use Illuminate\Support\Facades\DB;
use mission10\blockstyles\conditions\BlockStyleConditionRule;
use Override;

use function CraftCms\Cms\t;

/**
 * A dropdown whose options come from a config file, keyed by the handle of the
 * field holding the nested entry (a Matrix field, say) and the entry type's handle.
 *
 * The value is stored and read as a plain string, or null when nothing has been saved.
 */
abstract class BlockOptionsField extends Field implements InlineEditableFieldInterface
{
    /** The fewest options worth showing a dropdown for. */
    protected const MINIMUM_OPTIONS = 1;

    /** The config file's name, without its extension. */
    abstract protected static function configName(): string;

    /** What the options are called in the field's settings. */
    abstract protected static function optionsLabel(): string;

    /**
     * @param  array<string, mixed>  $config
     * @param  string|null  $fieldHandle  Null when the element isn't nested in a field
     * @return array<int, array{label: string, value: string}>
     */
    abstract protected function resolveOptions(array $config, ?string $fieldHandle, ?string $blockHandle): array;

    /**
     * Every option the config offers anywhere.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, array{label: string, value: string}>
     */
    abstract protected function allOptions(array $config): array;

    #[Override]
    public static function phpType(): string
    {
        return 'string|null';
    }

    #[Override]
    public static function dbType(): string
    {
        return Query::TYPE_STRING;
    }

    #[Override]
    public static function icon(): string
    {
        return 'ballot-check';
    }

    #[Override]
    public function settingsUi(UiContext $context = new UiContext): Ui
    {
        return Ui::make([
            Callout::make(
                'block-options-config',
                t('Set {options} in `{file}`.', [
                    'options' => static::optionsLabel(),
                    'file' => 'config/craft/'.static::configName().'.php',
                ], 'block-styles'),
            )->variant('warning'),
        ]);
    }

    #[Override]
    public function normalizeValue(mixed $value, ?ElementInterface $element): ?string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * With no saved value the dropdown shows, and saving stores, the first option, as it always has.
     * A saved value that's no longer in the config stays selectable, so saving the entry keeps it.
     */
    #[Override]
    public function uiControl(FieldContext $context): Control
    {
        $options = $this->optionsFor($context->element);
        $value = $this->normalizeValue($context->value, $context->element);

        if ($value !== null && ! in_array($value, array_column($options, 'value'), true)) {
            $options[] = ['label' => $this->unavailableLabel($value), 'value' => $value];
        }

        return Choice::make($context->path)
            ->options($options)
            ->withoutPlaceholder()
            ->value($value ?? $options[0]['value'] ?? null);
    }

    #[Override]
    public function uiWarning(?ElementInterface $element = null): ?string
    {
        if ($element === null) {
            return null;
        }

        $value = $this->normalizeValue($element->getFieldValue($this->handle), $element);

        if ($value === null || $this->optionFor($value, $element) !== null) {
            return null;
        }

        // The stored value is left out: warnings are rendered as Markdown, and the dropdown already shows it.
        return t('The saved value is no longer one of the options in `{file}`.', [
            'file' => 'config/craft/'.static::configName().'.php',
        ], 'block-styles');
    }

    /**
     * A value must be one of the block's options, or the one already published, so an option
     * removed from the config doesn't stop an entry saving but nothing else gets in.
     *
     * @return list<\Closure>
     */
    #[Override]
    public function getElementRules(ElementInterface $element): array
    {
        return [
            function (string $attribute, mixed $value, \Closure $fail) use ($element): void {
                $value = $this->normalizeValue($value, $element);

                if ($value === null || $this->optionFor($value, $element) !== null || $value === $this->publishedValue($element)) {
                    return;
                }

                $fail(t('{attribute} is invalid.', ['attribute' => ':attribute']));
            },
        ];
    }

    #[Override]
    protected function searchKeywords(mixed $value, ElementInterface $element): string
    {
        $value = $this->normalizeValue($value, $element);

        if ($value === null) {
            return '';
        }

        return trim($value.' '.($this->optionFor($value, $element)['label'] ?? ''));
    }

    #[Override]
    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        $value = $this->normalizeValue($value, $element);

        if ($value === null) {
            return '';
        }

        return Html::encode($this->optionFor($value, $element)['label'] ?? $value);
    }

    #[Override]
    public function previewPlaceholderHtml(mixed $value, ?ElementInterface $element): string
    {
        return Html::encode($this->optionsFor($element)[0]['label'] ?? $this->getUiLabel());
    }

    #[Override]
    public function getElementConditionRuleType(): string
    {
        return BlockStyleConditionRule::class;
    }

    /**
     * The options a "field is..." condition can offer.
     *
     * With the UID of a layout element, those are the options of the block (entry type) that layout
     * belongs to. When the layout can't be tied to a block, they're every option the config offers.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function getConditionOptions(?string $layoutElementUid = null): array
    {
        $contexts = $layoutElementUid === null ? null : $this->contextsForLayoutElement($layoutElementUid);

        if ($contexts === null) {
            return $this->uniqueOptions($this->allOptions($this->config()));
        }

        $options = [];

        foreach ($contexts as [$fieldHandle, $blockHandle]) {
            $options = [...$options, ...$this->resolveOptions($this->config(), $fieldHandle, $blockHandle)];
        }

        return $this->uniqueOptions($options);
    }

    /**
     * The first option, which the dropdown shows when nothing has been saved.
     */
    public function defaultValueFor(ElementInterface $element): ?string
    {
        return $this->optionsFor($element)[0]['value'] ?? null;
    }

    public function hasOptionsFor(?ElementInterface $element): bool
    {
        return count($this->optionsFor($element)) >= static::MINIMUM_OPTIONS;
    }

    /** @return array<int, array{label: string, value: string}> */
    private function optionsFor(?ElementInterface $element): array
    {
        [$fieldHandle, $blockHandle] = $this->contextFor($element);

        return $this->uniqueOptions($this->resolveOptions($this->config(), $fieldHandle, $blockHandle));
    }

    /** @return array{label: string, value: string}|null */
    private function optionFor(string $value, ?ElementInterface $element): ?array
    {
        foreach ($this->optionsFor($element) as $option) {
            if ($option['value'] === $value) {
                return $option;
            }
        }

        return null;
    }

    /**
     * The handles of the field holding the element and of its entry type. This is any field that holds
     * nested entries, such as Matrix or CKEditor, and works at any depth, since an entry always knows
     * the one field it sits in.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function contextFor(?ElementInterface $element): array
    {
        $fieldId = $element->fieldId ?? null;
        $field = $fieldId ? Fields::getFieldById($fieldId) : null;

        if (! $field instanceof ElementContainerFieldInterface || ! method_exists($element, 'getType')) {
            return [null, null];
        }

        return [$field->handle, $element->getType()->handle];
    }

    /**
     * Where the entry type that owns a layout element is used: one pair per field that holds it, or
     * a single empty pair when no field does. Null when no entry type owns the element.
     *
     * @return list<array{0: string|null, 1: string|null}>|null
     */
    private function contextsForLayoutElement(string $layoutElementUid): ?array
    {
        $entryType = EntryTypes::getAllEntryTypes()->first(
            fn (EntryType $entryType): bool => $entryType->getFieldLayout()->getElementByUid($layoutElementUid) !== null,
        );

        if ($entryType === null) {
            return null;
        }

        $contexts = [];

        foreach (Fields::getAllFields() as $field) {
            if (! $field instanceof ElementContainerFieldInterface) {
                continue;
            }

            foreach ($field->getFieldLayoutProviders() as $provider) {
                if ($provider instanceof EntryType && $provider->id === $entryType->id) {
                    $contexts[] = [$field->handle, $entryType->handle];
                }
            }
        }

        return $contexts ?: [[null, null]];
    }

    /**
     * Drops anything that isn't a label and value, and repeated values.
     *
     * @param  array<mixed>  $options
     * @return array<int, array{label: string, value: string}>
     */
    private function uniqueOptions(array $options): array
    {
        $unique = [];

        foreach ($options as $option) {
            if (! is_array($option) || ! isset($option['value']) || ! is_scalar($option['value']) || (string) $option['value'] === '') {
                continue;
            }

            $value = (string) $option['value'];
            $unique[$value] ??= ['label' => (string) ($option['label'] ?? $value), 'value' => $value];
        }

        return array_values($unique);
    }

    /**
     * The value on the live element. A draft's own value doesn't count, because Craft
     * saves drafts without checking them.
     */
    private function publishedValue(ElementInterface $element): ?string
    {
        $id = $element->getCanonicalId();

        if (! $id || ! isset($this->layoutElement)) {
            return null;
        }

        // Loaded again, because a request can set the owners of the element being saved.
        $published = Elements::getElementById($id, $element::class, $element->siteId);

        if ($published === null || $this->belongsToDraft($published)) {
            return null;
        }

        $content = DB::table(Table::ELEMENTS_SITES)
            ->where('elementId', $id)
            ->where('siteId', $element->siteId)
            ->value('content');

        $decoded = Json::decodeIfJson($content);
        $saved = is_array($decoded) ? ($decoded[$this->layoutElement->uid] ?? null) : null;

        return $this->normalizeValue($saved, $element);
    }

    /**
     * Whether an element was made in a draft. A block a draft hasn't changed is shared with the
     * live page: its owner is the draft, but its primary owner is still the page.
     */
    private function belongsToDraft(ElementInterface $element): bool
    {
        if ($element->getIsDraft()) {
            return true;
        }

        $owner = $element instanceof NestedElementInterface ? $element->getPrimaryOwner() : null;

        return $owner !== null && $this->belongsToDraft($owner);
    }

    private function unavailableLabel(string $value): string
    {
        return t('{value} (no longer available)', ['value' => $value], 'block-styles');
    }

    /**
     * Read from Laravel's config repository, so it still works once `config:cache` has run.
     *
     * @return array<string, mixed>
     */
    protected function config(): array
    {
        $config = config('craft.'.static::configName());

        return is_array($config) ? $config : [];
    }
}
