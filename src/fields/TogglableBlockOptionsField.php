<?php

declare(strict_types=1);

namespace mission10\blockstyles\fields;

use Override;

/**
 * A field with one shared set of options, switched on per block with `true`.
 */
abstract class TogglableBlockOptionsField extends BlockOptionsField
{
    #[Override]
    protected function resolveOptions(array $config, ?string $fieldHandle, ?string $blockHandle): array
    {
        $enabled = $fieldHandle !== null && ($config[$fieldHandle][$blockHandle] ?? null) === true;

        return $enabled ? ($config['default'] ?? []) : [];
    }

    #[Override]
    protected function allOptions(array $config): array
    {
        return $config['default'] ?? [];
    }
}
