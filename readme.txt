=== WP Usefull Blocks ===
Contributors:      sfambach
Tags:              block
Tested up to:      6.8
Stable tag:        0.16.5
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Some useful blocks for the WordPress Gutenberg editor.

== Description ==

AI disclosure: This plugin was built with AI assistance. The code was written largely by Claude (Anthropic) via Claude Code, earlier parts with Cursor agents; Stefan Fambach specified, reviewed and tested it.

WP Usefull Blocks provides practical Gutenberg blocks. This release includes **UB Gallery**
(eBay-style focus image + thumbnails), **UB Link** (URL with live status), **UB File**
(file URL with optional local media mirror via “Download now”), **UB FAQ** (Q&A accordion),
and **UB Reading Time** (estimated minutes from post word count).

Under the top-level **Useful** menu: Broken Links (list + edit URLs) and Settings.
When enabled, every normal WordPress link in post/page content gets a traffic-light status
and optional strike-through for broken URLs — site-wide. Status is checked on page render
(cached) and refreshed in the background via WP-Cron.

The plugin is provided as is under GPL-2.0-or-later. Use at your own risk and keep backups
before major updates.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/wp-usefull-blocks` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress.
1. Insert the **UB Gallery** block from the Media category and select images.

== Frequently Asked Questions ==

= Is there a warranty or liability acceptance step? =

No. The plugin is GPL-licensed software provided as is. There is no confirmation dialog on
install or activation. Site owners remain responsible for their content and backups.

= What does clicking the large gallery image do? =

By default it opens a lightbox. In the block sidebar you can switch that to “Link to media
file” or “None”.

= How are broken links detected and shown? =

Go to Useful → Settings and choose the traffic-light position from the select list
(before / after / off; default: before), enable strike-through, and automatic URL checks.
This applies to every standard link in post and page content on the whole site.
External URLs are checked remotely; links to posts/pages on the same site are verified via
WordPress (no HTTP loopback). Results are cached (default 12 hours) and refreshed hourly
via WP-Cron. Broken links are struck through on the front end. Full-page caches may delay
the visual update until that HTML is regenerated.

= Where are the link status settings? =

Useful → Settings (top-level admin menu “Useful”; Settings is the last submenu item).

= How do I find and fix broken links? =

Open Useful → Broken Links, click Scan now, then use “Update URL” on a row to replace that
link in all listed posts/pages.

= Why does UB File not download automatically? =

Mirroring is intentional and manual. Use “Download now” in the editor to copy the file into
the media library. If you change the source URL later, press Download now again.

= How do I configure the UB Timeline block? =

Insert **UB Timeline**, fill the Title / Description table, and choose Vertical or Horizontal
in the block sidebar. On small screens a horizontal timeline stacks vertically. Clicking a
title on the front end expands or collapses its description. There are no required global
settings under Useful → Settings.

= How do UB Callout and Table of Contents work? =

**UB Callout** is a highlighted note (info / tip / warning / success) with optional title.
**UB Table of Contents** lists headings from the same post; set min/max heading levels in the
sidebar. On the front end, headings get stable `id`s so TOC links jump correctly. In the
editor, core Heading blocks also get **− / +** toolbar buttons to change the level quickly.

= How do UB FAQ and Reading Time work? =

**UB FAQ** uses a Question / Answer table in the editor. On the front end, each question
toggles its answer independently (same Interactivity pattern as UB Timeline).
**UB Reading Time** estimates minutes from this post’s word count (default 200 words/minute).
Optional prefix label and word-count display are in the block sidebar.

== Screenshots ==

1. This screen shot description corresponds to screenshot-1.(png|jpg|jpeg|gif). Note that the screenshot is taken from
the /assets directory or the directory that contains the stable readme.txt (tags or trunk). Screenshots in the /assets
directory take precedence. For example, `/assets/screenshot-1.png` would win over `/tags/4.3/screenshot-1.png`
(or jpg, jpeg, gif).
2. This is the second screen shot

== Changelog ==

= 0.16.5 =
* Shared gallery, side layout: the box width is set by the caller with `--ub-gallery-side-width` (default 13.5rem), the image 4:3 inside it; the Taxmod record head uses a quarter of the page.

= 0.16.4 =
* UB Gallery: block version raised, so browsers and caches load the new gallery stylesheet (it was still asked for as ?ver=0.3.0 and old copies showed the image far too large).

= 0.16.3 =
* Shared gallery, side layout (Taxmod record head): a small box of fixed size (10rem high, 4:3), the image whole inside it; the size no longer changes from image to image.

= 0.16.2 =
* UB Gallery: caption and source stand in their own bar under the large image instead of covering it.

= 0.16.1 =
* UB Gallery: galleries made before 0.16 look as before (no arrows, no "Open image"); newly inserted galleries get both, switchable in the block settings.
* Link status: no status badge on the gallery's "Open image" button.

= 0.16.0 =
* UB Gallery: previous/next arrows and an "Open image" button (full size, new tab) on the large image; optional caption and source line under it.
* Shared gallery for other plugins: filter `wp_usefull_blocks_gallery_html` draws the same gallery anywhere (used by the Taxmod record head). Without an answer the caller keeps its own drawing.

= 0.15.0 =
* Shop notice: own section heading (setting "Section heading", default "Post Scriptum", H2). If the post ends with a log section (last heading followed only by the Change Log), heading and box go before the log instead of under it.

= 0.14.1 =
* `usefull-blocks/trp-generate`: the draft token only logs in a front-end GET preview of exactly that post (never admin, REST, AJAX, cron or XML-RPC); it stays valid through redirects of the call and is deleted afterwards. New field `error` when the page did not answer 200.

= 0.14.0 =
* New ability `usefull-blocks/trp-generate`: loads a post once in the target language on the server itself (bypassing the page cache), so TranslatePress creates its strings. Works for drafts too (one-time token, 2 minutes). No more calling /en/ pages from outside.
* New ability `usefull-blocks/trp-overview`: all published posts and pages with their number of strings and open strings in one call; filter by `post_ids`, `post_types`, `modified_after`.
* `usefull-blocks/trp-save` also clears the WP Super Cache copy of the page in the target language.

= 0.13.3 =
* Link traffic light: an internal link to a post that does not exist (or is in the trash) is red "broken" again instead of "Not published yet".

= 0.13.2 =
* Links to unpublished internal content are no longer clickable for visitors (grey text, tooltip "Not published yet"). Logged-in users who may read the target keep a working link.

= 0.13.1 =
* Link traffic light: internal links to drafts or private posts now show a grey dot with the tooltip "Not published yet" and are no longer struck through. They turn green as soon as the target is published.

= 0.13.0 =
* New "Shop notice" (Useful → Settings): a box under every post with a link to your items for sale (e.g. your eBay seller list). Off by default; text, link and categories are adjustable. Posts with a "UB eBay Offers" block show that block instead.

= 0.12.1 =
* `usefull-blocks/trp-strings`: new filters `search` (part of the original), `originals` (exact originals), `max_length` and `any_post`, so menu, widget and category texts can be found without paging through all site strings.

= 0.12.0 =
* New block "UB eBay Offers": a small box with links to eBay listings. Listings that ended or sold out are hidden automatically (status from the Taxmod eBay module via the filter `wp_usefull_blocks_ebay_item_status`), the whole box when none is left. Works behind the page cache: a small script asks `/wp-usefull-blocks/v1/ebay-status`.

= 0.11.0 =
* New abilities `usefull-blocks/trp-strings` and `usefull-blocks/trp-save`: read the TranslatePress strings of a post and save translations written by a person or an AI connector (status "human reviewed"), without a paid machine translation engine.

= 0.10.5 =
* Speed: new switch "WebP for new uploads" (on): the generated sizes of newly uploaded JPEG and PNG images are saved as WebP, if the server can write it. Originals and older images stay unchanged.

= 0.10.4 =
* Speed: new switch "Without jQuery Migrate" (on): front-end pages no longer load the compatibility layer for jQuery code older than 3.0.

= 0.10.3 =
* Speed: new switch "Page time in the admin footer" (on): every admin page shows behind the WordPress footer text what it took on the server – seconds, database queries, memory.

= 0.10.2 =
* Speed: new switch "Gallery image sizes" (on): gallery images announce their column width, so phones and high-resolution screens load a file about half as large.
* Speed: the "Defer scripts" description now says that only head scripts are deferred.

= 0.10.1 =
* Speed: TablePress styles load only for a real table (shortcode or block), not for the word "TablePress" in a post.

= 0.10.0 =
* New settings section Useful → Settings → Speed (all on by default, each can be turned off): syntax highlighting, comment-subscription and TablePress styles load only on pages that use them; the theme font Raleway comes from this site instead of Google Fonts; no emoji script; head scripts except jQuery are deferred; small local stylesheets are written into the page.

= 0.9.4 =
* Security: the link check no longer requests private or local network addresses (SSRF hardening).

= 0.9.3 =
* Link status: no traffic light on links inside headings and tables of contents, so TOC entries stay clean.

= 0.9.2 =
* "Show images" setting is now the default for the "Show preview image" switch in "UB Related Posts"; a block can override it. [display-posts] lists still follow the setting.

= 0.9.1 =
* New setting Useful → Settings → Related posts → "Show images" (default off): "UB Related Posts" blocks and [display-posts] lists show titles only, site-wide.

= 0.9.0 =
* New block "UB Related Posts" (de: "UB Mehr zum Thema"): lists posts of a category or tag, replaces the display-posts shortcode. Optional preview image, date and excerpt.
* New block "UB Post Tags" (de: "UB Schlagwörter"): shows the post tags; a click lists other posts with that tag.

= 0.8.7 =
* Embedded PDFs (file block) open without the viewer sidebar.

= 0.8.6 =
* Fix: Link status text no longer appears in excerpts or feeds.

= 0.8.5 =
* Link status: timeouts and refused connections count as "unknown" (yellow) instead of "broken"; only unknown hosts are red.
* Link status: new "Do not check" list in Useful → Settings (one URL or URL part per line).
* Link status: file blocks show the status on the download button (green/red) instead of two dots.

= 0.8.4 =
* Media credit: source fields are shown again in the media library (field names must not start with "_").
* Media credit: block sidebar panel no longer collapses while typing the source URL.

= 0.8.3 =
* Link status: image links (image blocks, galleries) no longer get a status dot that broke the gallery layout.

= 0.8.2 =
* Git Updater: install from the version tag (built blocks included) instead of the release asset, which failed with "Forbidden".

= 0.8.1 =
* Image titles set in image blocks are copied to the media library on save; existing posts are processed once in the background.

= 0.8.0 =
* Add copy button to code blocks (core/code, incl. Code Syntax Block) on the front end.
* Add media credit: source, source URL and license per media item (media library), shown below images, gallery images, file blocks and UB File.
* Block sidebar panel "Media library & source" edits title and credit of the selected media item directly in the media library.
* Add Git Updater headers and release workflow with built plugin ZIP.

= 0.7.0 =
* Add UB FAQ block: Question/Answer table editor with click-to-expand answers.
* Add UB Reading Time block: estimated minutes from post word count (configurable WPM).

= 0.6.0 =
* Add UB Callout block (info / tip / warning / success notes).
* Add UB Table of Contents block from post headings with stable in-page anchors.
* Add − / + heading level buttons on core Heading blocks in the editor.
* Document further daily-helper ideas in docs/plans/daily-helpers.md.

= 0.5.0 =
* Add UB Timeline block: Title/Description table editor, vertical/horizontal layout.
* Front end click-to-expand descriptions (Interactivity API); SSR preview in the editor.
* Useful → Settings: placeholder section for UB Timeline (per-block controls in the sidebar).

= 0.4.0 =
* Broken Links admin: traffic-light status, reason + last-checked time, reload icon.
* Update URL in-place (AJAX): ampel updates without page jump; Recheck uses new URL when set.
* Faster single-URL recheck (no full rescan); compact Old/New URL columns with copy arrow.

= 0.3.0 =
* Add UB Link block — WordPress-style link (RichText + link UI) with traffic-light status.
* Add UB File block with manual “Download now” media mirror (refresh when URL changes).
* Global settings under Settings → Usefull Blocks: show status, strike-through, auto-check.
* Broken links are struck through on the front end; status auto-checks on page load (cached) and via hourly WP-Cron.

= 0.2.0 =
* Add UB Gallery block (focus image + thumbnail strip, lightbox/media/none click modes).

= 0.1.0 =
* Initial scaffold release.

== Arbitrary section ==

You may provide arbitrary sections, in the same format as the ones above. This may be of use for extremely complicated
plugins where more information needs to be conveyed that doesn't fit into the categories of "description" or
"installation." Arbitrary sections will be shown below the built-in sections outlined above.
