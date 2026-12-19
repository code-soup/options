# CodeSoup Options

**Version 1.4.0** - WordPress options manager using custom post types with built-in ACF integration.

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
- **Pages menu** - A–Z or manual sort, optional per-page admin submenus, optional admin bar links (pages mode)
- **At-rest encryption (native)** - Optional per-page `encrypt_at_rest` for native metabox / metabox-schema flows (see [API](docs/api.md))

## Requirements

- PHP >= 8.2
- WordPress >= 6.0
- Optional: ACF, CMB2, MetaBox.io, or Carbon Fields

## Installation

### Via Composer

```bash
composer require codesoup/options
```

Use Packagist, release tags, or the default **`master`** branch (runtime library tree). Development happens on **`develop`**.

### As WordPress Plugin

Use a **[release tag](https://github.com/code-soup/options/tags)** (recommended) or the slim **`master`** branch (runtime plugin tree after manual promote from `develop`). There is no automated deploy branch or CI release.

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

**Note:** You must create your own HTML fields in the template and implement a save handler using `Manager::save_options()`. See **[Native Metaboxes](docs/native.md)** for details.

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

**Note:** Create ACF field groups and assign them using the "CodeSoup Options" location rule (select your page ID, e.g., "general"). ACF handles saving automatically - no save_post hook needed. See **[ACF Integration](docs/acf.md)** for details.

## Pages menu: sort, submenus, admin bar

In **pages mode**, the main menu opens a list of registered pages. You can also expose individual pages as **submenus**, control **sort order**, and add **admin bar** shortcuts.

```php
use CodeSoup\Options\Manager;

$manager = Manager::create(
	'site_settings',
	array(
		'menu' => array(
			'label' => 'Site Settings',
			'sort'  => 'manual', // default: 'az' (sort by page title)
		),
	)
);

$manager->register_page(
	array(
		'id'              => 'general',
		'title'           => 'General',
		'capability'      => 'manage_options',
		'show_in_submenu' => true,  // pages mode: submenu under main options menu
		'admin_bar'       => true,  // top-level admin bar link when user has capability
		'sort_order'      => 10,    // used when menu.sort is 'manual' (lower first)
	)
);

$manager->init();
```

See **[UI modes](docs/ui-modes.md)**, **[API: page configuration](docs/api.md#page-configuration)**, and **[example 05](docs/examples/05-menu-submenu-sort-adminbar.php)**.

## Documentation

- **[Examples](docs/examples/)** - Working code examples
- **[Admin screen ID](docs/admin-screen-id.md)** - `menu.parent` vs WordPress `WP_Screen->id` (submenus and tabs)
- **[Tabbed UI](docs/tabbed-ui.md)** - Modern tabbed interface
- **[Native Metaboxes](docs/native.md)** - Using without any framework
- **[ACF Integration](docs/acf.md)** - Using with Advanced Custom Fields
- **[Custom Integrations](docs/custom-integrations.md)** - CMB2, MetaBox.io, Carbon Fields
- **[API Reference](docs/api.md)** - Complete method documentation
- **[Migration Guide](docs/migration.md)** - Migrating post_type, prefix, and capabilities

## Agent Skills

AI-optimized documentation for agents is available in the `skills/` directory. See **[skills/README.md](skills/README.md)** for installation and usage.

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

		// Menu configuration (see docs/admin-screen-id.md for parent vs screen ID)
		'menu'           => array(
			'label'    => 'Settings',
			'icon'     => 'dashicons-admin-settings',
			'position' => 50,
			'parent'   => null,
			'sort'     => 'az',          // 'az' (default) or 'manual' with per-page sort_order
		),

		// UI configuration
		'ui'             => array(
			'mode'          => 'pages',  // 'pages' or 'tabs' (see docs/tabbed-ui.md)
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

**Note:** The old flat configuration structure triggers deprecation warnings. See [Migration Guide](docs/migration-v1.1.md) to upgrade.

## License

GPL-3.0+

## Support

- **Issues:** [GitHub Issues](https://github.com/codesoup/options/issues)
- **Website:** [codesoup.co](https://www.codesoup.co)
