# Progress

## 2026-11-30

- Review fixes for 1.0.1 on branch `claude/iworksie-llms-txt-1.0.0` (reviewed at `ac4bfb9`).
- High: deactivation deletes `rewrite_rules`; `/llms-full.txt` removed; conflict 404s; entities decoded.
- Medium: slug notes, public post types only, JS counters + reorder, multisite `number => 0`, `get_home_path()`, full robots preview, claims.
- Low: body cache, no flush on save, autoload guard, link labels, heading `#`, real uninstall.php, extra SEO plugins.
- Next: lint, tests, build, CI, Plugin Check, install on www.iworks.new, Playwright.

## 2026-11-29

- Repo: https://github.com/littlegreenman70/iworksie-llms-txt
- Branch `claude/iworksie-llms-txt-1.0.0` from main (README + LICENSE only).
- Local quality: `composer lint` 12 files, PHPStan OK, unit 4 tests / 40 assertions, integration 1 test / 14 assertions.
- Next: push, PR (not merged), CI 10/10, Plugin Check on unzipped zip, copy zip to Downloads, install on www.iworks.new, Playwright LT1–LT7.

## 2026-11-30 (1.2.19)

- Version aligned to 1.2.19 with the rest of the iWorks.ie suite. No functional changes.
- Added `== Screenshots ==` captions for wordpress.org assets.

## v1.2.20 Cokama rename (2026-12-01 Europe/Dublin)

- Renamed to Cokama llms.txt (`cokama-llms-txt`, `COKAMA_LL_`, `cokama_ll_`).
- Shared core 1.3.0 (`cokama/tools-core`).
- Path helpers use WordPress directory APIs. Output escaped late.

## 2026-12-01 (Prompt 16 llms.txt fixes)

- Extra migration preserves line breaks and runs once (schema 1).
- Shortcodes stripped from descriptions. Static front page skipped in top-level pages.
- Crawler form first submit is Save. AIOSEO/SEOPress conflict only when llms.txt is on.
- Perplexity-User added to the catalog. Noindex before max. Description spacing and cap.
- Preview debounce, stale ignore, exact -1 session expiry. Override checkbox not reset when hidden.
- Version stays 1.2.21 (DECISIONS-15 lockstep). Zip not uploaded to live.

## 2026-12-01 (Prompt 15 follow-up)

- Require tagged `cokama/tools-core` ^1.3 so CI can resolve the renamed core on GitHub main.

## Prompt 15: translation pass (2026-12-15)

- Every PHP, JS and user-facing literal wrapped with gettext functions using the literal `cokama-llms-txt` domain, with `/* translators: */` comments and numbered placeholders where needed.
- `languages/cokama-llms-txt.pot` regenerated after the core domain rewrite so it includes bundled core strings.
- Draft `de_DE`, `fr_FR`, `es_ES`, `it_IT`, `nl_NL` `.po`, `.mo` and JS `.json` files added; `bin/build-i18n.sh` and `bin/build.php` include `languages/` in builds.
- `bin/check-i18n.sh` added and wired into CI; readme changelog and translate.wordpress.org FAQ entry added under 1.2.21.
- Translation proof PHPUnit integration test added; quick targeted run passed. Next: nightly review (full PHPUnit, Playwright, screenshots, local smoke, Plugin Check, zip build, CI checks).
