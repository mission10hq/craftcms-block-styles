<?php

declare(strict_types=1);

namespace mission10\blockstyles;

use CraftCms\Cms\Field\Exceptions\FieldNotFoundException;
use CraftCms\Cms\FieldLayout\Events\FieldLayoutComponentShowInFormResolving;
use CraftCms\Cms\FieldLayout\LayoutElements\CustomField;
use CraftCms\Cms\Plugin\Plugin;
use CraftCms\Cms\Support\File;
use Illuminate\Support\Facades\Event;
use mission10\blockstyles\fields\BlockBackground;
use mission10\blockstyles\fields\BlockOptionsField;
use mission10\blockstyles\fields\BlockPattern;
use mission10\blockstyles\fields\BlockStyle;
use mission10\blockstyles\fields\BlockTheme;
use Override;

class BlockStyles extends Plugin
{
    private const CONFIG_FILES = ['block-styles', 'block-themes', 'block-patterns', 'block-backgrounds'];

    protected array $fieldTypes = [
        BlockStyle::class,
        BlockTheme::class,
        BlockPattern::class,
        BlockBackground::class,
    ];

    public function boot(): void
    {
        $this->publishes($this->configFiles(), $this->handle);

        Event::listen(FieldLayoutComponentShowInFormResolving::class, $this->hideFieldsWithoutOptions(...));
    }

    /**
     * Copies the starter config files into the project, leaving any file that's already there.
     * Runs once, on install; `vendor:publish --tag=block-styles` does the same on demand.
     */
    #[Override]
    protected function afterInstall(): void
    {
        $directory = config_path('craft');

        if (! is_dir($directory) || ! is_writable($directory)) {
            return;
        }

        foreach ($this->configFiles() as $source => $destination) {
            if (! file_exists($destination)) {
                File::copy($source, $destination);
            }
        }
    }

    /** @return array<string, string> Starter file => where the project keeps it */
    private function configFiles(): array
    {
        $files = [];

        foreach (self::CONFIG_FILES as $name) {
            $files[dirname($this->getBasePath())."/config/$name.php"] = config_path("craft/$name.php");
        }

        return $files;
    }

    /**
     * A field's control can't decline to render, so a field with nothing to
     * choose from is taken out of the form before its control is asked for.
     */
    private function hideFieldsWithoutOptions(FieldLayoutComponentShowInFormResolving $event): void
    {
        if (! $event->fieldLayoutComponent instanceof CustomField) {
            return;
        }

        try {
            $field = $event->fieldLayoutComponent->getField();
        } catch (FieldNotFoundException) {
            return;
        }

        if ($field instanceof BlockOptionsField && ! $field->hasOptionsFor($event->element)) {
            $event->showInForm = false;
        }
    }
}
