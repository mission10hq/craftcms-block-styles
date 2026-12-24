# Release Notes for Block Styles

## 6.1.0 - 2026-12-24

6.0.0 was the initial port to Craft CMS 6. This release fixes and tests it.

- A "Style is…" condition rule now offers the styles of the block being edited (for example the four of `hero`), not only the config's `default`. When the layout can't be tied to one block it offers every configured style. A `default` that is a number no longer causes an error.
- An entry with no saved value matches a condition as its first option, which is what the dropdown shows.
- A saved value that is no longer in the config stays in the dropdown as "(no longer available)", with a warning, so saving the entry keeps it. Any other value that isn't one of the block's options is rejected when saving.
- The four fields can be shown in element index columns and cards, edited inline, and are searchable by label as well as value.
- Nested entries are found through any field that holds entries (Matrix, CKEditor), at any depth. The Neo-specific check is gone; Neo is untested on Craft 6.
- Starter config files are copied on install only, never when the site boots, and never when `config/craft` is read-only. To get them on a site where the plugin is already installed, run `php artisan vendor:publish --tag=block-styles`.
- Added a test suite (`composer test`), and corrected the README and development notes.

Upgrading from 6.0.0: nothing to do. Upgrading from Craft 5: move `config/block-styles.php`, `block-themes.php`, `block-patterns.php` and `block-backgrounds.php` into `config/craft/`. Saved values and field settings are unchanged.

- The Craft 6 version now lives in the main `craftcms-block-styles` repository, on the `release/6.x` branch. A site that used `craftcms-block-styles-craft6` changes that address in its `composer.json`, then updates. Nothing else is different.

## 6.0.0 - 2026-12-17

- Initial port to Craft CMS 6 and PHP 8.5. Runs without the Yii 2 adapter.

## 1.3.0

- Options are also read when the parent is a Neo block.

## 1.0.0

- Initial release
