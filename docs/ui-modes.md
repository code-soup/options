# UI Modes

## Pages Mode (Default)

Each page is a separate post editor. Works with ACF, CMB2, and other field frameworks.

### Setup

```php
$manager = Manager::create(
    'site_settings',
    array(
        'ui' => array(
            'mode' => 'pages',  // or omit (default)
        ),
    )
);
```

### Submenus and sort order

In pages mode, the main menu opens a list of all registered pages. You can also expose individual pages as **submenus** under that menu and control **sort order** for the list and menus.

```php
$manager = Manager::create(
    'site_settings',
    array(
        'menu' => array(
            'label' => 'Site Settings',
            'sort'  => 'az', // default; use 'manual' with per-page sort_order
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
        array(
            'id'         => 'footer',
            'title'      => 'Footer',
            'capability' => 'manage_options',
            'sort_order' => 5, // only when menu.sort is 'manual'
        ),
    )
);
```

See [API: Page Configuration](api.md#page-configuration) and [API: menu.sort](api.md#menusort---page-order-in-admin-ui).

## Tabs Mode

Single page with tabs. Native metaboxes only (no ACF/CMB2).

### Setup

```php
$manager = Manager::create(
    'site_settings',
    array(
        'ui' => array(
            'mode'         => 'tabs',
            'tab_position' => 'top',           // 'top' or 'left'
        ),
        'integrations' => array(
            'acf' => array( 'enabled' => false ),  // Must disable
        ),
    )
);
```

**Tab Position:**
- `'top'` (default) - Horizontal tabs above content
- `'left'` - Vertical tabs in left sidebar

Note: If any integration is enabled, the plugin uses Pages mode automatically.

See [Tabbed UI](tabbed-ui.md) for complete documentation.
