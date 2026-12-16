# Decisions

| Date (Europe/Dublin) | Decision | Reason |
|----------------------|----------|--------|
| 2026-12-01 | Rename to Cokama llms.txt 1.2.21 (`cokama-llms-txt`). | wordpress.org pending review: iWorks.ie overlaps another publisher. |
| 2026-11-29 | Prefix `iwiell` / `IWIELL`, namespace `IWorksIE\LlmsTxt` | Prompt 12. |
| 2026-11-29 | Allow-all preset writes no extra robots.txt lines | Installing must change nothing on robots.txt. |
| 2026-11-29 | Do not serve `/llms.txt` when a physical file, Plain permalinks, or another plugin (Yoast `enable_llms_txt`) already provides one | Default in the original spec. Offer “Use iWorks.ie's instead”. A physical file still wins. |
| 2026-11-29 | AJAX action is `iwiell_preview`, not `{prefix}_run_check` | tools-core already registers that action. |
| 2026-11-29 | Capability is `manage_options` even on multisite | Prompt: every screen and AJAX handler checks `manage_options`; works per site. |
| 2026-11-29 | Network activation runs install for each site | Version option, default settings, rewrite option dropped per site. |
| 2026-11-29 | Rate link still points at wordpress.org/plugins/iworksie-llms-txt/ | Matches the rest of the suite footer. Not submitted from this work. |
| 2026-11-29 | Tested up to 7.1 | Latest WordPress tag is 7.1.5. |
| 2026-11-29 | Rank Math is flagged only when its llms module is on | A blanket `rank_math()` check would warn even when Rank Math is not serving llms.txt. |
| 2026-11-30 | Keep text domain `iworksie-llms-txt` | wordpress.org slug is built from the Plugin Name. If wordpress.org assigns a different slug, the text domain and `wporg_url` must be changed to match before release. |
| 2026-11-30 | Remove `/llms-full.txt` in 1.0.1 | It was an exact copy of `/llms.txt`. A real full-text version (each item converted to plain Markdown with a size cap) is deferred to a later version. |
| 2026-11-30 | Deactivation deletes `rewrite_rules` instead of flushing | Flushing while the plugin is still loaded writes the plugin’s rules back, so `/llms.txt` kept serving the home page. |
| 2026-11-30 | “Use iWorks.ie's instead” wins over Rank Math | Rank Math is detected via `RANK_MATH_VERSION` and `rank_math_modules`. With the override on, `should_serve` is true and this plugin’s `template_redirect` callback at priority 0 sends `/llms.txt` and exits before a later Rank Math hook can run. Physical files and Plain permalinks still win. |
| 2026-12-01 | Perplexity-User is in the catalog, not in training_ids | Perplexity documents it as a user-triggered fetch, like ChatGPT-User and Claude-User. It is not a training crawler. |
| 2026-12-01 | Extra-text entity decode runs once and keeps line breaks | `plain_text()` collapsed the optional paragraph on every activation. Schema 1 migrates once. |
| 2026-12-01 | AIOSEO and SEOPress conflict only when their llms.txt feature is on | Matching the Yoast and Rank Math checks. Active-only was a false positive. |
| 2026-12-01 | Stay on plugin version 1.2.21 | DECISIONS-15 lockstep is all plugins at 1.2.21. This is still that unreleased PR. |
| 2026-11-30 | Bump plugin and `Installer::VERSION` to 1.2.19 | Align with the suite. No functional changes. |

## Prompt 15: translation pass (2026-12-15)

- Shipped draft translations for de_DE, fr_FR, es_ES, it_IT and nl_NL; Irish (ga_IE) excluded for v1. Every .po header carries `X-Generator: Cokama draft` and a translator comment asking for a native speaker review.
- Core text domain is the literal `cokama-tools-core` in `cokama-tools-core` source; the build/Strauss post-step rewrites it to the plugin slug in bundled `vendor-prefixed`, so the plugin POT includes core strings and core strings translate under the plugin domain.
- Free wordpress.org plugins do not call `load_plugin_textdomain()`; `Domain Path: /languages` is kept. JavaScript uses `wp.i18n`, `wp_set_script_translations()` and `wp i18n make-json --no-purge`.
- `bin/check-i18n.sh` skips `build/` artifacts so prebuilt bundles are not scanned as source.
- Version stays 1.2.21, Stable tag unchanged. No zip built or replaced, no SVN commit and no wordpress.org submission in this prompt.
