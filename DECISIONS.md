# Decisions

| Date (Europe/Dublin) | Decision | Reason |
|----------------------|----------|--------|
| 2026-11-29 | Prefix `iwiell` / `IWIELL`, namespace `IWorksIE\LlmsTxt` | Prompt 12. |
| 2026-11-29 | Allow-all preset writes no extra robots.txt lines | Installing must change nothing on robots.txt. |
| 2026-11-29 | Do not serve `/llms.txt` when a physical file, Plain permalinks, or another plugin (Yoast `enable_llms_txt`) already provides one | Default in LT4. Offer “Use iWorks.ie's instead”. A physical file still wins. |
| 2026-11-29 | `/llms-full.txt` is off by default | Prompt. |
| 2026-11-29 | AJAX action is `iwiell_preview`, not `{prefix}_run_check` | tools-core already registers that action. |
| 2026-11-29 | Capability is `manage_options` even on multisite | Prompt: every screen and AJAX handler checks `manage_options`; works per site. |
| 2026-11-29 | Network activation runs install for each site | Version option, default settings, rewrite flush per site. |
| 2026-11-29 | Rate link still points at wordpress.org/plugins/iworksie-llms-txt/ | Matches the rest of the suite footer. Not submitted from this work. |
| 2026-11-29 | Tested up to 7.1 | Latest WordPress tag is 7.1.5. |
| 2026-11-29 | Rank Math is flagged only when its llms module is on | A blanket `rank_math()` check would warn even when Rank Math is not serving llms.txt. |
