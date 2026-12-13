# WordPress plugin production deploy

This repository is a **Composer package** and a **standalone WordPress plugin**. For plugin-only distribution (no `skills/`, `docs/`, PHPCS, or Composer dev tooling), use the [wp-plugin-production-deploy](https://github.com/code-soup/wp-plugin-production-deploy) GitHub Action.

## Branch layout

| Branch | Purpose |
|--------|---------|
| `develop` | Integration source (full tree, CI, this workflow) |
| `master` | Slim runtime line for Composer consumers and release promotion |
| `production` | Auto-generated runtime plugin (force-pushed by CI) |

Install the plugin from `production` for a minimal tree, or use Composer from `master` / Packagist tags.

## Workflow

File: [`.github/workflows/production-deploy.yml`](../.github/workflows/production-deploy.yml)

**Triggers:**

- Push to `develop`
- Manual **Run workflow** (`workflow_dispatch`)

Workflows live on **`develop`** only (not on slim `master`). Trigger from the Actions tab while viewing the `develop` branch, or push to `develop`.

**What it does:**

1. Runs `npm ci` and `npm run build:prod` (no-op stub — assets are committed under `assets/`)
2. Runs `composer install --no-dev` (no runtime PHP deps; dev tools excluded via `.deployignore`)
3. Copies paths listed in `production-files`
4. Applies [`.deployignore`](../.deployignore)
5. Force-pushes to `production`

No version tags are created automatically; tagging on `master` is manual after release approval.

## Included in production builds

Default copy list:

- `includes/`, `assets/`, `index.php`
- `LICENSE.txt`, `README.md`, `CHANGELOG.md`, `readme.txt`

## Before you release

1. Merge plugin metadata (`readme.txt`, version headers) onto `develop` (then promote runtime to `master` per release process).
2. Let the workflow run (or trigger it manually from `develop`).
3. Tag from `master` after promotion, or attach a zip built from `production` if you distribute archives.

## Local parity

There is no local build step for CSS/JS. To preview what ships:

```bash
# After a workflow run, fetch production
git fetch origin production
git checkout production
```

## Changing behavior

- **More files:** extend `production-files` in the workflow YAML.
- **Exclude paths:** edit `.deployignore`.
- **Different target branch:** change `target-branch` input (default in the action is `master`; this repo uses `production` to avoid overwriting dev history).