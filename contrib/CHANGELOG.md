### Changelog

- 4.0.0-dev (unreleased) — phpBB 4.0 port

  Requires phpBB 4.0 and PHP 8.2. phpBB 3.3 boards stay on the 3.0.x line.

  The version check reads `contrib/recenttopics.json` from the `develop33` branch on GitHub, the same file as the 3.0.x line, instead of avathar.be (#239). A 4.0 entry is added to it with the first 4.0 release (#223).

  Includes every fix from 3.0.13 (see below). In the phpBB 4.0 templates, the page jump reads the `RT_PAGINATION_*` variables (#224) and Who Is Online loads the extension's language file before naming the standalone pages (#233).

  Changes
  - [CHANGE] Topic and status icons are rendered with phpBB 4.0's `Icon()` Twig function. phpBB 4.0 dropped prosilver's background folder icons and the Font Awesome 4 `.icon fa-*` classes, so rows showed no topic icon and the inline icons were blank
  - [CHANGE] Topic rows show the phpBB 4.0 SVG topic icon (normal, sticky, announcement, global, locked, moved, hot) with the "your topic" marker, from the new shared `rt_row_icon.html`
  - [CHANGE] The unapproved, deleted and reported icons come from the new shared `rt_status_icons.html`
  - [CHANGE] Unread topics: the title links to the first unread post, as in core, instead of a separate red unread icon
  - [CHANGE] Attachment, poll, multi-page, last-post, like and pagination icons use Font Awesome 6 names
  - [CHANGE] New `S_TOPIC_HOT` template variable, using core's hot topic threshold
  - [CHANGE] Side view: the topic icon is centred on the title so it no longer covers the last post line
  - [CHANGE] Minimum versions raised to phpBB 4.0 and PHP 8.2
  - [CHANGE] pbWoW3 templates ported to phpBB 4.0: Font Awesome 4 icons replaced with `Icon()`, and the status icons now come from the shared `rt_status_icons.html`, which also gives pbWoW3 the deleted-topic icon. The rows keep pbWoW3's image folder icons (#222)

  Fixes
  - [FIX] Moderators see the recycle icon on soft-deleted topics, linking to the deleted-topics queue. `S_TOPIC_DELETED` was checked by the templates but never assigned (also fixed in 3.0.13)
  - [FIX] Who Is Online shows "Viewing Recent Topics" again for members on the standalone pages. phpBB 4.0 serves routes through `index.php` (`/index.php/rt`, `/index.php/rt/simple`), and the listener only recognised `app.php` session pages, so they were listed as the index page

- 3.0.13 (30/11/2026) — bugfix release

  Upgrading: disable the extension, replace the files, enable it again. Enabling runs the 3.0.13 migration; a plain file swap does not.

  Fixes
  - [FIX] Moderators see the green recycle icon on soft-deleted topics, linking to the deleted-topics queue. `S_TOPIC_DELETED` was checked by the templates but never assigned, and the templates rendered an empty link for it (#237)
  - [FIX] PostgreSQL: boards carrying an empty "Excluded topic IDs" value from paybas/recenttopics 2.x no longer fail with "invalid input syntax for type integer" on the index, viewforum and the standalone pages. Excluded ids are now cast to integers and empty entries dropped (#232)
  - [FIX] Who Is Online shows "Viewing Recent Topics" for visitors of the standalone pages instead of the raw `VIEWING_RECENT_TOPICS` key; the extension's language file was not loaded on viewonline.php (#233)
  - [FIX] The per-forum "Display on Recent Topics" setting is respected for users who can read only one forum; the check was skipped for them, so a hidden forum's topics were still listed (#234)
  - [FIX] "Unread only" now applies the same rules as the normal list: moved-topic shadows are left out (a moved topic no longer appears twice), the minimum topic type level and the "Sort by topic start time" setting are honoured, and topic icons are shown (#235)
  - [FIX] The ACP settings page opens when the version check times out or cannot reach the server; the downloader's exception is caught and the version is shown as unknown (#236)
  - [FIX] Recent Topics pages load only the topics they show: the list was fetching every allowed topic (up to the page cap) on each request and discarding all but the current page in PHP, which grew with the board when "Show all recent topic pages" was on. Topics with the same timestamp now keep a stable order across pages (#228)
  - [FIX] The "Jump to page" box in the Recent Topics pagination works: it appears on the index and the standalone pages when there are more than six pages, and on forum pages it no longer pages the forum's own topic list instead of Recent Topics (#224)
  - [FIX] Ad code is shown as the admin entered it: entities such as `&amp;` or `&copy;` no longer appear as literal text, and `&&` in an inline ad script is no longer turned into `&amp;&amp;`, which broke the script (#227)
  - [FIX] The standalone pages (`app.php/rt` and `app.php/rt/simple`) always show the pagination above and below the list. Members who chose "Show on side" got no page links there, because the pages followed the index placement setting (#226)
  - [FIX] PBWoW3: the previous, next and page-jump buttons of the Recent Topics pagination show one icon instead of two. PBWoW3 draws these icons itself, so it now gets its own pagination template without the Font Awesome icons (#238)

  Housekeeping
  - [CHANGE] New `release_3_0_13` migration owns the stored ad code (`rt_ads_code` in `phpbb_config_text`), so Delete data now removes it instead of leaving it behind. An ad code already saved is kept on upgrade (#225)
  - [CHANGE] Minimum phpBB version raised to 3.3.1: bottom placement on forum pages uses the `viewforum_body_online_list_before` template event, which phpBB 3.3.0 does not have (#231)
  - [CHANGE] Unit tests for topic icons in the "Unread only" list and for paging the normal list
  - [CHANGE] Removed the unused `EXTENSION_REQUIRES_330` language key from all language packs (#229)
  - [CHANGE] Boards upgrading from paybas/recenttopics 2.x: the old ACP modules are now removed through phpBB's module manager instead of direct SQL, so the ACP module tree stays consistent and the module cache is cleared. Only modules of the old extension are matched (#230)
  - [CHANGE] `display_recent_topics()` and `fill_template()` split into smaller private methods; no behaviour change

- 3.0.12 (04/10/2026) — bugfix release

  Upgrading: disable the extension, replace the files, enable it again. Enabling runs the 3.0.12 migration; a plain file swap does not.

  New features
  - [NEW] ACP option "Show announcements first": the announcements and global announcements on each page of the list move to the top of that page. Only topics already on the page move, so older announcements are not pulled back in; off by default (#201)

  Fixes
  - [FIX] Password-protected forums no longer leak topic titles, last-post subjects and authors into Recent Topics (index, viewforum and the standalone pages) before the password is entered (#193)
  - [FIX] Existing members see Recent Topics straight after the extension is enabled — the install now clears the cached permissions, so the new `u_rt_view` grant takes effect (#194)
  - [FIX] With "Show all recent topic pages" on, the page count now covers the user's Recent Topics forums instead of only forums they moderate, so the list is no longer cut short (#195)
  - [FIX] New members get the board's Recent Topics defaults on registration — the defaults were written before the account existed, to user id 0 (#196)
  - [FIX] The ACP "Show like counts" setting now works; like counts showed whenever Post Love was installed (#197)
  - [FIX] UCP location and topic-count preferences are validated: locations must be one of the offered options, the count is kept within 1–999 (#198)
  - [FIX] Who Is Online shows "Viewing Recent Topics" as plain text in every language instead of a nested link with a stray `%s` (#199)
  - [FIX] The last-post link has a screen-reader label in every template; `VIEW_LATEST_POST` was never assigned, so it rendered empty. #192 fixed the index top/bottom template (thanks karelpak1), #215 the side, page, simple, pbTech, pbWoW3 and WE Clearblue templates
  - [FIX] Members granted only "Can change the number of recent topics" now see the Recent Topics section in the UCP; the section was hidden unless they held one of the other preference permissions (#216)
  - [FIX] ACP "Excluded topic IDs": an empty field now clears the list, and invalid entries show an error instead of being dropped while the page reported success (#217)

  Housekeeping
  - [CHANGE] The ACP "Become a patron" button is bundled with the extension instead of loaded from Patreon's servers on every ACP page view (#200)
  - [CHANGE] New `release_3_0_12` migration adds the `rt_announcements_first` setting and clears the permission cache once, so boards that enabled an earlier 3.0.x and were hit by #194 recover on upgrade
  - [CHANGE] Unit tests for the forum list, the page count, like counts, announcement ordering, the UCP checks, the excluded-topics input, the language packs and the templates; functional tests for the ACP settings

- 3.0.11 (10/08/2026) — validation release

  Version jumps from 3.0.1 to 3.0.11: the number was reset to 3.0.0 during the 3.0.0 namespace
  rename, but the phpBB extensions database had already published up to 3.0.10.

  Fixes
  - [FIX] UCP no longer stores `user_rt_*` preferences the user lacks permission to set — the write path now mirrors the per-preference ACL checks the display path already made (#188)
  - [FIX] `contrib/cleanup_recenttopics.sql` uses a `{TABLE_PREFIX}` placeholder instead of a hardcoded `phpbb_`, so it can no longer be run unedited on a custom-prefix board (#189)

  Housekeeping
  - [CHANGE] Documented that `rt_ads_code` is intentionally raw HTML, at the template output site (#190)
  - [CHANGE] Docblock pass over the event listeners, `core/recenttopics.php`, the page controller and the ACP module

- 3.0.1 (24/06/2026) — bugfix release

  Fixes
  - [FIX] Recent Topics pagination prev/next arrows rendered as empty (invisible) buttons — restored the missing Font Awesome chevron icons in `rt_pagination.html`, RTL-aware to match core pagination (#183)

- 3.0.0 (31/05/2026) — relaunch under avathar/recenttopics namespace, consolidating everything since the avathar fork of paybas/recenttopics

  New features
  - [NEW] Display Recent Topics on viewforum (top/bottom) in addition to the index page (#178)
  - [NEW] Standalone pages: `/app.php/rt` (full) and `/app.php/rt/simple` (iframe-embeddable), with a dedicated ACP toggle independent of index display (#155)
  - [NEW] Optional advertisement / HTML block on the index page, with ACP toggle and textarea (#160)
  - [NEW] Postlove integration — like counts in the topic list when `avathar/postlove` is installed (#162); ACP toggle to enable/disable (#164)
  - [NEW] ACP toggle to show/hide date in side view (#163)
  - [NEW] `modify_ads_code` event so third-party extensions can inject advertisement content (#175)
  - [NEW] Backward-compat `paybas.recenttopics.*` event aliases — downstream extensions written against the original fork keep working (#169)
  - [NEW] Forum visibility widened: forums where the user has `f_list_topics` ("Can see topics") but not `f_read` now also appear — exposes titles to entice login while content stays gated (#182)
  - [NEW] Slovak (sk) and Swedish (sv) translations; grammar / spelling sweep across all locales
  - [NEW] `contrib/cleanup_recenttopics.sql` script for removing legacy installs

  Changes
  - [CHG] Renamed namespace from the legacy `recenttopicsav` to `recenttopics` — the "av" suffix from the paybas-era fork is no longer needed since the vendor namespace is already `avathar`
  - [CHG] Migration history squashed to a single release migration; canonical version is now `ext::RT_VERSION` (class constant), no `rt_version` row in `phpbb_config`
  - [CHG] Donate link moved from PayPal to Patreon
  - [CHG] PHP 8.1 and phpBB 3.3.0 minimum enforced via `is_enableable()` with clear error messages (#171)
  - [CHG] Removed abandoned integrations: paybas/topicprefixes (#166), imkingdavid/prefixed (#167), nickvergessen/newspage

  Fixes
  - [FIX] PHP 8.0–8.4 compatibility across the codebase (#142, #148)
  - [FIX] French language files no longer 500 on unescaped apostrophes
  - [FIX] Duplicate ad block render in pbWoW3 — use `DEFINE` for the `ADSIDE` flag so it's detectable across template scopes
  - [FIX] Standalone page loads `functions_display.php` and resolves the template path (#138, #150)
  - [FIX] User registration applies ACP default preferences (#124)
  - [FIX] "Posted in" star icon (S_USER_POSTED) now shows in the topic listing (#133)
  - [FIX] Undefined array key warning in the viewonline listener (#176)
  - [FIX] pbWoW3 top/bottom block: collapse support and column alignment (#139)
  - [FIX] Duplicate collapse buttons in pbWoW3 style
  - [FIX] Empty "Latest version:" line when the version check service is unreachable
  - [FIX] Unclosed `<span>` in UCP preferences template
  - [FIX] pbTech side-block heading matches the category-bar style
  - [FIX] Default install grants `u_rt_view` to Administrators and Global moderators in addition to REGISTERED/GUESTS — staff accounts whose primary group is not REGISTERED now see Recent Topics by default

- 2.2.15 (05/04/2021) — last release under paybas/recenttopics before the avathar fork
  - [FIX] PHP 8.0 compatibility (#142)
