=== Flexa Site Migrator - Migration & Staging ===
Contributors: flexatech
Tags: migration, staging, clone, backup, duplicate
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Migrate WordPress from production to staging with no shell access. Creates a package (files + database + installer) that runs anywhere.

== Description ==

Flexa Site Migrator migrates a WordPress site from **production to staging**. It builds a package made of one or more `archive-*.zip` files (site files, split automatically), a `database.sql` dump, and a standalone `installer.php`. It works whether staging is on the same server or a different one, and **requires no shell/SSH access** — everything runs through the WordPress admin over regular HTTP.

**Key features**

* **Chunked build** — the database is exported in chunks (using `mysqldump` when available, otherwise pure PHP) and files are compressed in chunks to avoid timeouts.
* **Three ways to deploy to staging** — pull-by-link, wp-admin import, or a standalone installer for empty sites.
* **Serialize-safe search-replace** — URLs are updated with a recursive unserialize → replace → re-serialize algorithm, so serialized options/widgets never get corrupted.
* **Handles large sites** — the build is fully chunked and files are split into ~200MB archive parts; the database deploy runs in a single request (check the System check panel for your PHP limits before importing very large databases).
* **Token-protected transfers** — pull links carry an SHA-256 hashed token (only the hash is stored on the server), with optional password and IP allowlist restrictions.

**Deployment methods**

*Method A — Pull via link (simplest):* Install the plugin on both production and staging. Build the package on production, copy the link, paste it on staging under Site Migrator → Import, and click Pull & Migrate. Staging downloads the files from production (byte-range supported) and runs extraction, DB import, and search-replace on its own.

*Method B — wp-admin import:* Copy the package folder to staging's `wp-content/flexasm-packages/`, then run the migration from Site Migrator → Import.

*Method C — Standalone installer:* For an empty staging site with no WordPress. Upload `installer.php` and the package files to the site root, open `installer.php` in a browser, enter the database details, and start the migration.

== Installation ==

1. Upload the `flexa-site-migrator` folder to `/wp-content/plugins/` on the **production** site (or install it through Plugins → Add New → Upload Plugin).
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Site Migrator → Export** to build a package.
4. To deploy via link or wp-admin import, install and activate the plugin on the **staging** site as well, then use **Site Migrator → Import**.

== Frequently Asked Questions ==

= Does it require SSH or WP-CLI? =

No. The whole build and import process runs inside the WordPress admin over normal HTTP requests.

= Will I get logged out after importing on staging? =

Possibly. After the database is overwritten, the users table belongs to production, so you may need to log back in with a production account.

= Does it handle multi-gigabyte databases? =

The build side is fully chunked, so exporting is safe at any size. The import on staging runs in a single request through wp-admin; for very large databases, check the System check panel and raise `max_execution_time`/`memory_limit` in php.ini first, or use the standalone installer (Method C).

= Is the transfer secure? =

Pull links carry an SHA-256 hashed token — only the hash is stored on production, and the real token stays in the link. You can additionally protect a package with a password and restrict it to specific IP addresses. Always delete the package after the migration is complete.

= What happens to my staging site? =

Staging is **completely overwritten** (files and database). Only use it with a staging site you can safely throw away.

= Is it translation-ready? =

Yes. All admin-facing strings (PHP and JavaScript) are internationalized under the `flexa-site-migrator` text domain, and a `languages/flexa-site-migrator.pot` template is included.

== External services ==

Your migration packages, tokens, and settings stay in your own WordPress installation. The plugin makes two kinds of outbound request, described below.

= Migration transfer (your own sites) =

The main outbound request goes to the **production site URL you paste on the staging side** (Site Migrator > Import > "Pull from production via link"). When you click Test connection or Pull & Migrate, staging contacts that URL to download the migration package (site files and the database dump) you created on production. The request carries the access token from the link, and, if the package is password-protected, the password you enter (sent in a request header). No third party is involved: both ends are your own sites, and nothing is transmitted until you paste a link and start a pull.

= Deactivation feedback (Flexa Product Intelligence) =

When you go to deactivate Flexa Site Migrator on the Plugins screen, a short optional survey asks why. It is served by Flexa's product intelligence service at https://product-intelligence.flexacommerce.com. It runs only on `wp-admin/plugins.php`, never on the front end, and never blocks or delays deactivation.

What is sent, and when:

* On opening the Plugins screen: a request to `/api/v1/config` (product slug and tier) to load the survey configuration. Cached for 6 hours.
* When you deactivate or interact with the survey: the reason you pick and any optional message you type, sent to `/api/v1/deactivations`, `/api/v1/events`, `/api/v1/feedback`, `/api/v1/feature-requests`, and `/api/v1/recovery-events`.

Every request includes an anonymous per-site identifier (a random UUID), the plugin version and tier, and by default your WordPress/PHP version and locale. No email, site domain, user identity, or raw IP is collected. Turn environment reporting off with `add_filter( 'flexa_site_migrator/deactivation_survey/config', fn( $c ) => array( 'collect_environment' => false ) + $c );` and disable the whole survey with `add_filter( 'flexa_site_migrator/deactivation_survey/enabled', '__return_false' );`.

Service terms and privacy policy: https://flexacommerce.com/pages/terms and https://flexacommerce.com/pages/privacy

== Screenshots ==

1. Build the migration package on the production site (Site Migrator → Export) — the database and files are exported in chunks with live progress.
2. Pull from production via link — paste the pull link on staging (Site Migrator → Import), test the connection, and start the migration.
3. Automatic migration in progress on staging — the package is downloaded, extracted, and the database imported with search-replace, all in one run.
4. Standalone installer — the system check verifies PHP, required extensions, archive parts, and the database connection before anything is touched.
5. Standalone installer — enter the staging database details, table prefix, new site URL, and directory path.
6. Migration complete — a one-click cleanup deletes installer.php, the archives, database.sql, and manifest.json for security.

== Changelog ==

= 1.1.1 =
* Tested with WordPress 7.2.
* Improvement: when several Flexa plugins are active, the deactivation survey now loads from the newest bundled copy of its library instead of whichever plugin loaded first. The bundled library is updated to 1.1.0.
* The deactivation survey's "Get help" link now points to flexacommerce.com/support.

= 1.1.0 =
* New: an optional deactivation feedback survey. If you deactivate the plugin, a short survey asks why, so we know what to improve. It is entirely optional, admin-only, and never blocks or delays deactivation. See the External services section for exactly what is sent and how to turn it off.

= 1.0.8 =
* New: an "Advanced options" section on the Export page lets you exclude parts of the site to shrink the package — whole folders (media library, themes, must-use plugins, plugins) are skipped in the file archive, and spam comments and post revisions (with their metadata) are trimmed from the database dump.
* Change: the protection password, IP restriction, and exclusion controls are now grouped under a collapsible "Advanced options" toggle to keep the export screen uncluttered.
* Change: renamed the plugin to "Flexa Site Migrator - Migration & Staging".

= 1.0.7 =
* New: the downloaded package .zip now includes a README.txt with step-by-step migration instructions (standalone installer, wp-admin import, and pull-by-link). The installer's one-click cleanup removes it from the server along with the other migration files.
* Change: the protection password field (Export) and the pull password field (Import) are now masked password inputs with a show/hide eye toggle, and no longer trigger browser autofill.

= 1.0.6 =
* Fix: the build now stops immediately with a clear message if WordPress core, a plugin, or a theme is updated on the source site while the package is being built. Previously the chunked build silently produced a torn package that mixed files from two versions (new files missing, removed files still present), which could fatal the migrated site.
* Change: WordPress automatic updates are held off while a package build is in progress (released as soon as the build finishes, or within ~15 minutes if a build is abandoned).
* Security: the mysqldump fast-path now passes the database password via the environment instead of the command line, so it is no longer visible in the server process list while the dump runs.
* Fix: bundled translations in `/languages` are now loaded (`load_plugin_textdomain`), so translations work outside WordPress.org distribution too.

= 1.0.5 =
* Change: the plugin now has its own top-level admin menu **Site Migrator** (with **Export** and **Import** submenus) instead of living under Tools.

= 1.0.4 =
* Compatibility: tested up to WordPress 7.1.
* Docs: added an "External services" section documenting the pull request to the production URL you provide (no third-party service is contacted).

= 1.0.3 =
* Security: package storage under `uploads/flexasm-packages` now denies ALL direct web access (deny-all `.htaccess`); archives, `database.sql` and `manifest.json` are streamed through authenticated admin-ajax endpoints (capability + nonce) or the hashed-token pull endpoint instead of direct URLs.
* Security: `installer.php` is no longer written into the uploads directory — it is streamed on demand straight from the plugin's template, so no runnable PHP file ever lives in uploads.
* Security: removed the standalone `runner.php` chunked-import mechanism (a web-executable PHP file in uploads); the database deploy always runs through the authenticated wp-admin AJAX request.
* Change: all database work in the plugin now goes through `$wpdb` with `prepare()` — the direct `mysqli_*` calls were removed from the exporter, importer, and search-replace, and table/column identifiers are bound with the `%i` placeholder.
* Change: the minimum supported WordPress version is now 6.2 (required for the `%i` identifier placeholder in `$wpdb->prepare()`).
* Fix: the file archiver now excludes the package storage directory at its real (uploads-based) location, so packages no longer get zipped into themselves.
* Fix: a build or import no longer aborts when a single AJAX request drops — chunked requests are retried up to 3 times with backoff, the pull download writes each chunk at its explicit offset so a retry can never duplicate bytes, and connection errors now report the HTTP status code.
* Change: the standalone installer now disables its buttons and shows a spinner with a busy label while a step is running (the migration step runs in a single request and can take minutes), preventing double submits. Steps are submitted with fetch() so the page — and the busy indicator — stays visible while waiting, in every browser (a slow full-page POST would blank the page in Safari).
* Fix: after a successful pull deletes a package's migration files from production (automatic cleanup), the package list now says so instead of offering downloads — the .zip download, pull link and pull endpoint all return a clear "create a new package" message rather than an installer-only zip. Leftover directories from cleaned-up or unfinished builds are now listed and can be deleted from the UI.

= 1.0.2 =
* Change: renamed the plugin to **Flexa Site Migrator** (slug `flexa-site-migrator`) for a distinctive, non-generic name.
* Change: prefixed all globals, constants, options, AJAX actions, script/style handles, and nonces with `flexasm_`/`FLEXASM_` under the `Flexa\SiteMigrator` namespace to avoid collisions.
* Security: hardened database export, import, and search-replace queries — table and column identifiers are now backtick-escaped, closing an identifier-interpolation gap.

= 1.0.1 =
* New: manual installer now runs a system requirements check (files present, database connection, PHP extensions) before starting a migration.
* New: one-click cleanup of the migration files (installer, archives, database dump, manifest) from the success screen after migrating.
* New: download an entire package as a single .zip, in addition to downloading each file separately.
* Fix: database import could fail on MySQL 5.7+/8.0 with "Invalid default value" on legacy zero-date columns (e.g. WooCommerce ActionScheduler).
* Fix: downloading installer.php could fail on servers that block direct access to PHP files under uploads; it is now served safely through the admin.
* Change: removed the "Remove plugin from the source site" button — uninstall the plugin on the source site manually.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.1.1 =
Tested with WordPress 7.2, plus small fixes to the deactivation survey: it loads alongside other Flexa plugins more reliably and links to the support page.

= 1.1.0 =
Adds an optional, admin-only deactivation feedback survey. It never blocks deactivation and can be turned off with a filter. See the External services section for what is sent.

= 1.0.8 =
Adds optional exclusions (media, themes, plugins, mu-plugins, spam comments, post revisions) under a new Advanced options section to build smaller packages.

= 1.0.7 =
Adds a README.txt with migration instructions to the downloaded package zip and masks the password fields with a show/hide toggle.

= 1.0.6 =
Stops the build safely if core/a plugin/a theme is updated mid-build — previously this silently produced a corrupt package that could fatal the migrated site.

= 1.0.5 =
Moves the plugin to its own top-level Site Migrator menu with Export and Import submenus.

= 1.0.4 =
Confirms compatibility with WordPress 7.1 and documents the plugin's external network request in the readme.

= 1.0.3 =
Locks down the package storage directory against direct web access, stops shipping runnable PHP files into uploads, and moves all database work to $wpdb->prepare().

= 1.0.2 =
Renames the plugin to Flexa Site Migrator, prefixes all identifiers to avoid collisions, and hardens database queries against identifier injection.

= 1.0.1 =
Adds a pre-migration system check, one-click cleanup, and single-zip package download; fixes database import on MySQL 5.7+/8.0 and installer.php downloads.

= 1.0.0 =
Initial release.
