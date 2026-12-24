<?php

declare(strict_types=1);

namespace mission10\blockstyles\tests;

use CraftCms\Cms\Support\Facades\Fields;
use Illuminate\Support\Facades\File;
use mission10\blockstyles\BlockStyles;
use mission10\blockstyles\fields\BlockBackground;
use mission10\blockstyles\fields\BlockPattern;
use mission10\blockstyles\fields\BlockStyle;
use mission10\blockstyles\fields\BlockTheme;

class PluginTest extends TestCase
{
    public function test_field_class_names_are_the_ones_craft_5_sites_store(): void
    {
        foreach (['BlockStyle', 'BlockTheme', 'BlockPattern', 'BlockBackground'] as $name) {
            $this->assertTrue(class_exists("mission10\\blockstyles\\fields\\$name"));
        }

        $types = Fields::getAllFieldTypes()->all();

        foreach ([BlockStyle::class, BlockTheme::class, BlockPattern::class, BlockBackground::class] as $class) {
            $this->assertContains($class, $types);
        }
    }

    public function test_install_copies_starter_config_once_and_never_overwrites(): void
    {
        $directory = config_path('craft');
        $files = array_map(fn (string $name): string => "$directory/block-$name.php", ['styles', 'themes', 'patterns', 'backgrounds']);
        $backup = [];
        File::ensureDirectoryExists($directory);

        foreach ($files as $file) {
            $backup[$file] = File::exists($file) ? File::get($file) : null;
            File::delete($file);
        }

        try {
            File::put($files[0], '<?php return ["mine" => true];');

            $afterInstall = new \ReflectionMethod(BlockStyles::class, 'afterInstall');
            $afterInstall->invoke(BlockStyles::getInstance());

            $this->assertStringContainsString('mine', File::get($files[0]));
            $this->assertFileExists($files[1]);
            $this->assertFileExists($files[2]);
            $this->assertFileExists($files[3]);
        } finally {
            foreach ($backup as $file => $contents) {
                $contents === null ? File::delete($file) : File::put($file, $contents);
            }
        }
    }

    public function test_booting_does_not_write_config_files(): void
    {
        $file = config_path('craft/block-styles.php');
        $existed = File::exists($file);
        File::delete($file);

        try {
            $this->refreshApplication();

            $this->assertFileDoesNotExist($file);
        } finally {
            if ($existed) {
                File::put($file, '<?php return [];');
            }
        }
    }

    public function test_install_on_a_read_only_config_directory_does_nothing_and_does_not_fail(): void
    {
        $directory = config_path('craft');
        $existed = is_dir($directory);
        File::ensureDirectoryExists($directory);
        $file = "$directory/block-styles.php";
        $had = File::exists($file);
        File::delete($file);
        chmod($directory, 0555);

        try {
            if (is_writable($directory)) {
                $this->markTestSkipped('Running as a user who can write to read-only directories.');
            }

            new \ReflectionMethod(BlockStyles::class, 'afterInstall')->invoke(BlockStyles::getInstance());

            $this->assertFileDoesNotExist($file);
        } finally {
            chmod($directory, 0755);
            $had && File::put($file, '<?php return [];');
        }
    }
}
