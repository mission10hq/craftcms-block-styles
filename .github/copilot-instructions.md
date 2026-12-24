# Block Styles

A Craft CMS 6 plugin (PHP 8.5) that adds four field types (Block Style, Theme, Pattern, Background) whose options come from `config/craft/block-*.php`.

- Keep field class names and namespaces: sites store them in project config.
- Values are plain strings, or null when unsaved. Don't change that.
- Options are read with `config('craft.…')`, so they must work after `config:cache`.
- Don't write files when the plugin boots. Copying starter config happens on install only.
- Never put stored values in warnings or other Markdown/HTML output without encoding them.
- `composer test` must pass.
