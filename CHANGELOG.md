# Changelog

## [Unreleased]

## [1.4.0] - 2026-12-19

### Added

- Pages mode: per-page `show_in_submenu` registers admin submenu items under the instance main options menu
- Instance `menu.sort` (`az` default, `manual` with per-page `sort_order`) for list table, submenus, and tab order
- Per-page `admin_bar` links to the options screen when the user has the page capability

## [1.3.2] - 2026-12-13

### Fixed

- Tabbed admin UI screen ID resolution when `menu.parent` does not match the WordPress submenu parent slug (empty metaboxes and skipped registration)

## [1.3.0] - 2026-12-13

### Changed

- Minimum PHP version is **8.2** (project requirement; 1.3.0 release notes below incorrectly listed 8.4)

### Added

- Per-page `encrypt_at_rest` for native `post_content` blob encryption (`CSOPTv1` envelope, libsodium secretbox) via `Manager::save_options()` / `get_options()`
- `Content_Cipher` utility, encryption-related filters and actions (see `docs/filters-hooks.md`)

### Fixed

- Tabs mode save button not shown when page configuration loads successfully (inverted condition in tab form template)
- Asset URL generation for PHP-Scoper compatibility (standalone plugin + vendor package)
- Dual-mode URL resolution with automatic fallback

### Changed

- WordPress plugin metadata: `readme.txt`, `Tested up to` header, and `Plugin_Metadata` constants for version and requirements
- Admin asset enqueue versions aligned with plugin release version
- Minimum PHP version is **8.4** (aligned with `composer.json`)
- Repository layout: integration tests, static analysis, and extended docs live on **`develop`**; **`master`** carries runtime artifacts for releases (see README)

## [1.2.2] - 2026-07-06

### Added

- `hide_save_button` page configuration option

### Fixed

- Screen ID generation for top-level and submenu admin pages
- Screen matching logic in `Post_Manager::is_relevant_screen()`

## [1.1.1] - 2026-06-27

### Fixed

- Screen ID generation for top-level and submenu pages
- Screen matching logic in `Post_Manager::is_relevant_screen()`

## [1.1.0] - 2026-06-09

### Breaking Changes

- Configuration structure changed to nested groups (backward compatible)
- Cache system removed

### Added

- Tabbed UI mode
- Automatic capability management
- `Path_Helper` and `Security_Helper` utility classes
- `Admin_Notice` utility class
- `get_metabox_registry()` and `get_template_path()` methods
- `Post_Manager::regenerate_capabilities()` method
- `disable_branding` and `templates_dir` config options
- Backward compatibility layer
- Metabox page ID validation

### Changed

- Configuration refactored into groups (menu, ui, assets)
- Data retrieval simplified

### Removed

- Cache system
- `cache_duration` config option

### Migration

See [docs/migration-v1.1.md](docs/migration-v1.1.md) for upgrade guide. Existing code will continue to work but will show deprecation warnings until migrated.

## [1.0.1] - 2026-03-01

### Fixed

- Fixed infinite loop issue in `Manager::save_options()` by replacing `wp_update_post()` with direct database update
- Added `clean_post_cache()` call to ensure fresh data after save
- Updated documentation to clarify infinite loop prevention

### Added

- Custom CSS class support for metaboxes via `class` parameter
- Support for multiple CSS classes (accepts string or array)
- Automatic sanitization and deduplication of CSS classes
- Disabled bulk actions dropdown in WordPress admin list view
- Disabled bulk select checkboxes in WordPress admin list view
- Disabled months/dates filter dropdown in WordPress admin list view
- Made options page title field read-only in WordPress admin edit screen
- Added server-side protection to prevent title updates even if UI is bypassed

### Removed

- Removed `Manager::denormalize_slug()` method (was a no-op that just returned the slug unchanged)

## [1.0.0] - 2026-02-15

Initial release.

### Features

- Framework-agnostic WordPress options manager using custom post types
- Built-in ACF integration (enabled by default)
- Support for custom integrations (CMB2, MetaBox.io, Carbon Fields, native metaboxes)
- Capability-based access control per page
- Object caching with automatic invalidation
- Revision history support
- Submenu and top-level menu placement options
- Comprehensive documentation and examples