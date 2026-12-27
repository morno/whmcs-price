# Changelog

All notable changes to this project will be documented in this file.

## [2.10.2] - 2026-12-27

> **Behind Cloudflare or another proxy?** After updating, go to Settings → WHMCS Price
> Settings → Advanced → Rate limiting and choose your proxy under **Visitor IP address**.
> Otherwise all visitors share the same rate limits. Other sites need to do nothing.

### Security

- **Rate limits could be bypassed**: The limits on purge-token attempts and REST
  requests trusted proxy headers such as `CF-Connecting-IP` from anyone, so a client
  could send a new made-up address with every request. The address of the connection
  is now used, unless you choose a proxy header in the new Visitor IP address setting.
  Filter `whmcs_price_rate_limit_client_id` for other setups.

### Added

- **`whmcs_price_load_default_styles` filter**: Return `false` to turn off the
  plugin's default stylesheets everywhere (blocks, shortcodes, page builders) and style
  the price displays entirely with your own CSS. See the Styling page in the wiki.
- **Structured data for prices**: Blocks, shortcodes and Elementor widgets now add
  Schema.org data (JSON-LD) in the page footer for the prices they show, so search
  engines can read them. The functions for this have existed since 2.8.0 but were never
  used. Products need both Name and Price shown. If an SEO or shop plugin already adds
  this data, turn it off with
  `add_filter( 'whmcs_price_enable_schema', '__return_false' );`.
  See `docs/structured-data.md`.

### Fixed

- **Wrong price for domain renewal and transfer**: `[whmcs tld="se" type="renew"]` and
  `type="transfer"` showed the registration price. The Shortcode Generator creates
  exactly these shortcodes.
- **Shortcode Generator showed the description**: With only Name and Price selected, the
  generated shortcode also displayed the description. `show` is now always included.
  Shortcodes already on your pages are not changed: add `show="name,price"` to them to
  hide the description.
- **Empty answers and error pages were cached as prices**: An empty answer or a
  maintenance page sent with status 200 replaced a working price for at least an hour.
  Such answers are no longer cached and the last known price is kept.
- **Cached prices disappeared when DNS failed**: The WHMCS hostname was looked up before
  the cache was read. It is now only looked up right before a request to WHMCS, which
  also makes cached pages faster.
- **Slow pages while WHMCS is down**: Every page view retried every price that was not
  cached. After a failed request, visitors no longer trigger a new one for 60 seconds.
  Background refreshes still try. Filter `whmcs_price_failure_backoff`.
- **Domain block showed "NA"**: The list of all TLDs now shows the normal unavailable
  message or your fallback price when WHMCS is down.
- **Old block styles after an update**: The block stylesheets were loaded with version
  2.8.0 and 2.9.0, so browsers could keep using an old copy. They now use the plugin
  version.
- **Wrong amount and currency in the Schema.org helpers**: `whmcs_price_schema_product()`
  and `whmcs_price_schema_domain()` read "1,499 kr" as 1.499 and called every unknown
  currency USD. Amounts are now read correctly, and nothing is output when the currency
  is unknown.
- **"-1", "0" and "Product ID Not Found" shown as prices**: WHMCS sends these when a
  billing cycle, registration period, TLD or product doesn't exist. The normal
  unavailable message or your fallback price is now shown instead. A transfer price of 0
  is still shown, since transfers can be free. If you offer free registration or renewal,
  return your own text with the `whmcs_price_domain_price` filter.
- **`[whmcs_cycles]` never showed any prices**: The quotes in WHMCS's answer are escaped,
  which the plugin didn't handle. Clear the cache after updating to see the prices at once.
- **Setup fee for the wrong billing cycle**: For the same reason, a product with several
  billing cycles showed the first cycle's setup fee for all of them.
- **Backslashes in names and descriptions**: `It\'s` is now shown as `It's`.
- **Empty "Setup Fee:" line**: Cards and the Pricing Grid no longer show the setup fee
  label for products or billing cycles without a setup fee.
- **Card prices in the shortcode**: `[whmcs style="cards"]` now shows the price in the
  same large style as the block and Elementor.
- **Line breaks in product descriptions**: Lines were joined together ("75GB100 FTP
  accounts"), and block cards showed `<br />` as text. Line breaks are now kept.
- **Uninstall**: The `whmcs_price_last_purge` option is now removed.
- **Instructions for replacing the purge token**: The Advanced tab said to click Generate,
  but that button is only shown when no token is saved. The text now gives the right steps.

### Changed

- **Shorter wait for visitors**: Requests to WHMCS during a page view time out after
  5 seconds instead of 15. Background refreshes and WP-CLI still wait 15 seconds.
  Filter `whmcs_price_request_timeout`.
- **Outage alerts**: Alerts are now also sent when the WHMCS hostname can't be resolved,
  when WHMCS returns a web page instead of prices, and when `[whmcs_cycles]` can't
  fetch prices.
- **Supported versions**: Only 2.10.x gets security updates from now on. Versions before
  2.10 have reached end of life. See `SECURITY.md`.

### Removed

- **Unused files**: `includes/blocks.php` and the `index.css` file in both block folders,
  which were never loaded, and the bundled Swedish translation from February, which
  WordPress never loaded either. Translations come from translate.wordpress.org.

## [2.10.1] - 2026-11-28

### Added

- **Billing period switcher**: Visitors can switch between billing cycles (e.g.
  monthly / annually) on the Cards and Pricing Grid styles without reloading the page.
  Block: Display Style → "Billing period switcher". Shortcode:
  `[whmcs pid="1,2" bc="1y" style="cards" toggle="1m,1y"]`. Prices for every offered
  cycle are rendered from the normal cache, so switching makes no requests. Uses the
  Interactivity API (WordPress 6.5+); without JavaScript the configured cycle is
  shown. Available in the block, the Elementor widget and the shortcode. (#27)

### Changed

- **Elementor widgets render through the blocks**: The Elementor product and domain
  widgets now render with the block's own `render.php`, so their HTML, features and
  defaults are identical to Gutenberg. They gain the Currency setting and the billing
  period switcher, use the same labels and option lists as the block editor, and no
  longer load the stylesheet twice. A parity test fails if a block setting is missing
  from a builder widget. See `docs/page-builders.md`.
- **Domain block**: The Per-Period Breakdown setting is now in the block sidebar. The
  attribute existed but could only be set in Elementor.

### Fixed

- **Elementor domain widget**: On a newly added widget the Transaction Type setting was
  hidden until "Show all transaction types" was toggled on and off.

## [2.10.0] - 2026-11-28

### Added

- **Stale-while-revalidate caching**: When a cached price expires it is still served
  for a stale window (default 2 × cache TTL) while WP-Cron fetches a fresh copy in
  the background. Visitors no longer wait for WHMCS, no longer see "NA" while another
  request holds the fetch lock, and keep seeing the last known price if WHMCS is down.
  Filter `whmcs_price_max_stale_age`. (#15)

- **Cache warming**: Optional WP-Cron job (Settings → Performance) that refreshes
  prices visitors actually view before they expire, every 5 min, 15 min or hourly.
  New `wp whmcs-price cache warm [--due-only]`; next run shown in the dashboard
  widget. (#16)

- **WHMCS webhook**: `POST /wp-json/whmcs-price/v1/webhook/invalidate` clears the
  cache for one product (`product:5`) or TLD (`domain:se`) the moment it changes in
  WHMCS, authenticated with the Cache Purge Token. Includes a ready-to-use WHMCS hook
  file (`docs/whmcs-hook/mornolink_whmcs_price.php`, also attached to GitHub
  releases). (#17)

- **WPML and Polylang**: Optional WHMCS currency per language (Settings → Connection),
  or a fixed currency per block / shortcode (`currency="2"`), REST request or
  ability. The fallback price and promo notice text can be translated with WPML
  String Translation or Polylang. (#20)

- **Abilities API** (WordPress 6.9+): `whmcs-price/get-product-price` and
  `whmcs-price/get-domain-price` let AI agents and other plugins read live prices. (#22)

- **Block design supports**: Text and background colour, margin, padding and
  wide/full alignment on both blocks, plus an inserter preview that doesn't call
  WHMCS. (#23)

- **Block patterns**: Six ready-made pricing layouts in a new "WHMCS Pricing" pattern
  category. (#21)

### Changed

- **Accessibility (WCAG 2.1 AA)**: Table headers with `scope`, cards as labelled
  `<article>` elements (heading level filterable via `whmcs_price_card_heading_level`),
  named groups for the grid and domain badges, spoken text for "/mo" and "/yr", and
  colours that meet AA contrast on light and dark themes. (#19)

- **Plugin header**: "Tested up to" is now declared only in readme.txt, as required
  by Plugin Check.

- **Developer tooling**: PHPUnit test suite, and CI that lints and tests on PHP 8.1,
  8.3 and 8.6. (#24, #25)

### Fixed

- **PHP 8.1**: Fatal error on PHP 8.1 caused by a `true` return type (only valid
  from PHP 8.2), although the plugin requires PHP 8.1.

- **Price filters on cached values**: `whmcs_price_product_data` and
  `whmcs_price_domain_price` now also run when the price comes from cache, not only
  right after a fetch.

- **Domain block per-period display**: With "per period" enabled the domain block and
  Elementor domain widget printed the HTML tags as text, and showed "NA" instead of
  the unavailable message when WHMCS was down.

- **Uninstall**: Cached prices, fetch locks and the cache version option were left in
  the database since 2.9.0. They are now removed.

- **Multisite**: Code that switches between sites within one request could show one
  site's prices on another. (#18)

- **Plugin Check**: Block wrapper attributes are escaped, and other coding-standard
  findings are resolved.

## [2.9.2] - 2026-11-26

### Changed

- **WordPress 7.2 compatibility**: Reviewed the plugin against the WordPress 7.2
  Field Guide (client-side media processing, `@wordpress/components` migration to
  SCSS Modules, Abilities and Interactivity API updates, REST API changes, inline SVG
  admin icons, jQuery Migrate 3.6 and PHP 8.6 support). No code changes were required.
  `Tested up to` is now 7.2.

- **Build tooling**: Updated `@wordpress/scripts` from 34.1.0 to 37.2.0 and rebuilt
  the block assets in `blocks/build/`. No functional changes to the blocks.

- **Version metadata**: Synced the `version` field in
  `blocks/whmcs-price-product/package.json` (was 2.3.0) with the plugin version.

## [2.9.1] - 2026-08-19

### Fixed

- **Cache Purge Token: misleading error when partially cleared**: When a token was
  shortened below the 16-character minimum (e.g. by partially deleting the field), the
  previous token was silently preserved and the error message read "Token not saved".
  This made it look like the field had been cleared when the old token was in fact
  still active. The error message now states explicitly that the previous token is
  still active and explains how to remove it.

- **Missing translator comments on plural strings**: Added `translators:` comments
  above three `_n()` calls in `includes/settings.php` that render human-readable
  durations ("%d day", "%d hour", "%d minute"). Resolves three
  `WordPress.WP.I18n.MissingTranslatorsComment` errors reported by Plugin Check and
  helps translators understand the placeholder context.

- **Elementor widgets overlapped when placed in the same Container**: The wrapper
  divs `.whmcs-product-display` and `.whmcs-domain-display` had no CSS of their own —
  only the inner tables did. Inside a flex-based parent (Elementor Container,
  Gutenberg group with flex layout, or any theme wrapper using `display: flex`), the
  widgets could not shrink below their intrinsic content width and rendered on top of
  each other. Added explicit wrapper rules (`display: block`, `width: 100%`,
  `min-width: 0`, `box-sizing: border-box`, `overflow-x: auto`) so both widgets
  behave as well-formed flex items. Wide tables now get a horizontal scrollbar on
  narrow viewports instead of breaking surrounding layout. Applied to both source
  CSS (`blocks/whmcs-price-*/styles.css`) and compiled build CSS
  (`blocks/build/whmcs-price-*.css` and RTL variants).

### Changed

- **Cache Purge Token field uses `autocomplete="new-password"`**: The previous
  `autocomplete="off"` was ignored by Chrome and Safari on password inputs, allowing
  the browser's password manager to repopulate the field after the user cleared it.
  `new-password` is the standardised hint browsers respect for credential-setting
  fields.

- **Clear button on Cache Purge Token**: When a token is configured, a Clear button
  is shown alongside Show. It empties the field on click; the user still has to click
  Save Changes to apply the removal.

- **Tested up to WordPress 7.1**: Previously 7.0. Full compatibility verified against
  the 7.1 release candidate — both Gutenberg blocks (`whmcs-price/product`,
  `whmcs-price/domain`) already ship with `apiVersion: 3` required by the iframe-based
  editor in block themes, and no code changes were needed. React 19 support ships with
  7.2 (December), more testing needed for 7.2.

## [2.9.0] - 2026-05-17

### Added

- **Cache purge REST endpoint**: POST /wp-json/whmcs-price/v1/purge-cache triggers a
  cache clear from WHMCS hooks, n8n, Zapier, or any external system. Requires a secret
  token configured under Settings -> Advanced -> Cache Purge Token. Supports optional
  scope parameter (all, product, domain).

- **Site Health integration**: Two direct checks added to Tools -> Site Health:
  WHMCS URL configured, and WHMCS connection + feed responding.

- **Object cache support**: Prices now stored in Redis/Memcached (wp_cache) in addition
  to transients, with automatic fallback on sites without object cache. Cache clear via
  Admin Bar, WP-CLI, dashboard widget, and REST purge endpoint all flush both layers.

- **Block Variations**: Five presets in the Gutenberg block inserter:
  Hosting Card, Pricing Grid, Monthly Table (product) and Domain Badge,
  Domain Comparison (domain).

- **Shortcode Generator**: New tab in Settings with a live UI for building [whmcs]
  and [whmcs_cycles] shortcodes without memorising attribute names. Product and domain
  modes, all fields, live preview, and copy button.

- **Promo code notice**: Admins can configure a campaign code and text under
  Settings -> Notifications. The notice (e.g. "Use code HOSTING20 for 20% off")
  is displayed below prices in all rendering styles -- shortcode, Gutenberg block,
  and Elementor widget -- for products, domains, or both. Uses {code} placeholder.

- **Domain block per-period breakdown**: The domain Gutenberg block now supports the
  perPeriod attribute (month/week/day), matching the product block and shortcode.

- **Elementor domain widget per-period breakdown**: Per-Period Breakdown control added
  to the domain Elementor widget, matching the product widget.

- **Shortcode display style**: The [whmcs] shortcode now accepts a style attribute
  (table, cards, grid) for product pricing, matching the Gutenberg block and Elementor
  widget. Default is table for full backwards compatibility.

- **[whmcs_cycles] shortcode**: New shortcode that renders all available billing cycles
  and prices for a product in one call, without specifying each cycle manually. Uses
  productpricing.php feed. Supports style attribute (table, cards, grid).

- **WHMCS_Price_API::get_all_product_cycles()**: New public static method that parses
  productpricing.php and returns all billing cycles with a non-zero price as an
  associative array. Reuses the existing productpricing.php cache.

- **Cache purge token revoke guidance**: Inline notice under Settings -> Advanced
  explains how to rotate or disable a compromised purge token, with a link to the
  GitHub wiki (REST API and FAQ pages).

- **Configurable rate limiting (Settings -> Advanced)**: Admins can tune all
  security throttles without code:
  - Purge success cooldown (seconds between successful cache purges; default 5)
  - Purge failed-auth limit (max wrong tokens per IP per window; default 10/60s)
  - REST API rate limit (optional; default off) with max requests, window, and
    optional "cache misses only" mode so cached reads stay unlimited

### Security

- **Cryptographically secure token generation**: The "Generate" button under
  Settings -> Cache Purge Token now uses `crypto.getRandomValues()` instead of
  `Math.random()`. Produces 192 bits of entropy (48 hex characters). `Math.random()`
  is not cryptographically secure and should not be used for shared secrets.

- **Minimum token length enforced (16 characters)**: The Cache Purge Token must be
  at least 16 characters (letters, digits, hyphen, underscore). Shorter tokens are
  rejected with a settings error rather than silently saved. Existing token is
  preserved if a new candidate fails validation, so the endpoint cannot be
  accidentally disabled by a bad save.

- **Rate limiting on the cache purge REST endpoint**: Configurable cooldown
  between successful purges (default 5 seconds). Returns HTTP 429 with a
  `Retry-After` header when throttled. Also rate-limits failed token attempts
  per IP (default 10 per 60 seconds) to block brute-force guessing. All limits
  are adjustable under Settings -> Advanced -> Rate limiting. Filterable via
  `whmcs_price_purge_min_interval` and `whmcs_price_security_settings`; set
  any limit to 0 to disable.

- **DNS fail-closed for WHMCS URL**: Hostnames that do not resolve (empty DNS
  answer or `gethostbyname` failure) are now rejected. Closes an SSRF gap where
  unresolved hosts were previously accepted.

- **REST read rate limiting**: Optional per-IP limits on GET `/product` and
  `/domain` with HTTP 429 and `Retry-After`. Configurable in admin; disabled by
  default for backwards compatibility.

- **Site Health probe now SSRF-validated**: The Tools -> Site Health connection
  test now reaches WHMCS via `WHMCS_Price_API::get_url()`, which rejects private
  IPs, cloud-metadata endpoints, non-443 ports, and plain HTTP. Previously the
  probe read the raw option and bypassed this validation; an admin who set an
  internal URL could probe internal hosts through Site Health.

- **Allowlisting in the domain block render path**: `transactionType` and
  `displayStyle` attributes are now validated against known values
  (register/renew/transfer; table/badge/inline) before render. Defense in depth
  against any path that bypasses the editor's attribute schema (REST insertion,
  legacy post content). Matches the product block's existing behaviour.

- **Cache Purge Token field is now `type="password"`**: With a Show/Hide toggle.
  Protects against shoulder-surfing on the Settings page.

### Fixed

- **Promo code settings not saving**: Promo fields are now sanitized on the
  Notifications tab (where they are displayed) instead of the Advanced tab.

- **Purge token preserved on validation error**: When a too-short token is
  rejected, the previously saved token is read from stored options correctly.

- **Cache purge now works on persistent object cache backends**: The REST
  endpoint, admin bar button, WP-CLI `cache clear` command, and admin bar action
  previously enumerated transients via `SELECT FROM wp_options LIKE ...`, which
  returns zero rows on sites with Redis or Memcached because transients live in
  cache, not the database. Purge silently succeeded with `cleared: 0` while stale
  prices continued to be served. Replaced with a versioned-key strategy: every
  cache entry is prefixed with the current cache version (stored in the new
  `whmcs_price_cache_version` option), and purge bumps the version in one atomic
  `update_option()` call. Works identically on database transients and persistent
  object caches; old entries become unreachable and expire naturally via their
  TTL. No key inventory, no SQL LIKE queries, O(1) regardless of cache size.

- **Atomic cache stampede lock**: `acquire_lock()` previously used
  `get_transient()` followed by `set_transient()` -- a non-atomic check-then-set
  that allowed two concurrent requests to both see the slot empty, both write
  the lock, and both hammer WHMCS. Now uses `wp_cache_add()` (atomic SETNX on
  Redis/Memcached) on sites with persistent object cache, or `add_option()`
  (atomic via the UNIQUE constraint on `option_name`) on sites without. Stale
  locks from crashed processes are detected and reclaimed via an `expires_at`
  timestamp encoded in the value. Pre-existing race condition since 2.3.1.

- **JS translations now load on deployed installs**: `wp_set_script_translations()`
  was wrapped in an `is_dir($lang_dir)` check pointing at the bundled
  `languages/` folder, but that folder is excluded from the SVN deploy (since
  2.8.0). On every wp.org install the check failed and block editor sidebar
  strings were never translated. The check is removed; WordPress now falls back
  to `WP_LANG_DIR/plugins/` where wp.org language packs are installed.

- **Dashboard widget no longer reports misleading zeros**: On sites with a
  persistent object cache, the widget previously showed "0 cached entries" and
  "No cache" regardless of actual cache state, because the SQL counts ran
  against `wp_options` where the data does not live. Now detects
  `wp_using_ext_object_cache()` and shows "--" with an explanatory note. SQL
  counts also use the versioned-key prefix so they remain accurate on
  database-only sites.

- **Operational Status panel in Settings**: Same fix as the dashboard widget.
  Distinguishes "no cache yet" from "data is in object cache, not measurable here".

- **WP-CLI `cache status` on object cache sites**: Same fix; shows
  "-- (object cache)" instead of zeros. Adds a `Cache version` row to make the
  current version visible without inspecting the database.

### Changed

- **REST purge response format**: Changed from
  `{cleared: N, message: "N cache entries cleared"}` to
  `{purged: true, cache_version: N, scope, message}` on success. Throttled
  requests now return HTTP 429 with
  `{purged: false, retry_after: N, message}` and a `Retry-After` header.
  Integrations that inspect the `cleared` field need updating. Not a regression
  for end users since 2.9.0 has not shipped.

- **`WHMCS_Price_API::get_url()` is now public**: Previously private. Allows
  Site Health and future subsystems to reuse the SSRF-validated URL instead of
  reading raw options.

- **Lock storage moved off transients**: Cache stampede locks are no longer
  stored via `set_transient()`. On persistent object cache sites they live in
  the new `whmcs_price_locks` cache group with a 10-second TTL. On sites without
  object cache they are stored as plain options named `lock_whmcs_*` (autoload
  off) with an `expires_at` timestamp encoded in the value. Old
  `_transient_lock_whmcs_*` entries from earlier 2.9.0 dev builds become
  orphaned and expire within 10 seconds; no migration needed.

- **`uninstall.php` cleans new state**: Removes the `whmcs_price_cache_version`
  option, the `whmcs_price_last_purge` option (rate-limit bookkeeping), and any
  remaining `lock_whmcs_*` options.

## [2.8.0] - 2026-04-01

### Added

- **Pattern Overrides support for Gutenberg blocks (WordPress 7.0)**: Both the
  Product Price and Domain Price blocks now support synced pattern overrides via
  the WordPress 7.0 Block Bindings API. Attributes `pid` and `billingCycle`
  (product block) and `tld` and `regPeriod` (domain block) are registered as
  overridable - allowing site editors to build synced patterns where each
  instance shows a different product or domain without duplicating the pattern
  structure.

- **REST API endpoints**: `GET /wp-json/whmcs-price/v1/product/{pid}` and
  `/domain/{tld}` for headless WordPress and JavaScript price loaders.
  Served from the same transient cache as shortcodes and blocks.

- **Dashboard widget**: Cache status widget on the WordPress admin dashboard
  showing cached entry count, active locks, earliest expiry, and a clear-cache button.

- **Fallback price**: New "Fallback Price" setting (Advanced tab) shown instead
  of "Pricing unavailable" when WHMCS cannot be reached.

- **Developer filters**: `whmcs_price_product_data`, `whmcs_price_domain_price`,
  `whmcs_price_fallback_price`, and `whmcs_price_unavailable_label` for
  customizing returned values and labels.

- **`Requires Plugins` header**: Declared in plugin header for future use.

- **WP-CLI support**: `wp whmcs-price cache status|clear` and `wp whmcs-price price product|domain`

- **Schema.org JSON-LD**: `whmcs_price_schema_product()` and `whmcs_price_schema_domain()` helpers for structured data output.

- **Block editor translations**: `wp_set_script_translations()` registered for both blocks - sidebar strings are now translatable.

- **Multisite Network Admin**: Network Admin overview page listing all sites with their WHMCS URL and settings links.

### Changed

- **Block registration moved to `includes/gutenberg/blocks.php`**: Consistent
  with the `includes/elementor/` structure. No functional change.

- **`Domain Path` header removed**: The plugin relied on WordPress.org language
  packs for translations. The `languages/` folder is excluded from the SVN
  deploy and was causing a plugin check warning. Removing the header resolves
  the warning. `Text Domain` is retained.

## [2.7.3] - 2026-03-28

### Fixed

- **Elementor 500 error on save**: `\Elementor\Plugin::$instance->editor` is not
  initialized during Elementor's AJAX save request. Calling `is_edit_mode()` on a
  null object caused a PHP fatal error and a 500 response. Added `isset()` guard
  before the method call in `product-price-widget.php`.

- **Yoda conditions in `class-whmcs-api.php`**: The two remaining `$response_code !== 200`
  comparisons in `get_product_data()` and `get_all_domain_prices()` corrected to
  `200 !== $response_code`, consistent with WordPress Coding Standards and the rest
  of the class.
- **Non-greedy regex in `unwrap_response_body()`**: Changed `(.*)` to `(.*?)` to
  reduce backtracking risk on large or malformed WHMCS responses.

- **`per` parameter validated at shortcode entry point**: The `per` shortcode attribute
  is now validated against the allowlist (`month`, `week`, `day`) immediately after
  `shortcode_atts()`, ensuring all downstream code receives a clean value regardless
  of how the shortcode is invoked.

- **Unused `$screen` variable removed from `uninstall.php`**: A leftover variable
  from an earlier draft was defined but never used.

- **`clear_whmcs_cache()` now has its own capability check**: Added
  `current_user_can( 'manage_options' )` guard as a defensive measure in case
  the method is called from a future code path without the outer nonce/capability check.

- **Shortcode all-TLD output missing CSS wrapper**: The `[whmcs]` shortcode fallback
  (no TLD specified) returned raw WHMCS HTML without the `whmcs-domain-all` wrapper
  div, so the CSS selector `.whmcs-domain-all table` never matched and the table
  rendered without styles. Also added `wp_enqueue_scripts` to load block CSS on
  pages using shortcodes only.

### Changed

- **`whmcspr_` method prefix corrected**: Three methods in `settings.php` used the legacy `whmcspr_` prefix instead of the plugin-standard `whmcs_price_` prefix. `whmcspr_plugin_page` * `whmcs_price_plugin_page`, `whmcspr_admin_page` → `whmcs_price_admin_page`, `whmcspr_init` * `whmcs_price_settings_init`. No functional change.

- **Settings class not loaded during AJAX**: `is_admin()` guard updated to
  `is_admin() && ! wp_doing_ajax()` so WHMCSPrice is not instantiated during
  AJAX requests where admin UI is not needed.

- **Shortcode CSS enqueued lazily**: Block CSS files are now registered on
  `wp_enqueue_scripts` but only enqueued and printed when the `[whmcs]`
  shortcode actually renders on a given page.

## [2.7.2] - 2026-03-23

### Fixed

- **WordPress Coding Standards**: `class-whmcs-api.php` previously mixed 4-space
  indentation (top of file) with tabs (rest of file). All indentation is now tabs
  throughout, consistent with WordPress Coding Standards. Non-Yoda comparisons
  (`$cached !== false`) corrected to Yoda form (`false !== $cached`). Missing spaces
  in function calls (`get_option('...')` → `get_option( '...' )`) corrected.
  `shortcode.php` missing spaces in `if` and `foreach` statements corrected.

- **`wait_for_cache()` reduced from 2s to 450ms**: The maximum wait time when a
  concurrent process holds a fetch lock was reduced from 2 seconds (8 x 250ms) to
  450ms (3 x 150ms). This limits the impact on PHP-FPM worker availability on
  shared hosting while still resolving the common case where a `ServerSideRender`
  REST request arrives shortly after the main page request has begun fetching.

- **`uninstall.php` cleaned up**: Removed obsolete user meta keys that belonged to
  the postbox-based settings layout removed in v2.7.0 (`whmcs_price_settings_mode`,
  `closedpostboxes_*`, `metaboxhidden_*`, `meta-box-order_*`, `screen_layout_*`).
  Only `whmcs_price_active_tab` is now removed on uninstall.

## [2.7.1] - 2026-03-19

### Fixed

- **`wp_unslash()` added before `sanitize_key()`**: The active tab value read from
  `$_GET['tab']` in `settings.php` now correctly passes through `wp_unslash()` before
  sanitization, following WordPress Coding Standards for all superglobal input.

- **`get_block_wrapper_attributes()` no longer double-escaped**: Both `render.php` files
  previously wrapped the function's output in `wp_kses_post()`. The function already
  runs `esc_attr()` internally on all attribute values, making the outer escaping both
  redundant and incorrect — `wp_kses_post()` is an HTML content filter, not an attribute
  escaper, and could strip valid attributes such as `data-*`. Output is now echoed
  directly as recommended in the WordPress developer reference.

- **Settings page no longer loses values when switching tabs**: `sanitize()` previously
  started with an empty array and wrote default values for all fields on every save.
  Since each tab only submits its own fields, saving one tab silently reset all other
  tabs to their defaults (e.g. saving Connection cleared Cache Duration back to 1 hour).
  The function now loads the existing saved values as a base and uses a hidden `_tab`
  field in each tab's form to update only the fields that belong to the active tab.

- **Request-level in-memory cache added to `WHMCS_Price_API`**: A static `$request_cache`
  property now stores results for the duration of the current PHP process. When multiple
  shortcodes, blocks, or Elementor widgets on the same page request the same data, only
  the first call hits the WordPress transient (database) or WHMCS - all subsequent calls
  within the same request are served from memory. This eliminates duplicate WHMCS feed
  requests that occurred when `ServerSideRender` REST calls ran shortly after the main
  page request before the transient cache was warmed.

## [2.7.0] - 2026-03-17

### Added

- **Third-party page cache flushing**: `whmcs_price_flush_page_cache()` in
  `includes/class-whmcs-price-helpers.php` is now called automatically at the end
  of `clear_whmcs_cache()` in `settings.php`. When an admin clears the WHMCS price
  cache, supported page cache plugins are flushed in the same operation so visitors
  immediately receive fresh prices without waiting for their page cache to expire.

  Covers 18 integrations across two patterns:

  **Action-hook based** (safe to fire regardless of whether the plugin is active):
  - LiteSpeed Cache - `litespeed_purge_all`
  - Hummingbird - `wphb_clear_page_cache`
  - Breeze (Cloudways) - `breeze_clear_all_cache`
  - NitroPack - `nitropack_integration_purge_all`
  - Swift Performance - `swift_performance_after_clear_all_cache`
  - Cache Enabler (KeyCDN) - `cache_enabler_clear_complete_cache`
  - Cachify - `cachify_flush_cache`
  - Pantheon - `pantheon_cache_flush`
  - FlyingPress - `flying_press_purge_all`

  **Function/class based** (guarded with `function_exists` / `class_exists` +
  `method_exists` before calling):
  - WP Rocket - `rocket_clean_domain()`
  - WP Fastest Cache - `wpfc_clear_all_cache()`
  - W3 Total Cache - `w3tc_flush_all()`
  - WP Super Cache - `wp_cache_clear_cache()`
  - SG Optimizer (SiteGround) - `sg_cachepress_purge_cache()`
  - Autoptimize - `autoptimizeCache::clearall()`
  - Comet Cache - `comet_cache::clear()`
  - WP Engine (MU plugin) - `WpeCommon::purge_memcached()` + `purge_varnish_cache()`
  - Kinsta (MU plugin) - `kinsta_cache_purge_all_cache()`

  `do_action('whmcs_price_after_flush_page_cache')` fires at the end for custom
  integrations not covered above. `wp_cache_flush()` is intentionally excluded as it
  flushes the shared object cache (Redis/Memcached) which could affect other plugins
  or sites. Cloudflare is excluded as their WordPress plugin exposes no stable PHP API.

- **Outage e-mail notifications**: The plugin now sends an admin e-mail when WHMCS
  pricing data becomes unreachable. A transient-based circuit-breaker ensures at most
  one notification is sent per outage window (6 hours). When WHMCS recovers and the
  next request succeeds, the circuit-breaker resets so a subsequent outage will trigger
  a fresh alert.

  New helpers in `includes/class-whmcs-price-helpers.php`:
  - `whmcs_price_notify_outage( string $error_context )` - sends the notification and
    sets the circuit-breaker transient. Called on every `WP_Error` or non-200 HTTP
    response across all four API methods in `class-whmcs-api.php`.
  - `whmcs_price_clear_outage()` - deletes the circuit-breaker transient. Called on
    every successful WHMCS response so future outages trigger a new notification.

- **Notifications settings section**: A new **Notifications** tab has been
  added to the settings page between the Performance and Advanced tabs. Controls:
  - **Outage Alerts** checkbox - enable or disable e-mail notifications (on by default).
  - **Alert Address** - e-mail address to notify; defaults to the site admin address.
  - An inline warning banner is shown in the tab when an outage is currently active
    (circuit-breaker transient is set), giving admins immediate visibility in the
    WordPress dashboard without needing to check the front end.

- **`whmcs_price_unavailable_html()`**: New helper in
  `includes/class-whmcs-price-helpers.php` that returns a styled, translatable
  `<span class="whmcs-price-unavailable">` element. Used by all render paths when
  WHMCS returns `'NA'` for a data field.

- **Redesigned settings page UI**: The settings page has been rebuilt following
  standard WordPress admin conventions (same pattern as WooCommerce, Yoast, etc.):
  - **Tabbed navigation** - Connection, Performance, Notifications and Advanced are
    separated into tabs using WordPress's native `nav-tab-wrapper` styling. The active
    tab is saved per user and restored on next visit.
  - **Sidebar cards** - Operational Status, Product Pricing reference and Domain
    Pricing reference are displayed as sidebar panels using WordPress's native `.card`
    class, placed to the right of the main form.
  - The previous postbox-based layout with custom drag-and-drop and column controls
    has been removed in favour of this simpler, more familiar approach.

### Changed

- **Configurable CDN/proxy cache bypass**: A new **Bypass CDN Cache** checkbox
  in Settings * Connection controls whether `Cache-Control: no-cache` and
  `Pragma: no-cache` are sent with every outgoing request to WHMCS. Disabled by
  default - most WHMCS installations are not affected since Cloudflare does not
  cache dynamic PHP responses unless explicitly configured to do so. Enable if your
  WHMCS server sits behind a CDN or reverse proxy that is set up to cache PHP feeds,
  to ensure price updates are visible immediately regardless of the CDN cache TTL.

- **Frontend renders a friendly message instead of `'NA'`**: All three output paths
  (shortcode, Gutenberg block, Elementor widget) across all display styles (Table,
  Cards, Grid) now render `whmcs_price_unavailable_html()` in place of the raw `'NA'`
  string that WHMCS_Price_API returns on failure. The `<span>` element can be styled
  via `.whmcs-price-unavailable` in theme CSS.

- **Gutenberg blocks now show a live price preview in the editor**: Both the Product
  Price and Domain Price blocks use `ServerSideRender` (`@wordpress/server-side-render`)
  to render the actual server-side output directly in the block editor canvas — the same
  data path as the frontend, served from the transient cache. The `REST_REQUEST` guard
  that previously blocked all editor previews has been removed; only `DOING_AUTOSAVE`
  is now skipped. All existing input validation and allowlists in `render.php` remain
  unchanged.

- **`Requires at least` raised to 6.4**: The minimum WordPress version has been updated
  from 6.0 to 6.4, which is the baseline for `apiVersion: 3` blocks and `ServerSideRender`
  stability. `Tested up to` is now 7.0.

- **`uninstall.php` cleans up user meta**: The uninstall routine now also removes all
  per-user preferences stored by the plugin (`whmcs_price_active_tab`,
  `whmcs_price_settings_mode`, and WordPress's own screen meta for the settings page)
  so no orphaned rows remain in `wp_usermeta` after deletion.

## [2.6.0] - 2026-03-07

### Added

- **Operational Status box in settings sidebar**: Added a new diagnostics postbox on the
  settings page sidebar that provides a read-only overview of the plugin’s local cache
  state. It shows the number of cached entries, active lock transients (stampede
  protection), and the nearest/farthest cache expiry windows. This is based on existing
  WordPress transients stored in `wp_options` and does **not** trigger any outbound
  WHMCS request.

- **Per-period price breakdown** (`per="month|week|day"`): All output modules
  (shortcode, Gutenberg block, Elementor widget) now support an optional
  `per` / `perPeriod` parameter that displays the full price alongside a
  per-period breakdown. Example output: `$99.00/yr ($8.25/mo)`.
  Works with all billing cycles and multi-year domain registrations.

  Shortcode examples:
  ```
  [whmcs pid="1" bc="1y" show="name,price" per="month"]
  [whmcs tld="se" show="register,renew" per="month"]
  ```

- **`includes/class-whmcs-price-helpers.php`** - New shared helpers file loaded
  by `whmcs_price.php` before all other modules. Contains rendering and
  formatting utilities available to shortcodes, blocks, and Elementor widgets
  without duplication. New output modules can consume these helpers immediately.
  Currently provides:
  - `whmcs_price_format_per()` - per-period price formatting

- **`WHMCS_Price_API::divide_price()`** - New static method that divides a raw
  WHMCS price string by a given divisor while preserving the currency symbol.
  Handles common WHMCS price formats: `$9.99`, `€12.50`, `99.00 kr`, `9,99 kr`.

- **`WHMCS_Price_API::billing_cycle_months()`** - New static method that returns
  the number of months in a given WHMCS internal billing cycle string
  (e.g. `"annually"` → `12`).

- **Domain shortcode multi-type support** (`show="register,renew"`): The `[whmcs]`
  shortcode now accepts a comma-separated list of transaction types in the `show`
  parameter, rendering a comparison table. Previously only one type at a time was
  supported. Fully backwards compatible - existing single-type shortcodes are
  unaffected.

- **Setup Fee support** (`show="setupfee"`): All output modules (shortcode, Gutenberg
  block, Elementor widget) now support displaying the WHMCS one-time setup fee as an
  explicit column or field. Setup fee is fetched separately from `productpricing.php`
  and is only shown when explicitly requested - it is never displayed automatically
  alongside the price.

  Shortcode example:
  ```
  [whmcs pid="1" bc="1y" show="name,price,setupfee"]
  ```

  In Gutenberg, tick **Setup Fee** in the Display Columns panel. In Elementor, select
  **Setup Fee** from the Display Columns list. In the cards view, the setup fee label
  and value are rendered above the description regardless of the order selected.

- **`WHMCS_Price_API::get_product_setup_fee()`** — New public static method that fetches
  the setup fee for a given product ID and billing cycle from `productpricing.php`. The
  full pricing feed is cached per PID so all billing cycles share a single HTTP request.
  Returns the formatted setup fee string (e.g. `100 kr`) or an empty string if the fee
  is zero or unavailable.

- **`whmcs_price_strip_setup_fee()`** — New helper function in
  `class-whmcs-price-helpers.php` that strips the embedded setup fee suffix WHMCS
  sometimes appends to the `productsinfo.php` price response (e.g. `"999 kr + 100 kr"`
  → `"999 kr"`). Applied to all price fields before rendering across shortcode, block,
  and Elementor to prevent the fee from appearing twice or in the wrong place.


### Security

- **Tightened remote HTML allowlist**: All three output paths that render the
  WHMCS all-domains feed (`shortcode.php`, `blocks/whmcs-price-domain/render.php`,
  `includes/elementor/widgets/domain-price-widget.php`) now use a strict
  `wp_kses()` allowlist limited to table and list elements (`table`, `thead`,
  `tbody`, `tfoot`, `tr`, `th`, `td`, `ul`, `li`, `p`, `strong`, `small`,
  `span`). Previously `wp_kses_post()` was used, which permits a much broader
  set of tags including `<a>`, `<img>`, and `<iframe>`. This reduces the blast
  radius if the configured WHMCS endpoint were ever compromised or misconfigured.

- **Hardened HTTP request arguments**: `get_request_args()` in `class-whmcs-api.php`
  now passes four additional arguments to `wp_remote_get()`:
  - `redirection => 0` — redirects are never followed, preventing an attacker
    from redirecting the plugin to an internal endpoint after initial validation.
  - `reject_unsafe_urls => true` — enables WordPress’s own built-in SSRF filter
    on top of the existing manual host checks.
  - `sslverify => true` — enforces valid TLS certificate verification (explicit,
    not relying on the WordPress default which can be overridden by filters).
  - `limit_response_size => 1048576` — caps the response at 1 MB to prevent a
    runaway WHMCS feed from exhausting PHP memory.

- **Hardened `clean_response()` parser**: Replaced two chained `preg_replace()`
  calls that naively stripped `document.write(\'` and `\');` from anywhere in the
  string with a single anchored regex (`/^document\.write\(\'(.*)\'\);$/s`). The
  new pattern only unwraps the JS wrapper when it spans the entire response,
  rejecting malformed or unexpected payloads instead of silently passing them
  through. `wp_kses_no_null()` is now applied to the result to strip null bytes.
  Empty or non-string responses return `'NA'` immediately.

- **DNS-resolution SSRF check**: `get_url()` in `class-whmcs-api.php` now resolves
  the configured hostname via `dns_get_record()` and rejects the URL if any A or
  AAAA record points to a private or reserved IP address. The previous hostname-only
  checks could be bypassed via DNS rebinding or CNAME chains pointing to internal
  infrastructure. Only applies to non-IP hostnames; direct IP inputs are still
  validated by the existing `FILTER_FLAG_NO_PRIV_RANGE` check. A `function_exists()`
  guard skips the check silently on environments where `dns_get_record()` is
  unavailable. The type argument uses bitwise OR (`DNS_A | DNS_AAAA`) and the call
  is silenced with `@` + guarded with `is_array()` to handle error returns safely.

- **Strict output escaping in product table**: In `shortcode.php`, the product
  table now uses `esc_html( wp_strip_all_tags() )` for `name` and `description`
  columns. Previously all three columns used `wp_kses()` with a `<span>` allowlist,
  meaning remote WHMCS data could influence HTML structure even in plain-text fields.
  Only the `price` column retains `wp_kses()` since WHMCS may wrap currency values
  in `<span>` elements for styling.

- **Block credentials and non-standard ports in WHMCS URL**: `get_url()` in
  `class-whmcs-api.php` now rejects URLs that contain embedded credentials
  (`https://user:pass@host`) or a port other than 443. Neither serves a legitimate
  purpose for a WHMCS feed URL and both widen the SSRF attack surface unnecessarily.

- **Debug log no longer records raw response data**: All `debug_log()` calls that
  previously logged the fetched value (`'value' => $data`) or the first 100
  characters of the all-domains feed now log only the data length
  (`'length' => strlen( $data )`). This prevents response content from leaking
  into debug logs on shared or multi-tenant environments.

- **Consistent output escaping across all product display styles**: The table, cards,
  and grid views in `blocks/whmcs-price-product/render.php` and
  `includes/elementor/widgets/product-price-widget.php` now all apply the same model:
  `wp_kses()` only for `price`, and `esc_html( wp_strip_all_tags() )` for `name` and
  `description`. Previously the table view in both files used `wp_kses()` for all
  columns regardless of field type, and the grid view did the same. This closes the
  inconsistency and ensures the trust boundary is uniform across all rendering paths.

- **`setupfee` added to Elementor column allowlist**: The server-side `$allowed_columns`
  array in `product-price-widget.php` now includes `setupfee`. Previously the allowlist
  only permitted `name`, `description`, and `price`, causing `setupfee` to be silently
  filtered out and the widget to render nothing on pages where it was selected.

- **`setupfee` added to Elementor header label map**: `$whmcs_header_labels` in
  `product-price-widget.php` now includes a translatable `Setup Fee` entry. Previously
  the label fell back to `ucfirst('setupfee')` in table and grid views.

- **Explicit display style and column allowlists in block render.php**: `displayStyle`
  is now validated against `array( 'table', 'cards', 'grid' )` and falls back to
  `'table'` if an unknown value is passed. The `show` array is filtered against
  `array( 'name', 'description', 'price', 'setupfee' )` early in the render file,
  matching the same defensive pattern already used in the Elementor widget.


### Fixed

- **Fatal “link expired” on settings save**: The Performance section rendered a
  `<form>` element inside the existing settings `<form>`. HTML forbids nested forms —
  the browser discarded the inner form’s data and sent the wrong nonce to `options.php`,
  causing WordPress to reject every save with “The link you followed has expired”.
  Replaced the inner form with a plain `<a href>` using `wp_nonce_url()`, reusing the
  existing Admin Bar cache-clear flow.

- **Missing `translators:` comments on `_n()` calls**: Added required
  `/* translators: %d: number of X */` comments above all three `_n()` calls in
  `format_seconds()` to satisfy `WordPress.WP.I18n.MissingTranslatorsComment`.

- **`readme.txt` stable tag mismatch**: `Stable tag` was set to `2.5.3` while the
  plugin header declared `2.6.0`. Updated to `2.6.0` to match.

- **WPCS: missing spaces in `defined()` calls**: `defined('ABSPATH')` corrected to
  `defined( 'ABSPATH' )` in `class-whmcs-api.php` and `shortcode.php`.

- **WPCS: non-Yoda comparisons in `class-whmcs-api.php`**: `$cached !== false` →
  `false !== $cached` and `$response_code !== 200` → `200 !== $response_code` across
  all three API methods.

- **WPCS: short array syntax in `shortcode.php`**: `$billing_cycles = [...]` and
  `$header_labels = [...]` converted to `array()` syntax per WordPress Coding Standards.

- **WPCS: missing `esc_url()` and `esc_html__()` in `settings.php`**: The Settings
  link in the plugin list row passed `admin_url()` output directly into an HTML
  attribute without escaping, and used `__()` instead of `esc_html__()` for the link
  text. Both are now correctly escaped.

### Changed

- **Hardened handling of admin query flags**: Query flags used for cache-related UI
  flow and admin bar actions (e.g. `cache_cleared`, `whmcs_clear_cache`) are now read
  using WordPress-standard sanitization (`wp_unslash()` + `absint()`). This improves
  defensive robustness and aligns more closely with WordPress Coding Standards without
  changing behavior.

- **`whmcs_price_format_per()` moved to helpers file**: Previously defined inline
  in `shortcode.php`. Now lives in `class-whmcs-price-helpers.php` and is
  available globally to all modules. No functional change.

- **TLD sanitization now lowercases input**: `strtolower()` added to TLD
  sanitization in the domain shortcode so `.SE` and `.se` produce the same cache
  key and consistent output.

- **Domain `reg` parameter now validates range 1–10**: Previously any numeric
  value was accepted. Values outside 1–10 now fall back to `1`.

- **`clean_response()` renamed to `unwrap_response_body()`**: The function name
  previously implied sanitization, which it does not perform — it only unwraps
  WHMCS JS-feed responses. The new name accurately describes what the method does.
  No functional change.

- **`<code>` tag now renders correctly in settings description**: The Custom
  User-Agent field description used `printf( esc_html__(...), '<code>...</code>' )`
  which caused the `<code>` tag to render as literal text. Replaced with
  `echo wp_kses( sprintf( __(...), '<code>...</code>' ), array( 'code' => array() ) )`
  so the default User-Agent string is correctly displayed in a code element.

## [2.5.5] - 2026-02-28

### Security

- **HTTP URL blocked at save**: The `sanitize()` method in `settings.php` now actively
  rejects WHMCS URLs that do not use HTTPS at the point of saving. Previously the URL
  was accepted and silently discarded later in `get_url()`, leaving the admin with no
  feedback. A proper `add_settings_error()` notice is now shown explaining why the URL
  was not saved.

- **TLD sanitization in API layer**: `WHMCS_Price_API::get_domain_price()` now applies
  the same character stripping and 24-character length cap that the shortcode handler
  already applied. Previously the API method trusted callers to pre-sanitize.

- **Elementor widget server-side allowlists**: Both Elementor widgets accepted
  `display_style`, `show_columns`, and `transaction_type` values without server-side
  validation. Added allowlist checks in `render_product_pricing()` and
  `render_domain_pricing()` - invalid values fall back to safe defaults.

### Fixed

- **PIDs not cast to integers in product block**: `blocks/whmcs-price-product/render.php`
  and `product-price-widget.php` were mapping PIDs with `trim()` only. Both now use
  `intval()` and `array_filter()` to remove invalid values before any API call.

- **Lock transients not removed on cache clear or uninstall**: `clear_whmcs_cache()`
  and `uninstall.php` only deleted `_transient_whmcs_*` entries, leaving stampede lock
  entries (`_transient_lock_whmcs_*`) behind. Both now explicitly delete both prefixes.

- **Uninstall not multisite-aware**: Plugin data was only cleaned from the main site.
  The uninstall routine now iterates all sites via `get_sites()` and cleans each one.

- **PHPCS warning on `error_log()`**: Added `phpcs:ignore` to the `error_log()` call
  in `WHMCS_Price_API::debug_log()`. Already correctly guarded behind
  `WP_DEBUG && WP_DEBUG_LOG`.

- **PHPCS warning on unprefixed variables in `uninstall.php`**: `$sites` and `$site_id`
  renamed to `$whmcs_price_sites` and `$whmcs_price_site_id` to satisfy
  `WordPress.NamingConventions.PrefixAllGlobals`.

### Changed

- **Settings page redesigned**: Settings are now grouped into three `postbox` sections -
  **Connection** (WHMCS URL), **Performance** (Cache Duration + Clear Cache), and
  **Advanced** (Custom User-Agent). A two-column layout separates settings from
  reference material.

- **Clear Cache moved into Performance section**: The Clear Cache button now sits
  directly alongside the Cache Duration setting instead of being isolated at the bottom.

- **Documentation sidebar added**: A right-hand sidebar provides quick-reference
  shortcode examples and direct links to the GitHub Wiki. A Documentation button is
  added to the page title bar. Replaces the old inline documentation rendered as fake
  settings fields.

- **Admin notices use WordPress CSS classes**: Inline color styles replaced with
  `notice notice-error inline` and `notice notice-warning inline`.

- **Settings page moved to WordPress standard location**: Replaced `add_menu_page()`
  with `add_options_page()` so settings now live under Settings > WHMCS Price Settings.

- **Settings link added to plugin list**: A Settings link now appears on the plugin row
  under Plugins > Installed Plugins via `plugin_action_links_` filter.

- **`DOCS_URL` constant added**: GitHub Wiki base URL defined as a class constant so
  all documentation links are maintained in one place.

- **`uninstall.php` refactored**: Cleanup logic extracted into
  `whmcs_price_uninstall_site()` helper to avoid duplication between single-site and
  multisite paths.

## [2.5.2] - 2026-02-28

### Security

- **HTTP URL blocked at save**: The `sanitize()` method in `settings.php` now actively
  rejects WHMCS URLs that do not use HTTPS at the point of saving. Previously the URL
  was accepted and silently discarded later in `get_url()`, leaving the admin with no
  feedback. A proper `add_settings_error()` notice is now shown explaining why the URL
  was not saved.

- **TLD sanitization in API layer**: `WHMCS_Price_API::get_domain_price()` now applies
  the same character stripping (`[^a-zA-Z0-9\-]`) and 24-character length cap that the
  shortcode handler already applied. Previously the API method trusted callers to
  pre-sanitize, meaning direct calls from third-party code or future integrations were
  unprotected.

### Fixed

- **PIDs not cast to integers in product block**: `blocks/whmcs-price-product/render.php`
  was mapping PIDs with `trim()` only, passing raw strings to `get_product_data()`.
  The shortcode handler correctly used `intval()` and `array_filter()`. Both paths now
  behave identically — invalid or non-numeric PIDs are removed before any API call.

- **Lock transients not removed on uninstall**: `uninstall.php` only deleted transients
  matching `_transient_whmcs_%`, leaving cache stampede lock entries
  (`_transient_lock_whmcs_%`) behind. Both prefixes are now explicitly queried and
  deleted.

- **Uninstall not multisite-aware**: Plugin data (options and transients) was only
  cleaned from the main site when running on a WordPress Multisite network. The
  uninstall routine now iterates over all sites via `get_sites()`, calls
  `switch_to_blog()` per site, and restores context with `restore_current_blog()`.

### Changed

- **`uninstall.php` refactored**: Cleanup logic extracted into a local helper function
  `whmcs_price_uninstall_site()` to avoid code duplication between single-site and
  multisite execution paths.

## [2.5.1] - 2026-02-26
### Fixed

- **Author name encoding**: Corrected double-encoded UTF-8 characters in the plugin
  header of `whmcs_price.php`. The author name `Sörensson` was stored as mojibake
  (`SÃ¶rensson`) due to a file being re-encoded by an external tool or editor.

- **Misplaced docblock**: The `clean_response()` method in `class-whmcs-api.php` was
  missing its own docblock, and an orphaned docblock originally written for it had
  ended up placed above `get_request_args()` instead. Both methods now have correct,
  properly placed documentation.

- **TLD max length**: Added a `substr()` cap of 24 characters to the TLD value in
  the `[whmcs]` shortcode handler, preventing excessively long strings from being
  passed to the API or generating oversized cache keys.

### Changed

- **Shortcode function renamed**: `whmcs_func()` renamed to
  `whmcs_price_shortcode_handler()` to follow WordPress coding standards requiring
  all global functions to use a unique plugin prefix.

- **Blocks file renamed**: `includes/class-whmcs-blocks.php` renamed to
  `includes/blocks.php`. The file contains only a hooked function — not a class —
  so the `class-` prefix was misleading and against WordPress naming conventions.
  The `require_once` reference in `whmcs_price.php` updated accordingly.

- **License unified**: `includes/settings.php` had `GPL-3.0-or-later` in its file
  header, inconsistent with the rest of the plugin. Updated to `GPLv2 or later`
  with the correct license URI to match the main plugin header and `readme.txt`.

### Added

- **`uninstall.php`**: Added a proper uninstall routine that removes all plugin data
  from the database when the plugin is deleted via the WordPress admin. Previously,
  data was left behind after deletion. The plugin stores the following in `wp_options`:
  - `whmcs_price_option` — plugin settings (WHMCS URL, cache TTL, custom User-Agent)
  - `_transient_whmcs_product_*` — cached product prices (name, description, price)
  - `_transient_whmcs_domain_*` — cached domain prices per TLD/type/period
  - `_transient_whmcs_domain_all` — cached full TLD price list
  - `_transient_lock_whmcs_*` — short-lived stampede-prevention locks (10 s TTL)

## [2.5.0] - 2026-02-26

### Added

- **Custom User-Agent setting**: A new "Custom User-Agent" field has been added to
  the plugin settings page. When filled in, this value overrides the auto-generated
  User-Agent for all HTTP requests to WHMCS. Useful for matching server or firewall
  allow-rules, or for identifying plugin requests in access logs.
  Leave the field blank to use the default auto-generated string.

- **Hybrid User-Agent + explicit timeout**: All HTTP requests to WHMCS now send a
  descriptive User-Agent header and have an explicit 15-second timeout.

### Changed

- **Default User-Agent format**: WordPress version number removed to avoid exposing
  version info. New format: `WordPress (https://yoursite.com) whmcs-price/2.5.0`

## [2.4.7] - 2026-02-25

### Fixed

- **Slow Save with Shortcodes**: The `[whmcs]` shortcode ran via the `the_content`
  filter on every Gutenberg REST save request, triggering live HTTP calls to WHMCS
  for each shortcode on the page. Added the same `REST_REQUEST` / `DOING_AUTOSAVE`
  early return as in `render.php`, returning a lightweight HTML comment instead.
  Frontend page loads are unaffected.

## [2.4.6] - 2026-02-25

### Fixed

- **Slow Gutenberg Save**: When saving a post in the block editor, WordPress fires
  the `the_content` filter via a REST API request, which triggered server-side
  rendering of both WHMCS blocks. This caused live HTTP requests to the WHMCS server
  on every save — even though the result is never shown in the editor. Added an early
  exit in both `render.php` files when `REST_REQUEST` or `DOING_AUTOSAVE` is defined,
  returning a lightweight HTML comment instead. The real data continues to render
  correctly on frontend page loads.

## [2.4.5] - 2026-02-25

### Fixed

- **Gutenberg Editor Crash**: Both Gutenberg blocks (`whmcs-price/product` and
  `whmcs-price/domain`) were missing a `save` function in their `registerBlockType`
  call. Without `save: () => null`, WordPress attempts to serialize the block's
  editor output as static HTML. On page reload, the editor compares the stored HTML
  against what `save()` returns — the mismatch triggers a block validation error that
  causes the editor to hang indefinitely on load. Added `save: () => null` to both
  `index.js` source files and their compiled counterparts in `blocks/build/` to
  correctly declare these as dynamic (server-side rendered) blocks.

## [2.4.4] - 2026-02-24

### Security

- **Query Injection Fix**: Replaced raw string concatenation for WHMCS API URLs with
  `add_query_arg()` in `get_product_data()` and `get_domain_price()`. Previously,
  unsanitized parameters could be used to inject additional query parameters into
  requests sent to the WHMCS feed endpoints.

- **Input Allowlists**: Added strict allowlist validation in `WHMCS_Price_API` for all
  parameters passed to WHMCS feed URLs. `$attribute` is restricted to `name`,
  `description`, `price`; `$billing_cycle` to the six known WHMCS cycle names;
  `$type` to `register`, `renew`, `transfer`; and `$reg_period` to integers 1–10.
  Requests with invalid values now return `'NA'` immediately without hitting WHMCS.

- **TLD Sanitization**: The `tld` shortcode attribute is now sanitized with
  `sanitize_text_field()` and stripped of all characters outside `[a-zA-Z0-9-]`
  before being passed to `WHMCS_Price_API::get_domain_price()`. Previously the raw
  unsanitized value was forwarded directly.

- **Shortcode Allowlists**: The `bc` (billing cycle), `show` (columns), and `type`
  (transaction type) shortcode attributes are now validated against allowlists before
  being used. Invalid `bc` or empty `show` after filtering causes the shortcode to
  return an empty string. Invalid `type` falls back to `register`.

- **SSRF Hardening**: Extended the SSRF protection in `get_url()` with a blocklist
  for known cloud metadata endpoints (`169.254.169.254`, `100.100.100.200`,
  `metadata.google.internal`, etc.) that can bypass IP-range checks via DNS.
  Additionally, the WHMCS URL is now required to use HTTPS; HTTP URLs are rejected
  entirely, preventing credential or data leakage over unencrypted connections.

### Fixed

- **Multisite Compatibility**: Removed the early `return` that caused the plugin
  settings page to be completely unavailable on WordPress Multisite installations.
  The settings page now loads correctly for all admin contexts, including network
  sites.

### Added

- **Directory Index Files**: Added `index.php` (silence is golden) to seven
  subdirectories that were missing them (`languages/`, `includes/elementor/`,
  `includes/elementor/widgets/`, `blocks/`, `blocks/whmcs-price-product/`,
  `blocks/whmcs-price-domain/`, `blocks/build/`), preventing directory listing
  on servers without `Options -Indexes`.

- **HTTPS Warning in Admin**: The settings page now displays a visible warning
  if the configured WHMCS URL does not use HTTPS, informing the admin that HTTP
  URLs are blocked by the plugin.

### Changed

- **Code Comment**: Added an explanatory comment to the `wp_kses_post()` call in
  the `[whmcs]` shortcode fallback (all-TLD output), documenting that the use of
  `wp_kses_post` rather than `esc_html` is intentional and by design.

## [2.4.3] - 2026-02-22

### Changed
- **Plugin renamed**: Changed display name from "WHMCS Price" to "Mornolink for WHMCS" to comply with WordPress.org trademark guidelines.
- **readme.txt**: Added `== Source Code ==` section with link to GitHub repository as required by WordPress.org.

### Removed
- **Persian documentation**: Removed link to Persian documentation from `readme.txt` as the hosting site (blog.iranwebsv.net) is no longer available.

## [2.4.2] - 2026-02-19

### Fixed
- **Escape Fix**: Applied `absint()` to integer output in `cache_ttl_callback()` in
  `settings.php` to satisfy WordPress escaping standards (PHPCS `WordPress.Security.EscapeOutput`).

## [2.4.1] - 2026-02-19

### Security
- **SSRF Protection**: Added validation in `get_url()` to block private IPv4/IPv6 ranges,
  reserved IP ranges, and localhost from being used as the WHMCS URL. Prevents
  server-side request forgery if an unauthorized party gains access to plugin settings.
- **XSS Fix**: Wrapped `get_all_domain_prices()` output in `wp_kses_post()` in the
  `[whmcs]` shortcode fallback. Previously unescaped HTML from the WHMCS feed could
  allow injected markup if the remote source was compromised.

### Changed
- **Cache Key Hardening**: Replaced interpolated cache keys with `md5()`-hashed keys
  in `get_product_data()` and `get_domain_price()` to prevent key collisions and
  oversized transient entries from arbitrary input values.
- **Configurable Cache TTL**: Admins can now set cache duration from the plugin settings
  page. Available options: 1, 2, 3, 6, 12, and 24 hours. Falls back to 1 hour if not
  configured. Added `get_cache_expiry()` method to `WHMCS_Price_API` to read the
  setting dynamically.

### Added
- **Cache Stampede Protection**: Added `acquire_lock()` method in `WHMCS_Price_API`
  using a short-lived transient lock (10 seconds). Prevents multiple simultaneous
  requests from hitting WHMCS when the cache is cold or has just been cleared.
  Applied to both `get_product_data()` and `get_domain_price()`. Locks are
  automatically released on success, HTTP error, or request failure.

## [2.4.0] - 2026-02-18

### Added - Elementor Integration
- **Elementor Product Price Widget**: Display WHMCS product pricing in Elementor with visual builder
  - Product IDs input (comma-separated)
  - Billing cycle dropdown selector
  - Display columns multi-select (name, description, price)
  - 3 display styles: Table, Cards, Pricing Grid
  - Live preview in Elementor editor
  
- **Elementor Domain Price Widget**: Display WHMCS domain pricing in Elementor
  - TLD input (leave empty for all TLDs)
  - Registration period selector (1-10 years)
  - "Show all transaction types" toggle
  - Transaction type selector (register, renew, transfer)
  - 3 display styles: Table, Badge, Inline
  - Live preview in Elementor editor

- **Custom Elementor Category**: "WHMCS Price" category in Elementor widget panel
- **Shared Styling**: Elementor widgets reuse block CSS for consistency

### Changed
- **File Structure**: Reorganized for better maintainability
  - Renamed `includes/short_code/` → `includes/shortcodes/`
  - Renamed `short_code.php` → `shortcode.php`
  - Added `includes/elementor/` for Elementor integration
  - Added `STRUCTURE.md` documentation

## [2.3.0] - 2026-02-16

### Added
- **Gutenberg Block: WHMCS Product Price** — Native block editor support for displaying real-time product pricing from WHMCS. Configured via the block sidebar (InspectorControls) with controls for Product ID(s), Billing Cycle, and display columns (Name, Description, Price).
- **Gutenberg Block: WHMCS Domain Price** — Native block editor support for displaying real-time domain pricing from WHMCS. Configured via the block sidebar with controls for TLD, Transaction Type (register, renew, transfer), and Registration Period (1–10 years).
- Both blocks use **server-side rendering** (`render.php`) and reuse the existing `WHMCS_Price_API` class — no logic duplication, full transient caching inherited automatically.
- `block.json` metadata files for both blocks following WordPress block API v3 standards.
- `class-whmcs-blocks.php` for block registration via `register_block_type()`.
- Editor preview shown in the block canvas when a Product ID or TLD has been configured.
- `Placeholder` component shown in the editor when the block has not yet been configured.

### Changed
- Updated `WHMCS_PRICE_VERSION` constant to `2.3.0`.
- Fixed author name encoding in plugin header (`Sörensson` was incorrectly stored as mojibake).
- Block registration uses `WHMCS_PRICE_DIR` constant consistently with the rest of the plugin.
- Changed Tags in readme.txt to the supported Tags of 5.

## [2.2.2] - 2026-02-13

### Fixed
- Fixed a typo in the domain price shortcode output that could trigger PHP notices by referencing an undefined variable.
- Updated Swedish language files in the `languages/` directory.

### Changed
- **WordPress Directory Compliance:** Updated "Tested up to" value to 6.7 to match the current stable WordPress release.
- **Readme Optimization:** Refactored `readme.txt` headers and spacing to ensure compatibility with the WordPress.org plugin parser.
- **License Clarification:** Added explicit GPLv2 license declaration to `README.md` as requested by the plugin review team.
- **Version Alignment:** Synchronized versioning (2.2.2) across all core files, `readme.txt`, and `README.md`.

### Removed
- Removed the `/assets/` directory from the plugin distribution (to be managed via SVN assets as per WordPress.org guidelines).

## [2.2.1] - 2026-02-10
### Added
- Implemented redirect-safe cache clearing from the Admin Bar (prevents double execution on page refresh).
- Added success notices when clearing cache via the Admin Bar.

### Fixed
- Resolved browser console warnings by fixing duplicate HTML `id` and `name` attributes in the settings page.
- Fixed minor PHPDoc alignment to better follow WordPress Coding Standards.

### Changed
- Updated plugin versioning to 2.2.1 across all core files.
- Improved shortcode usage examples for better clarity.

## [2.2.0] - 2026-02-10
### Added
- Complete **PHPDoc documentation** in English for all classes and functions following WordPress Coding Standards.
- New `WHMCS_Price_API` service class to centralize data fetching and caching logic.
- Support for translation via text-domain `whmcs-price` and `/languages` folder.
- **Official Swedish (sv_SE) translation** and `.pot` template for localization.
- Security nonces for cache clearing actions in both Admin Bar and Settings page.
- Visual feedback (admin notices) when cache is successfully cleared.

### Changed
- **Adopted Semantic Versioning (x.y.z)** to allow for easier minor updates and patches.
- Refactored shortcode logic for better performance and readability.
- Modernized the Settings UI with improved instructions and code examples.
- Updated minimum PHP requirement to 7.4 (recommended 8.0+) for better stability.
- Standardized file structure following WordPress Plugin Guidelines.

### Fixed
- Fixed issues with JS-feed cleaning where raw Javascript strings were sometimes displayed.
- Resolved potential conflicts by prefixing all functions and classes correctly.

## [2.1]
- Initial refactor of the original plugin.
- Switched from direct SQL/Legacy API to WHMCS JS Feeds (HTTP).
- Added WordPress Transients API for caching.