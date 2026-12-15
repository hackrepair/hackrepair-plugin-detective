# Plugin Detective: companion-plugin update


## Companion-plugin guide — October 25, 2026 (pending release)

The native View Details **Other THRG Plugins** tab lists the other five tools: Disable Other Plugin Notices, Group Password Reset, Plugin Detective, Site Inspector, Post Update Email Notifier and Plugin Archiver, excluding the current plugin. Plugin Archiver always links to https://wordpress.org/plugins/hackrepair-plugin-archiver/; the GitHub-distributed tools link to their own repositories. Cards are informational links, with no automatic installs or external requests. Archiver retains WordPress.org updates and metadata. No published version, tag or release asset is changed by this source update.

Verification: shared PHPCS and `php tests/companion-plugins.php` pass for this checkout. Native WordPress View Details on Zendogs renders five distinct companion cards, with no self-link and Archiver linked only to WordPress.org. Archiver uses `plugins_api_result` for official metadata and preserves ratings/version/update controls; the test used a temporary loader beside the older installed Archiver, not a full upgrade. Temporary preview files are restored after testing; no reset, archive, delete or email action was performed. Published releases remain unchanged.


## 3.5.1 release preparation — October 25, 2026

User approved packaging and publication for the five GitHub-updated plugins. Plugin Archiver is explicitly excluded from this release pass. Version headers/constants, stable tag, README and release notes are aligned at 3.5.1. Release checks and publication results follow below.


## 3.5.1 published and verified — October 25, 2026

Published: https://github.com/hackrepair/hackrepair-plugin-detective/releases/tag/v3.5.1. Version metadata, ZIP and published digest agree. Real Zendogs updater discovery/install, retained settings/activation, installed file hashes and native View Details verified. All local checks passed; CI scope and hashes are recorded in `docs/release-verification-3.5.1.md`. Older packages/releases retained. Plugin Archiver was excluded from this release pass.


## Security reporting standard — October 26, 2026

Added the common SECURITY.md policy, repository-specific private reporting destination, fallback email, qualified response targets and product limits. GitHub private reporting is enabled and API-verified. The reusable verifier and `docs/security-reporting-verification.md` describe repeat checks and separate API, browser, inbox and application-security evidence. The maintainer browser forms are now verified for all six repositories; outside-reporter access and fallback mailbox delivery remain untested. See `docs/security-reporting-verification-2026-10-26.md`. This updates repository policy/docs and packaging exclusions only; no plugin version or release changes.


## Secret protection and dependency coverage — October 26, 2026

Enabled secret scanning, push protection and Dependabot alerts; added the trusted-main dependency inventory workflow and live read-only protection verifier. This is repository tooling, with no plugin release/SVN/runtime change. Bundled Parsedown declares 1.6.0, with upstream advisories requiring source-aware review. See `docs/repository-protection-2026-10-26.md` and `docs/dependency-coverage.md` for evidence and limits.

## 3.5.3 (built locally, not released)

Other plugins' admin notices are no longer removed with `remove_all_actions()` or hidden for good by CSS on the Tools page. They are tucked away behind a "Show" bar like Site Inspector 2.4.2 and Stickies 2.1.7 (`admin_body_class` marker `hrpd-screen`, CSS in `assets/css/admin.css`, `assets/js/hrpd-notices.js`, own notices carry `hrpd-own`, `<hr class="wp-header-end" />` after the header). Our own page does not repeat the open-session notice because the page shows it already.

## 3.5.2 release — November 3, 2026

User approved a patch release. The View Details Other THRG Plugins tab now lists Bunker and Stickies and ends with a donation note. Version headers/constants, stable tag, README and release notes are aligned at 3.5.2. Publication results follow below.

## 3.5.4 upgrade — December 15, 2026

WordPress 7.2 rewrote `wp_sanitize_html_kses()` in `wp-includes/kses.php` on top of the HTML API (`WP_HTML_Tag_Processor`, `WP_HTML_Decoder`, `WP_HTML_Processor`, `WP_HTML_Span`) and `WP_Block_Processor`. In `SHORTINIT` mode, `fix/includes/bootstrap.php` loaded `kses.php` without those dependencies, so the Fix page crashed on `WP_Theme->get( 'Name' )` during `overview` with `Class 'WP_HTML_Tag_Processor' not found`.

3.5.4 adds `hrpd_html_api_files()` to load `wp-includes/html-api/*` and `wp-includes/class-wp-block-processor.php` before `kses.php` whenever present, wraps `HRPD_App::handle_api()` in a `Throwable` guard that scrubs `ABSPATH`, logs `api_error`, and returns JSON 500 responses, and replaces the stuck `One moment...` state after a failed initial Fix load with a `Try again` recovery card and help link. Added `tests/fix-bootstrap.php` and `docs/upgrade-3.5.4.md`, and aligned version and WordPress 7.2 compatibility metadata at 3.5.4.
