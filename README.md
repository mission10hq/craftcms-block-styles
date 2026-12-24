# Block Styles

Style, Theme, Pattern and Background dropdowns for the entries in Matrix (or CKEditor) fields, with their options set in config files.

## Requirements

This plugin requires Craft CMS 6 and PHP 8.5 or later. For Craft CMS 5, use version 1.x.

## Versions

| Craft | Plugin | Constraint | Branch |
| ----- | ------ | ---------- | ------ |
| 6     | 6.x    | `^6.1`     | `release/6.x` |
| 5     | 1.x    | `^1.3`     | `master` |

## Installation
Open your terminal and run the following commands:

```bash
# go to the project directory
cd /path/to/my-project

# tell Composer to load the plugin
composer require mission10/craftcms-block-styles

# tell Craft to install the plugin
php craft plugin:install block-styles
```

The config files are only copied on install, and only if `config/craft` is writable. To copy any that are missing later, run `php artisan vendor:publish --tag=block-styles`. If you've run `php artisan config:cache`, rebuild it after editing a config file.

Upgrading from Craft 5: move the four config files from `config/` into `config/craft/`.

## Use

This plugin provides four field types for the entries inside Matrix fields. Key each config by the handle of the field holding the entries, then the entry type's handle. This works for entries nested at any depth.

### Block Style Field

On install, a `block-styles.php` file is copied into `config/craft`.

Update this file with the example format to provide the dropdown options for your field.

By providing an integer, the dropdown will display an option for each option between 1 and your given integer. (e.g. if you input 3, the dropdown will show "one", "two" and "three" as options). Or you can provide an array of options per block, each with a label and value parameter.

Create a field in Craft settings and select the "Block Style" option and add it to your Matrix blocks.

**Config structure:**
```php
return [
    'default' => 2,  // Default: creates "One" and "Two" options

    'matrix-field-handle' => [
        'block-handle' => 3,  // Creates "One", "Two", "Three" options
        'another-block' => [
            ['label' => 'Left', 'value' => 'left'],
            ['label' => 'Right', 'value' => 'right'],
        ],
    ]
];
```

**Behavior:**
- Each block can have different style options
- The field is hidden if there are less than 2 options
- Options can be defined per block, per field, or globally

### Block Theme Field

On install, a `block-themes.php` file is copied into `config/craft`.

Block Themes work differently from Block Styles - themes are defined once globally, and you simply enable/disable them per block.

Create a field in Craft settings and select the "Block Theme" option and add it to your Matrix blocks.

**Config structure:**
```php
return [
    // Define themes once globally
    'default' => [
        ['label' => 'Light', 'value' => 'light'],
        ['label' => 'Dark', 'value' => 'dark'],
    ],

    // Enable themes per block with true/false
    'matrix-field-handle' => [
        'block-with-themes' => true,  // Shows all default themes
        // Other blocks are disabled by default
    ]
];
```

**Behavior:**
- Themes are defined once in the `default` array
- Per block, you only enable (true) or disable (omit/false)
- When enabled, ALL default themes are available
- The field is hidden if themes are not enabled for a block
- **Themes are disabled by default** - only show when explicitly set to `true`

### Block Pattern Field

On install, a `block-patterns.php` file is copied into `config/craft`.

Block Patterns work the same way as Block Themes - patterns are defined once globally, and you simply enable/disable them per block.

Create a field in Craft settings and select the "Block Pattern" option and add it to your Matrix blocks.

**Config structure:**
```php
return [
    // Define patterns once globally
    'default' => [
        ['label' => 'None', 'value' => 'none'],
        ['label' => 'Dots', 'value' => 'dots'],
        ['label' => 'Lines', 'value' => 'lines'],
        ['label' => 'Grid', 'value' => 'grid'],
    ],

    // Enable patterns per block with true/false
    'matrix-field-handle' => [
        'block-with-patterns' => true,  // Shows all default patterns
        // Other blocks are disabled by default
    ]
];
```

**Behavior:**
- Patterns are defined once in the `default` array
- Per block, you only enable (true) or disable (omit/false)
- When enabled, ALL default patterns are available
- The field is hidden if patterns are not enabled for a block
- **Patterns are disabled by default** - only show when explicitly set to `true`

### Block Background Field

On install, a `block-backgrounds.php` file is copied into `config/craft`.

Block Backgrounds work the same way as Block Themes - backgrounds are defined once globally, and you simply enable/disable them per block.

Create a field in Craft settings and select the "Block Background" option and add it to your Matrix blocks.

**Config structure:**
```php
return [
    // Define backgrounds once globally
    'default' => [
        ['label' => 'None', 'value' => 'none'],
        ['label' => 'White', 'value' => 'white'],
        ['label' => 'Gray', 'value' => 'gray'],
        ['label' => 'Primary', 'value' => 'primary'],
        ['label' => 'Secondary', 'value' => 'secondary'],
    ],

    // Enable backgrounds per block with true/false
    'matrix-field-handle' => [
        'block-with-backgrounds' => true,  // Shows all default backgrounds
        // Other blocks are disabled by default
    ]
];
```

**Behavior:**
- Backgrounds are defined once in the `default` array
- Per block, you only enable (true) or disable (omit/false)
- When enabled, ALL default backgrounds are available
- The field is hidden if backgrounds are not enabled for a block
- **Backgrounds are disabled by default** - only show when explicitly set to `true`

### Key Differences

| Feature | Block Style | Block Theme / Pattern / Background |
|---------|-------------|-------------|
| **Options per block** | Can be different for each block | Same options everywhere (from default) |
| **Configuration** | Define options per block | Define once, enable/disable per block |
| **Default behavior** | Shows 2 options (from default) | Hidden (disabled by default) |
| **Use case** | Blocks need different layout options | Consistent theming/styling across blocks | 


### Conditions

Each field can be used in a field layout's "Entry Condition" as "Style is…". In the layout of a block, the rule offers that block's own options. If the layout can't be tied to one block, it offers every configured option.

### In templates

The value is a plain string, or null if nothing has been saved. The editor shows the first option when nothing has been saved, so a template should do the same:

```twig
{{ (block.style ?? null) ?: 'one' }}
```

### Tests

```bash
composer install
composer test
```
