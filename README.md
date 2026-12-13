# CodeSoup Options

**Version 1.3.0** - WordPress options manager using custom post types with built-in ACF integration.

Manage WordPress options using custom post types instead of the wp_options table. Includes built-in Advanced Custom Fields integration and can be extended to use with any field framework (CMB2, MetaBox.io, Carbon Fields) or native metaboxes.

![CodeSoup Options Preview](assets/media/codesoup-options-preview.png)

## Features

- **Tabbed UI** - Organize options in tabs with horizontal or vertical layouts
- **Automatic Capabilities** - Post type and custom page capabilities automatically added to administrator role
- **Revision History** - Track changes over time
- **Post Locking** - Prevent concurrent edits
- **Better Organization** - Multiple option pages with capability control
- **Built-in ACF Integration** - Works out of the box with Advanced Custom Fields
- **CodeSoup Metabox Schema** - Designed to work with [CodeSoup Metabox Schema](https://github.com/code-soup/metabox-schema) for declarative form generation
- **Extensible** - Can be extended to use with CMB2, MetaBox.io, Carbon Fields, or native metaboxes
- **Two UI Modes** - Choose between traditional pages mode or tabbed interface
- **At-rest encryption (native)** - Optional per-page `encrypt_at_rest` for native metabox / metabox-schema flows (see [API on `develop`](https://github.com/code-soup/options/blob/develop/docs/api.md))

## Requirements

- PHP >= 8.4
- WordPress >= 6.0
- Optional: ACF, CMB2, MetaBox.io, or Carbon Fields

## Installation

### Via Composer

```bash
composer require codesoup/options
```

Use Packagist, release tags, or this `master` branch (runtime library tree).

### As WordPress Plugin

Clone or download the [`production`](https://github.com/code-soup/options/tree/production) branch (plugin files only). To rebuild `production` from source, use the [production deploy workflow](https://github.com/code-soup/options/blob/develop/.github/workflows/production-deploy.yml) on the **`develop`** branch.

1. Download and extract to `wp-content/plugins/codesoup-options`
2. Activate the plugin
3. Add configuration to your theme or plugin

## Quick Start

### Native Metaboxes (No Framework)

```php
use CodeSoup\Options\Manager;

$manager = Manager::create(
	'site_settings',
	array(
		'menu_label'   => 'Site Settings',
		'integrations' => array(
			'acf' => array( 'enabled' => false ),
		),
	)
);

$manager->register_page(
	array(
		'id'         => 'general',
		'title'      => 'General Settings',
		'capability' => 'manage_options',
	)
);

$manager->register_metabox(
	array(
		'page'  => 'general',
		'title' => 'Site Information',
		'path'  => __DIR__ . '/templates/site-info.php',
		'class' => 'site-info-metabox',
	)
);

$manager->init();

// Retrieve options
$options = Manager::get( 'site_settings' )->get_options( 'general' );
```

**Note:** You must create your own HTML fields in the template and implement a save handler using `Manager::save_options()`. See **[Native Metaboxes](https://github.com/code-soup/options/blob/develop/docs/native.md)** on `develop` for details.

### With ACF (Default)

```php
use CodeSoup\Options\Manager;

$manager = Manager::create( 'theme_settings' );

$manager->register_page(
	array(
		'id'          => 'general',
		'title'       => 'General',
		'capability'  => 'manage_options',
		'description' => 'General site settings and configuration',
	)
);

$manager->init();

// Retrieve options
$logo = Manager::get( 'theme_settings' )->get_option( 'general', 'site_logo' );
```

**Note:** Create ACF field groups and assign them using the "CodeSoup Options" location rule (select your page ID, e.g., "general"). ACF handles saving automatically - no save_post hook needed. See **[ACF Integration](https://github.com/code-soup/options/blob/develop/docs/acf.md)** on `develop` for details.

## Documentation

Full guides and examples live on the **[`develop` branch](https://github.com/code-soup/options/tree/develop/docs)**:

- [Examples](https://github.com/code-soup/options/tree/develop/docs/examples/)
- [Tabbed UI](https://github.com/code-soup/options/blob/develop/docs/tabbed-ui.md)
- [Native Metaboxes](https://github.com/code-soup/options/blob/develop/docs/native.md)
- [ACF Integration](https://github.com/code-soup/options/blob/develop/docs/acf.md)
- [Custom integrations](https://github.com/code-soup/options/blob/develop/docs/custom-integrations.md)
- [API reference](https://github.com/code-soup/options/blob/develop/docs/api.md)
- [Migration guide](https://github.com/code-soup/options/blob/develop/docs/migration.md)

## Configuration

```php
Manager::create(
	'instance_key',
	array(
		// Core settings
		'post_type'      => 'custom_options',
		'prefix'         => 'custom_',
		'revisions'      => true,
		'debug'          => false,

		// Menu configuration
		'menu'           => array(
			'label'    => 'Settings',
			'icon'     => 'dashicons-admin-settings',
			'position' => 50,
			'parent'   => null,
		),

		// UI configuration
		'ui'             => array(
			'mode'          => 'pages',  // 'pages' or 'tabs'
			'tab_position'  => 'top',    // 'top' or 'left' (tabs mode only)
			'templates_dir' => null,     // Custom templates directory path
		),

		// Assets configuration
		'assets'         => array(
			'disable_styles'  => false,  // Disable plugin styles
			'disable_scripts' => false,  // Disable plugin scripts
			'disable_branding' => false, // Disable CodeSoup branding header
		),

		// Integrations
		'integrations'   => array(
			'acf' => array(
				'enabled' => true,
				'class'   => 'CodeSoup\\Options\\Integrations\\ACF\\Init',
			),
		),
	)
);
```

**Note:** The old flat configuration structure triggers deprecation warnings. See the [v1.1 migration guide](https://github.com/code-soup/options/blob/develop/docs/migration-v1.1.md) on `develop`.

## Contributing

Tests, tooling, and pull requests use the **[`develop`](https://github.com/code-soup/options/tree/develop)** branch. This `master` branch is the runtime tree used for releases and Composer installs.

## License

GPL-3.0+

## Support

- **Issues:** [GitHub Issues](https://github.com/codesoup/options/issues)
- **Website:** [codesoup.co](https://www.codesoup.co)