<?php

declare(strict_types=1);

namespace mission10\blockstyles\fields;

use Override;

use function CraftCms\Cms\t;

class BlockTheme extends TogglableBlockOptionsField
{
    #[Override]
    public static function displayName(): string
    {
        return t('Block Theme', category: 'block-styles');
    }

    #[Override]
    protected static function configName(): string
    {
        return 'block-themes';
    }

    #[Override]
    protected static function optionsLabel(): string
    {
        return 'block themes';
    }
}
