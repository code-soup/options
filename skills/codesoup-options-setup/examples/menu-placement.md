# Menu Placement Examples

Configure where your options pages appear in the WordPress admin menu.

## Top-Level Menu (Default)

```php
use CodeSoup\Options\Manager;

Manager::create(
	'main_options',
	array(
		'menu' => array(
			'label'    => 'Main Options',
			'icon'     => 'dashicons-admin-settings',
			'position' => 50,
		),
	)
);
```

## Submenu Under Settings

```php
use CodeSoup\Options\Manager;

Manager::create(
	'site_settings',
	array(
		'menu' => array(
			'label'  => 'Site Settings',
			'parent' => 'options-general.php',
		),
	)
);
```

## Submenu Under Appearance

```php
use CodeSoup\Options\Manager;

Manager::create(
	'theme_options',
	array(
		'menu' => array(
			'label'  => 'Theme Options',
			'parent' => 'themes.php',
		),
	)
);
```

## Common Parent Menu Values

```php
'options-general.php'       // Settings
'tools.php'                 // Tools
'themes.php'                // Appearance
'plugins.php'               // Plugins
'users.php'                 // Users
'upload.php'                // Media
'edit.php'                  // Posts
'edit.php?post_type=page'   // Pages
'woocommerce'               // WooCommerce (if installed)
```

## Pages mode: sort, submenus, admin bar

In **pages mode** (default with ACF enabled), you can order pages, register **submenus** under the instance main menu, and opt in to **admin bar** links per page.

```php
use CodeSoup\Options\Manager;

$manager = Manager::create(
	'site_settings',
	array(
		'menu' => array(
			'label' => 'Site Settings',
			'sort'  => 'az', // or 'manual' with per-page sort_order
		),
	)
);

$manager->register_pages(
	array(
		array(
			'id'              => 'general',
			'title'           => 'General',
			'capability'      => 'manage_options',
			'show_in_submenu' => true,
			'admin_bar'       => true,
		),
	)
);

$manager->init();
```

Runnable example: `docs/examples/05-menu-submenu-sort-adminbar.php`. API: `docs/api.md` (`menu.sort`, page `show_in_submenu`, `sort_order`, `admin_bar`).

## Notes

- When `menu.parent` is set, `menu.icon` and `menu.position` are ignored
- User must have capability for at least one page to see the menu
- `show_in_submenu` only applies when `ui.mode` is `pages`
- Flat keys `menu_label` / `parent_menu` still work but are deprecated (see `docs/migration-v1.1.md`)
