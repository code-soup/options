# End-to-end tests (scaffold)

Browser-level E2E tests are not wired in CI yet. Use this folder when adding WordPress admin flows against a real site.

## Suggested setup

1. Install WordPress locally (Docker, `@wordpress/env`, or an existing dev site).
2. Symlink or Composer-path this package into `wp-content/plugins/` or load it from the theme.
3. Add Playwright or Cypress under this directory and target:
   - Options list screen (`ui.mode = pages`)
   - Tabbed admin page (`ui.mode = tabs`)
   - Save + reload of native metabox values

## Smoke command

Until a runner is configured:

```bash
composer test:e2e
```

This runs `scaffold.php`, which verifies the scaffold is present and prints next steps.