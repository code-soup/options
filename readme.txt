=== CodeSoup Options ===
Contributors: codesoup
Tags: options, settings, custom post type, acf, metabox, admin
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.4.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Framework-agnostic WordPress options manager using custom post types with built-in ACF support.

== Description ==

CodeSoup Options stores site settings in custom post types instead of the `wp_options` table. It supports multiple instances, per-page capabilities, native metaboxes, and integrations such as Advanced Custom Fields.

**Features**

* Pages mode and tabbed admin UI
* Automatic capability management for administrators
* Built-in ACF integration (optional)
* Extensible integration layer for other field frameworks
* Per-page option to hide the save button (read-only pages)
* Pages mode submenus, A–Z or manual page sort, and optional admin bar shortcuts

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/codesoup-options`, or install via Composer in your theme/plugin.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Register pages and metaboxes from your theme or plugin using `CodeSoup\Options\Manager`.

See the [GitHub documentation](https://github.com/code-soup/codesoup-options) for configuration examples.

== Frequently Asked Questions ==

= Does this replace the Options API? =

No. It is an alternative storage model using custom post types for structured, capability-controlled option pages.

= Is ACF required? =

No. ACF integration is enabled by default but can be disabled in configuration.

== Changelog ==

= 1.4.0 =
* Pages mode per-page admin submenus (`show_in_submenu`)
* Menu page order: `menu.sort` `az` or `manual` with `sort_order`
* Per-page WordPress admin bar links (`admin_bar`)

= 1.3.2 =
* Fixed tabbed admin screen ID when menu parent slug does not match WordPress submenu registration

= 1.3.0 =
* Per-page `encrypt_at_rest` for native `post_content` encryption (`CSOPTv1` envelope, libsodium) via Manager save/get
* `Content_Cipher` utility and encryption-related hooks (see project documentation)
* Tabs mode save button fix when page configuration loads successfully
* Asset URL fixes for standalone, PHP-Scoper, and Composer vendor installs
* Plugin metadata and admin asset versions aligned with release (minimum PHP is 8.2; see project requirement)

= 1.2.2 =
* `hide_save_button` page configuration
* Screen ID fixes for admin pages

See [CHANGELOG.md](https://github.com/code-soup/codesoup-options/blob/master/CHANGELOG.md) for full history.

== Upgrade Notice ==

= 1.4.0 =
Adds optional admin submenus, page sort order, and admin bar links; defaults preserve previous menu behavior.

= 1.3.2 =
Fixes empty tabbed admin UI when the configured menu parent slug differs from the registered submenu parent.

= 1.3.0 =
Requires PHP 8.2. Recommended update for encryption support, tabbed UI save behavior, and asset loading in Composer or scoped installs.
