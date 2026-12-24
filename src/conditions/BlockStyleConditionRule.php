<?php

declare(strict_types=1);

namespace mission10\blockstyles\conditions;

use CraftCms\Cms\Condition\BaseMultiSelectConditionRule;
use CraftCms\Cms\Element\Conditions\Contracts\ElementConditionRuleInterface;
use CraftCms\Cms\Element\Conditions\Contracts\ElementQueryConditionRuleInterface;
use CraftCms\Cms\Element\Contracts\ElementInterface;
use CraftCms\Cms\Field\Conditions\Contracts\FieldConditionRuleInterface;
use CraftCms\Cms\Field\Conditions\FieldConditionRuleTrait;
use mission10\blockstyles\fields\BlockOptionsField;
use Override;

/**
 * Condition rule for the Block Style, Theme, Pattern and Background fields. They store one
 * string from a config-driven option set but don't extend Craft's options field, so Craft's own
 * rule can't be used for them. This takes its options from the field instead.
 */
class BlockStyleConditionRule extends BaseMultiSelectConditionRule implements ElementConditionRuleInterface, ElementQueryConditionRuleInterface, FieldConditionRuleInterface
{
    use FieldConditionRuleTrait {
        matchElement as private matchFieldElement;
    }

    #[Override]
    protected bool $includeEmptyOperators = true;

    private ?ElementInterface $matchedElement = null;

    #[Override]
    public function matchElement(ElementInterface $element): bool
    {
        $this->matchedElement = $element;

        try {
            return $this->matchFieldElement($element);
        } finally {
            $this->matchedElement = null;
        }
    }

    protected function options(): array
    {
        $field = $this->field();

        return $field instanceof BlockOptionsField ? $field->getConditionOptions($field->layoutElement->uid ?? null) : [];
    }

    protected function elementQueryParam(): string|array|null
    {
        return $this->paramValue();
    }

    /**
     * An entry that was never saved shows the field's first option, so that's the value it matches as.
     */
    protected function matchFieldValue(mixed $value): bool
    {
        $field = $this->field();

        if (($value === null || $value === '') && $this->matchedElement !== null && $field instanceof BlockOptionsField) {
            $value = $field->defaultValueFor($this->matchedElement);
        }

        return $this->matchValue($value);
    }
}
