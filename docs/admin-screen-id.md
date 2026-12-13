# Admin screen ID and `menu.parent`

CodeSoup Options registers metaboxes, enqueues assets, and runs tab UI logic against a **WordPress admin screen ID** — the same string as `WP_Screen->id` on your options admin page. If that ID does not match what WordPress actually registered, metaboxes may not appear, hooks may not fire, and integrations that key off the screen will drift.

This page explains how WordPress builds that ID, what `config['menu']['parent']` is for, and what the package does so integrators stay aligned.

## How WordPress builds `WP_Screen->id`

When you register an admin page with `add_menu_page()` or `add_submenu_page()`, WordPress returns a **hook suffix** (often stored in `$hook_suffix`). On that admin screen, `get_current_screen()->id` is that hook suffix.

Typical patterns:

| Registration | Example menu slug | `WP_Screen->id` |
|--------------|-------------------|-----------------|
| Top-level `add_menu_page()` | `my-app-settings` | `toplevel_page_my-app-settings` |
| Submenu under Settings | `my-settings` (parent `options-general.php`) | `settings_page_my-settings` * |
| Submenu under Tools | `my-tools` (parent `tools.php`) | `tools.php_page_my-tools` |

\* Core menus sometimes use a short parent token in the screen ID (for example `settings_page_…` rather than `options-general.php_page_…`). Always use the live screen or the hook returned from registration — do not guess from the parent filename alone.

For **tabbed UI** (`ui.mode` => `tabs`), there is one registered admin page; metaboxes and `add_meta_boxes` run against that page’s screen ID. For **pages mode**, the list table and individual post editors use their own screen IDs; the menu registration still defines the list-page screen ID used for several admin flows.

## `menu.parent`: registration vs runtime screen ID

In CodeSoup Options config:

```php
'menu' => array(
    'label'  => 'Site Settings',
    'parent' => 'options-general.php', // or null for top-level
),
```

**`menu.parent` is for WordPress menu registration** — it is the first argument to `add_submenu_page( $parent_slug, … )`. It controls where the item appears in the admin menu and which submenu highlight WordPress uses.

**The metabox / tab runtime screen ID** is **not** derived only by concatenating `menu.parent` and your page slug. WordPress may use a different prefix (core menus, plugin top-level slugs, query args in parent slugs, and so on). The authoritative runtime value is:

1. `get_current_screen()->id` when you are on the options admin page (same `?page=` slug as this manager), or  
2. The **hook suffix** returned from `add_menu_page()` / `add_submenu_page()` when the current screen is not available yet.

Integrators should **set `menu.parent` to the slug WordPress expects for `add_submenu_page()`** (the immediate parent in `$submenu` — often a `.php` file or another plugin’s menu slug). They should **not** hand-roll screen IDs from that value alone.

## Nested submenu pitfall

A common mistake is registering under a **nested** submenu slug while assuming the screen ID uses that immediate parent:

```php
// You register under a plugin’s submenu slug:
'parent' => 'ziploy-pro-dashboard',

// WordPress screen ID may still use the TOP-LEVEL plugin slug:
// ziploy-pro_page_codesoup-options-my_instance
// NOT ziploy-pro-dashboard_page_codesoup-options-my_instance
```

WordPress resolves plugin submenu hierarchy when building the hook suffix. The prefix in `WP_Screen->id` often matches the **top-level** menu slug for that plugin, not the intermediate submenu slug you passed to `add_submenu_page()`.

**Symptoms:** metaboxes missing on the tabbed page, `add_meta_boxes_{$screen}` never matching, ACF location rules misaligned.

**What to do:**

- Prefer verifying on a real admin load: `get_current_screen()->id` on your options page.
- Set `menu.parent` to the correct parent for menu placement; let the package resolve the screen ID (see below).
- When writing custom code that compares screen IDs, use the same resolution as the manager (live screen or registered hook), not `{menu.parent}_page_{slug}` alone.

## What integrators must set

1. **`menu.parent`** — correct parent slug for where the menu should appear (or `null` for top-level). See [API: `menu.parent`](api.md#menuparent---menu-placement) and [submenu example](examples/submenu-usage.php).
2. **Page slug** — derived from your manager instance key (`codesoup-options-{instance_key}`); avoid changing instance keys after launch if external code hard-codes screen IDs.
3. **Custom metaboxes / hooks** — target the screen ID from the manager’s admin page (tabs) or list page (pages), e.g. in tab templates the package already calls `do_meta_boxes( $screen_id, … )` with the resolved ID. For your own `add_action( 'add_meta_boxes_' . $screen, … )`, use the resolved ID, not a guessed string.

You do **not** need a separate config key for screen ID.

## What the package does (since 1.3.2)

Resolution lives in `Path_Helper::get_admin_screen_id()` and is used by `Admin_Page` and `Pages_List_Page`:

1. **On the live options admin page** (`$_GET['page']` matches the manager page slug): use `get_current_screen()->id` when available. This fixes cases where `menu.parent` does not match the ID prefix WordPress assigned (nested submenus, core menu quirks).
2. **Otherwise**: use the hook suffix captured when `Hook_Registry` registered the menu (`add_menu_page` / `add_submenu_page` return value), stored on the `Manager`.
3. **Last resort** (no live screen, hook not captured yet): build `toplevel_page_{slug}` or `{menu.parent}_page_{slug}` from config — may be wrong for nested submenus until registration has run.

After `init()` has registered `admin_menu`, prefer code paths that run on or after that hook so the stored hook suffix is available.

## Related documentation

- [Tabbed UI](tabbed-ui.md) — single admin page; screen ID drives all tab metaboxes
- [API: menu configuration](api.md#menuparent---menu-placement)
- [Submenu examples](examples/submenu-usage.php)