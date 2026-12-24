<?php

declare(strict_types=1);

namespace mission10\blockstyles\fields;

use Override;

use function CraftCms\Cms\t;

class BlockPattern extends TogglableBlockOptionsField
{
    #[Override]
    public static function displayName(): string
    {
        return t('Block Pattern', category: 'block-styles');
    }

    #[Override]
    protected static function configName(): string
    {
        return 'block-patterns';
    }

    #[Override]
    protected static function optionsLabel(): string
    {
        return 'block patterns';
    }
}
