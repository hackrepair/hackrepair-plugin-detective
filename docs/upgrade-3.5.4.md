# Plugin Detective 3.5.4 upgrade project

Target version: `3.5.4` (from `3.5.3`)  
Minimum requirements: WordPress `6.9.4+`, PHP `7.4+`  
Tested up to: WordPress `7.2` (verified on PHP `7.4.33` and MariaDB `10.11`)

## What broke on WordPress 7.2

Opening the standalone Fix page (`/wp-content/plugins/hackrepair-plugin-detective/fix/`) on WordPress 7.2 loads the HTML shell, then fails on its first `POST` to `fix/api.php` (`action: overview`) with HTTP 500:

```text
PHP Fatal error: Uncaught Error: Class 'WP_HTML_Tag_Processor' not found in wp-includes/kses.php:1071
```

Three things contribute to what the site owner sees:

1. WordPress 7.2 rewrote `wp_sanitize_html_kses()` in `wp-includes/kses.php` to extend `WP_HTML_Tag_Processor` and call `WP_HTML_Decoder`, `WP_HTML_Processor::is_void()`, `WP_HTML_Span`, and `WP_Block_Processor`. The Fix page starts WordPress with `SHORTINIT` in `fix/includes/bootstrap.php` so broken plugins and themes cannot run, then loads a hand-picked list of core files. That list includes `kses.php` and `class-wp-theme.php` without the `wp-includes/html-api/*` files or `wp-includes/class-wp-block-processor.php`. When `HRPD_App::overview()` reads the active theme name through `WP_Theme->get( 'Name' )`, core calls `wp_kses()` and hits the missing class.
2. `HRPD_App::handle_api()` in `fix/includes/class-hrpd-app.php` does not catch `Throwable` around action dispatch. Any unexpected PHP `Error` or `Exception` inside an API action bypasses `HRPD_App::respond()`, leaves no entry in Plugin Detective's activity log, and drops an empty 500 response back to the browser.
3. When the initial `overview` call fails in `fix/assets/app.js`, `currentView()` keeps rendering `One moment...` underneath the red error banner because `state.overview` is still `null`, with no retry button and no help card on screen.

## Planned changes for 3.5.4

### 1. Load the WordPress HTML API and Block Processor before `kses.php`

In `fix/includes/bootstrap.php`:

- Add `hrpd_html_api_files()` with the 14 `wp-includes/html-api/*` files and `class-wp-block-processor.php` in the exact load order used by WordPress 7.2 `wp-settings.php`:
  1. `html-api/html5-named-character-references.php`
  2. `html-api/class-wp-html-attribute-token.php`
  3. `html-api/class-wp-html-span.php`
  4. `html-api/class-wp-html-doctype-info.php`
  5. `html-api/class-wp-html-text-replacement.php`
  6. `html-api/class-wp-html-decoder.php`
  7. `html-api/class-wp-html-tag-processor.php`
  8. `html-api/class-wp-html-unsupported-exception.php`
  9. `html-api/class-wp-html-active-formatting-elements.php`
  10. `html-api/class-wp-html-open-elements.php`
  11. `html-api/class-wp-html-token.php`
  12. `html-api/class-wp-html-stack-event.php`
  13. `html-api/class-wp-html-processor-state.php`
  14. `html-api/class-wp-html-processor.php`
  15. `class-wp-block-processor.php`
- Load each file with `is_file()` right before `kses.php`. Every file in that list ships in WordPress `6.9.4` through `7.2`. Checking `is_file()` also keeps emergency recovery working if someone opens `/fix/` on an older pre-6.9 WordPress site where `kses.php` did not use those classes yet.

### 2. Return clean JSON and log details when a Fix API call throws

In `fix/includes/class-hrpd-app.php`:

- Wrap `run_public()` and `run_private()` dispatch inside `try ... catch ( Throwable $e )`.
- Strip `ABSPATH` from the exception message and file path so full server filesystem paths are never exposed in responses or stored logs.
- Record an `api_error` entry through `HRPD_Log::add()` (inside its own `try/catch` guard) so failed Fix requests show up in the activity log under Tools > Plugin Detective.
- Return a valid JSON 500 error through `self::respond()`:
  - Signed-in administrators (`HRPD_Session::user()`) get a plain-English error naming the failed action, cleaned PHP message, and relative file and line.
  - Unauthenticated requests (`PUBLIC_ACTIONS`) receive only the generic `errorGeneric` message so pre-login responses reveal nothing about the install.

### 3. Recover cleanly in the Fix UI when startup fails

In `fix/assets/app.js` and `fix/includes/class-hrpd-strings.php`:

- Include the initial loading/error state in `render()`'s view cache key so the screen updates when `loadOverview()` finishes with an error.
- Show `One moment...` only while `state.busy` is true. When `state.overview` is empty and `state.busy` is false, render a recovery card with a `Try again` button, a `Back to WordPress` link, and the `Still stuck?` help card.

### 4. Add regression coverage and bump metadata to 3.5.4

- Add `tests/fix-bootstrap.php` to check the `hrpd_html_api_files()` load order before `kses.php` and verify `HRPD_App` path scrubbing and pre-login error redaction.
- Align version and WordPress 7.2 compatibility across:
  - `hackrepair-plugin-detective.php` (`Version: 3.5.4`, `HRPD_VERSION`)
  - `readme.txt` (`Tested up to: 7.2`, `Stable tag: 3.5.4`, `= 3.5.4 =` changelog)
  - `README.md` (`3.5.4` badge, `Tested up to 7.2` badge and requirements table)
  - `docs/index.html` (`Tested up to WordPress 7.2`)
  - `releases/v3.5.4.md`
  - `PROJECT.md`

## Files included in this upgrade

| File | Change |
| --- | --- |
| `fix/includes/bootstrap.php` | Load `html-api/*` and `class-wp-block-processor.php` before `kses.php` in `SHORTINIT` mode |
| `fix/includes/class-hrpd-app.php` | Catch `Throwable` in `handle_api()`, log `api_error`, scrub `ABSPATH`, and return JSON 500 responses |
| `fix/includes/class-hrpd-strings.php` | Add `loadFailedTitle`, `loadFailedText`, `tryAgain`, and `tipTryAgain` copy |
| `fix/assets/app.js` | Replace the stuck `One moment...` state after a failed initial load with a retry card and help card |
| `tests/fix-bootstrap.php` | Regression checks for HTML API bootstrap order and Fix API error scrubbing |
| `hackrepair-plugin-detective.php` | Bump plugin header and `HRPD_VERSION` to `3.5.4` |
| `readme.txt` | Bump `Stable tag` to `3.5.4`, `Tested up to` to `7.2`, and add `3.5.4` changelog |
| `README.md` | Update version and WordPress `7.2` badges and compatibility table |
| `docs/index.html` | Update WordPress `7.2` compatibility line |
| `releases/v3.5.4.md` | Release notes for `3.5.4` |
| `PROJECT.md` | Record the `3.5.4` upgrade summary and verification results |
| `docs/upgrade-3.5.4.md` | This upgrade specification and verification checklist |

## Verification checklist

- [x] Reproduce the WordPress 7.2 `WP_HTML_Tag_Processor` fatal error on PHP 7.4.33 in Docker and Ego Lite
- [x] Pass `php -l` across all 32 PHP files on PHP 7.4.33
- [x] Pass PHPCS (`WordPress` + `PHPCompatibilityWP` `7.4-`) across 29/29 files with zero violations
- [x] Pass `php tests/fix-bootstrap.php`, `php tests/companion-plugins.php`, `php tests/update-notices.php`, and `python3 tests/package-permissions.py`
- [x] Verify the Fix page in Ego Lite at `http://localhost:8096/wp-content/plugins/hackrepair-plugin-detective/fix/` and run an end-to-end case open, round test, undo, report build, and plugin restore on WordPress 7.2 + PHP 7.4.33
- [x] Build `dist/hackrepair-plugin-detective.3.5.4.zip` (`5c8a698ed9327dec15977af9528cb66a79fea95eba4b1e5474f3c4e43534136a`) with `python3 scripts/build-release.py`
- [x] Push branch and open the pull request against `main`
