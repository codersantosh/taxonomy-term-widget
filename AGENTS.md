# AGENTS.md

Guidance for OpenCode sessions in this repo. Taxonomy Term Widget is a
single-file widget (`taxonomy-term-widget.php`, class `Coder_Taxonomy_Term`)
that behaves like an advanced Categories widget: dropdown or list rendering,
orderby/order/hierarchy/count controls, parent/child and exclude filters,
and a JSON dropdown-change AJAX endpoint (inputs validated, JSON errors).

## Build & verify

- No JS build step (one small script in `assets/js/`). PHP plugin; floors:
  `Requires at least: 6.5`, `Requires PHP: 7.2` (do not raise in a patch).
- Tests: `php tests/run.php` (dependency-free stub runner; notices are
  promoted to failures). CI also lints on PHP 7.2 and 8.6.
- Text domain is the plugin slug `taxonomy-term-widget` (header, literals,
  POT filename must agree). Widget instance normalization is centralized —
  keep allowlisted taxonomy/order values and integer IDs. Plugin Check:
  shipped-code errors must be 0; findings in `tests/`/`.github/` are not
  shipped. Theme wrapper/title echoes carry annotated `phpcs:ignore`s
  (core widget pattern) — keep them explicit.

## Releasing a version

Bump in: `taxonomy-term-widget.php` (`Version:` header +
`TAXONOMY_TERM_WIDGET_VERSION`), `readme.txt` (`Stable tag:` + top
`== Changelog ==` entry), `tests/run.php` version/domain/POT assertions,
and the POT `Project-Id-Version`. `Tested up to` is readme-only; raise only
after verification on the target WP version. Keep security changelog
entries vague.

Release flow: branch `fix/X.Y.Z-hotfix` → PR → merge to `main` first, then
tag `vX.Y.Z` on a `main` commit (deploy guard enforces ancestry). Deploy is
release-triggered: publish a non-prerelease GitHub Release (`wordpress-org`
environment + `v*` tag policy; `SVN_USERNAME`/`SVN_PASSWORD` repo secrets).
Dry-runs via `workflow_dispatch` (`ref=<tag>`, `dry_run=true`) never commit
to SVN. **Attach the built ZIP + `.sha256` to the Release** — the deploy job
downloads the asset from the Release, not from workflow artifacts.
