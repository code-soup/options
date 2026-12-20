# Git hooks (no Cursor attribution)

These hooks block Cursor/Grok co-authors and bot git identity before commits land locally. They do not run on GitHub’s servers (squash merges still need clean PR bodies).

## Enable in a clone

```bash
git config core.hooksPath .githooks
chmod +x .githooks/*
```

KeyMaat Cloud bootstrap (`codesoup-hub-bootstrap.sh` in the Project Agent Store) sets `core.hooksPath` to `.githooks` when this directory exists after checkout.

## Hooks

| Hook | Purpose |
| --- | --- |
| `commit-msg` | Rejects commit messages with Cursor/Grok `Co-authored-by` or agent trailers |
| `pre-commit` | Rejects commits whose author is a Cursor identity |
| `pre-push` | When `GITHUB_TOKEN_CODESOUP` is set, requires `gh api user` to be **Bobz-zg** |

Policy: Code Soup workflow `no-cursor-github-attribution` (Automation section).