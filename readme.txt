=== iWorks.ie llms.txt & AI Crawler Control ===
Contributors: littlegreenman
Tags: llms.txt, robots.txt, ai, crawler, seo
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Serves an /llms.txt file for AI tools and lets you choose which AI crawlers robots.txt allows.

== Description ==

iWorks.ie llms.txt & AI Crawler Control serves `/llms.txt` through WordPress (no file written to disk) and lets you Allow or Block known AI crawlers in `robots.txt`.

**Nothing locked, no Pro version.** The full tool is in this plugin.

`robots.txt` is a request, not a lock. Well-behaved crawlers follow it; others may not. This plugin does not remove content already collected.

Installing it with the default “Allow all” crawler preset adds no extra `robots.txt` lines. `/llms.txt` is served only when nothing else already provides one (a physical file, Plain permalinks, or another plugin such as Yoast). You can tick “Use iWorks.ie's instead” if you want this plugin to take over.

More free plugins and help from iWorks: https://iworks.ie/wp-tools/

== Installation ==

1. Upload the plugin zip, or copy the folder to `wp-content/plugins/`.
2. Activate **iWorks.ie llms.txt & AI Crawler Control**.
3. Open **iWorks Tools → llms.txt**, review the preview, save, then choose crawler rules if you want them.

== Frequently Asked Questions ==

= Does this lock AI tools out of my site? =

No. `robots.txt` is a request. Well-behaved crawlers follow it; others may not. It does not remove content already collected.

= Does installing it change robots.txt? =

Not with the default “Allow all” preset. Extra `Disallow` lines are added only when you block crawlers.

= Does it contact any external service? =

No. It only reads and serves your own site.

= What if Yoast or a physical llms.txt file is already there? =

The plugin warns you and does not serve a second copy unless you tick “Use iWorks.ie's instead”. A physical file in the site root still wins, because WordPress cannot change a file on disk.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
