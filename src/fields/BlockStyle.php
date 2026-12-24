<?php

declare(strict_types=1);

namespace mission10\blockstyles\fields;

use NumberFormatter;
use Override;

use function CraftCms\Cms\t;

class BlockStyle extends BlockOptionsField
{
    protected const MINIMUM_OPTIONS = 2;

    private const DEFAULT_OPTION_COUNT = 2;

    #[Override]
    public static function displayName(): string
    {
        return t('Block Style', category: 'block-styles');
    }

    #[Override]
    protected static function configName(): string
    {
        return 'block-styles';
    }

    #[Override]
    protected static function optionsLabel(): string
    {
        return 'block styles';
    }

    #[Override]
    protected function resolveOptions(array $config, ?string $fieldHandle, ?string $blockHandle): array
    {
        $options = $config['default'] ?? self::DEFAULT_OPTION_COUNT;

        if ($fieldHandle !== null) {
            $options = $config[$fieldHandle][$blockHandle] ?? $config[$fieldHandle]['default'] ?? $options;
        }

        return $this->formatOptions($options);
    }

    /**
     * The default, then each field's default and each block's own: every shape the config allows.
     */
    #[Override]
    protected function allOptions(array $config): array
    {
        $options = $this->formatOptions($config['default'] ?? self::DEFAULT_OPTION_COUNT);

        foreach ($config as $key => $fields) {
            if ($key === 'default' || ! is_array($fields)) {
                continue;
            }

            foreach ($fields as $blockOptions) {
                $options = [...$options, ...$this->formatOptions($blockOptions)];
            }
        }

        return $options;
    }

    /**
     * Turns a number into that many spelled-out options: "One", "Two", and so on.
     *
     * @return array<int, array{label: string, value: string}>
     */
    private function formatOptions(mixed $options): array
    {
        if (is_array($options)) {
            return $options;
        }

        if (! is_int($options)) {
            return [];
        }

        $formatter = new NumberFormatter('en', NumberFormatter::SPELLOUT);
        $formatted = [];

        for ($i = 1; $i <= $options; $i++) {
            $word = strtolower($formatter->format($i));

            $formatted[] = [
                'label' => ucfirst($word),
                'value' => lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $word)))),
            ];
        }

        return $formatted;
    }
}
