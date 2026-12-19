# Changelog - Laravel Conversion

## [Unreleased]

### Added
- `GET /version` returns the running build's version, PR number and branch as JSON (no login needed) (from laravel-starter-kit)
- Browser error reporting via `@istic-co/otel-browser-errors`: uncaught JS errors are sent to the OTLP endpoint baked in at build time (`VITE_OTEL_EXPORTER_OTLP_ENDPOINT`); disabled when that's empty (from laravel-starter-kit)
- Matomo analytics: `App\Services\MatomoService` finds or creates the Matomo site for `APP_URL` and caches it (keyed on the Matomo/app settings, with a lock so concurrent first requests can't create duplicate sites); the tracker is rendered on the dashboard, manage and login pages when `MATOMO_URL` and `MATOMO_AUTH_TOKEN` are set, with `trackEvent`/`trackGoal` helpers in `resources/js/matomo.js` (from laravel-starter-kit)
- Favicons, apple-touch icon and web-app-manifest icons are generated at build time by `@istic-co/annealer` from `resources/branding/` (white calendar-and-house glyph on near-black), replacing the hand-exported set in `public/static/icons`; the web manifest is now served from `/site.webmanifest` so it can reference the hashed build output (from laravel-starter-kit)
- Production Docker deployment via PHP-FPM multi-stage Dockerfile and `docker/entrypoint.sh`
- GitHub Actions CI pipeline: build and push to GHCR, deploy staging on PRs, deploy production on release
- `docket:migrate-from-sqlite` artisan command for one-time SQLite → MySQL data migration
- MySQL service added to Laravel Sail for local development
- Dependabot security updates (which always target `main`, ignoring `target-branch`) are now auto-merged too, and `dependabot-main-release.yml` cuts a patch release once the merged PR's checks are confirmed green (from laravel-starter-kit)
- OPcache production config (`docker/php-opcache.ini`): timestamp validation off, since the image is immutable
- Container images carry an `org.opencontainers.image.description` label naming the PR or release they were built from

### Changed
- Reusable workflows from `istic/shared-workflows` are pinned to `@v1` instead of `@main`, so breaking changes there arrive as a Dependabot PR for `v2` rather than immediately
- Staging deploys are no longer cancelled mid-flight by a newer push (the container migrates on boot, so cancelling could leave staging half-migrated); they queue instead
- Staging images are built with `APP_ENV=staging` instead of always `production`, and the OTEL resource attribute is now the standard `deployment.environment` rather than `service.environment`
- `OTEL_PHP_AUTOLOAD_ENABLED=true` is baked into the image as a default, so the OTEL SDK isn't a silent no-op when the runtime environment doesn't set it
- PRs into `dependabot-updates` no longer build and push an image
- Dependabot release jobs share a `release-tag` concurrency group, and call the local `release.yml` instead of `aquarion/docket/...@main`, so a release runs the workflow from the same commit
- Default database switched from SQLite to MySQL (matching production deployment model)
- GitHub Actions workflows replaced with self-contained release and Dependabot automation matching Sprouter's model

### Fixed
- detect-secrets pre-commit hook excluded the non-existent `package.lock.json` instead of `package-lock.json`; Biome hook now uses `npx --no-install` so it can't silently fetch a different Biome version
- Production build failure after `suncalc` upgraded to v2 and dropped its CommonJS default export in favor of named-only ESM exports; switched to a namespace import (`import * as SunCalc from "suncalc"`) that works against both v1 and v2
- Google OAuth callback failures are now logged instead of being silently swallowed, so login errors (e.g. readonly database, misconfigured `GOOGLE_DEFAULT_ACCOUNT`) can be diagnosed from logs
- All-day calendar events (Outlook/ICS and Google Calendar) could render or bucket under the wrong day depending on the viewer's timezone offset from UTC, be excluded from the fetched event window near a UTC day boundary, render twice with a spurious "ends" marker on the following day for a single-day event spanning a DST transition, or (for a long timed event that started before today and got treated as all-day) be dropped from "today" or from the following day it still runs into
- "Today"/"Tomorrow" day headers could mislabel the day after a spring-forward DST transition as "Today" (and the day after that as "Tomorrow"), since day-of-year numbering was computed from elapsed real time rather than calendar dates; also affected "Tomorrow" labeling across a Dec 31 → Jan 1 year boundary, since a day-of-year ordinal resets to 1 at the start of each year
- An explicitly-flagged Outlook/Apple all-day event whose underlying start/end retain a non-midnight time (e.g. a recurring all-day event anchored at a fixed local time), and separately an ordinary timed event long enough to be auto-classified all-day by duration alone, could each remain visible in "today"'s relative-time list a full day after they ended, or get an extra day tacked onto their span with a spurious "ends" marker; exclusive-end handling now keys off an explicit marker set once at each event's origin (genuinely date-only, or an explicit all-day flag) instead of trying to infer it from the `allDay` flag or the end time's clock reading, both of which are shared with unrelated cases
- Google Calendar all-day events showing in the relative-time list displayed "NaN seconds ago" instead of a real duration, since their date-only string values were compared for filtering but never normalized before being handed to the countdown display
- A long-running event spanning into a day with no pre-built container could throw and abort the whole event-list refresh instead of just that event failing to render
- A recurring all-day event with no explicit Outlook/Apple flag (a plain date-only DTSTART) rendered as a timed event instead of all-day; a non-recurring event explicitly flagged all-day but short enough to miss the duration threshold had the same problem. Also: a literal (non-exclusive-end) event whose end happens to land exactly on local midnight - e.g. an event ending "tomorrow at 00:00" - was treated as still running into that day instead of having already ended
- Bumped the Google Calendar event cache key so a deploy doesn't keep serving stale cached events (missing newly-added fields) until the cache naturally expires

### Removed
- Unused `jshint` devDependency and its dead `/* jshint ... */` header comments; it wasn't run by any script, pre-commit hook, or CI step, and Biome already covers JS/JSON linting

## [2.2.0] - 2026-04-06

### Added
- Pre-commit hooks for code quality enforcement: Biome (JS/JSON linting and formatting), Laravel Pint (PHP formatting), PHPStan (PHP static analysis), actionlint (GitHub Actions validation), detect-secrets (secret scanning)
- Calendar source selection interface for managing which sources belong to each calendar set
- Visual Google Calendar integration - select multiple calendars directly from your Google account
- Dedicated calendar management page at `/manage` with full CRUD operations

### Fixed
- Pre-commit hook configuration: updated Biome schema to 2.3.14, suppressed legacy JS lint rules (`noInnerDeclarations`, `noArguments`, `noSelfCompare`, `noRedeclare`) consistent with existing `noVar: off` policy; created `phpstan.neon` so PHPStan resolves its target path; fixed SC2086 (unquoted variables) and expression injection in GitHub Actions workflows; updated `actions/cache` from v3 to v4
- Night mode styling and theme switching functionality
- Settings modal not opening for authenticated users (incorrect button selectors)
- JavaScript initialization issues after authentication system changes
- CSS class name validation for dynamically generated calendar styles
- Missing core layout styles lost during SCSS modularization
- `/all-calendars` endpoint errors when Google Calendar authentication fails
- Calendar set selection modal now shows proper database-driven calendar sets instead of static config data
- Google Calendar color import now preserves original calendar colors when adding calendars through mass selector
- Fixed OAuth scopes to include calendar access during Google authentication (now requests `calendar.readonly` scope along with basic profile scopes)
- Sign out button now properly logs out users and invalidates sessions
- Added missing `apiIndex` method to CalendarController for API calendar data endpoint
- Repaired failing test suite by adding `UserFactory` and aligning authentication feature tests with Google OAuth-only routes and protected home behavior
- Improved malformed event diagnostics to include title, calendars, and start/end values, and deduplicated repeated malformed-event warnings/errors to prevent unbounded log growth
- Fixed `.gitignore` database rules so source files like factories are tracked in git and available in CI
- Fixed Dusk browser test class naming collision (`CalendarSelectorTest` vs `SettingsModalTest`) that caused CI browser-tests fatal redeclare errors
- Updated Dusk browser tests to authenticate before visiting protected calendar routes and replaced outdated auth-status route assertions with `/api/user`
- Fixed CI Dusk authentication persistence by forcing `SESSION_DRIVER=file` for the test server and browser test execution steps
- Fixed `CalendarTest` switcher selector to use `#settings-btn` (current UI) instead of removed `#calendar-selector-btn`, resolving the last failing CI Dusk assertion

### Changed
- **Authentication System**: Migrated to Google OAuth using Laravel Socialite (replaces password-based login)
- **Database-Driven Configuration**: Calendar sources and sets now managed in database instead of static files
- **Code Organization**: Modularized 1,275-line style.scss into focused SCSS partials; reorganized JavaScript modules
- **CSS Utilities**: Added sanitization functions for valid CSS class names (PHP: StringHelper, JS: CssUtils)
- Unified settings modal with calendar management, authentication, and debug options
- All calendar access now requires user authentication (no anonymous access)
- Festival debug options moved to settings modal (visible only in debug mode)
- Google authentication interface integrated into settings modal
- CalendarService updated to read from database with fallback to static configuration
- Calendar configuration now supports per-user customization through database storage
- Development mode ribbon now dynamically adjusts width based on branch name length
- CI workflow now runs Laravel tests and browser tests in a single job to avoid duplicating dependency install and asset build steps
- Renamed CI workflow to `Laravel and Browser Tests` and updated dependent workflow references (auto-merge trigger)
- Renamed the combined CI job key/name from generic `tests` to `laravel-browser-tests` / `Laravel and Browser Tests` for clearer status checks

### Removed
- Legacy AuthController and all associated routes (`/token`, `/auth/google/authorize`, `/auth/google/status`, `/auth/google/check`)
- Legacy authentication UI section from settings modal
- Legacy token.blade.php view for file-based authentication
- File-based Google token storage system (replaced with user-specific database storage)
- Legacy authentication JavaScript functions (initAuthSettings, loadAuthStatus, renderAccountStatus, revokeAuth)
- GoogleAuthService file token methods (loadFileToken, saveTokenToFile)
- Support for anonymous/guest calendar access (all users must now authenticate)
- AuthControllerTest (functionality no longer exists)
- Standalone Google sign-in button (functionality integrated into settings modal)

## [2.1.5] - 2026-02-04

### Fixed
- Fixed `/all-calendars` endpoint requiring authentication when no Google calendars configured (returns empty array for Google calendars but allows iCal sources)
- Fixed all Dusk browser tests by ensuring Vite hot file is moved to backup before test execution (forces use of built assets instead of dev server, then restored after tests complete)
- Updated browser tests to use `assertPresent` and `pause` instead of `waitFor` for better element detection reliability
- Fixed `test_vite_assets_loaded` to check for correct built asset paths
- Fixed `test_switching_calendar_sets` to use existing "all" calendar set instead of non-existent "work" set
- Fixed `assertSourceDoesntContain` method name to correct `assertSourceMissing` in JavaScript tests

### Changed
- DuskTestCase now moves hot file to backup instead of deleting it, preserving all file attributes when running in Sail
- Browser tests now use pause with assertPresent pattern for more reliable element detection in Dusk

## [2.1.4] - 2026-02-02

### Added
- Default Google account configuration to services config
- Enhanced GoogleCalendarService to use default account settings

### Fixed
- Improved code formatting and configuration handling in AppServiceProvider

## [2.1.3] - 2026-02-02

### Fixed
- Config override loading now correctly looks in `storage/app/config/` instead of old `etc/config/` location
- AppServiceProvider updated to use proper Laravel storage path for config overrides

## [2.1.2] - 2026-02-02

### Changed
- Moved SCSS files from `templates/scss/` to `resources/css/festivals/` for better Laravel structure
- Updated build configuration to use new SCSS location
- Established `storage/app/config/` as the standard location for config overrides
- Added automatic config migration script for `composer update`

### Removed
- Legacy Twig template files (replaced by Blade templates)
- Old `data/` and `etc/` directories
- Empty `bin/` and `cache/` directories

### Fixed
- File organization now follows Laravel conventions
- SCSS compilation works from proper Laravel resource location

## [2.1.1] - 2026-02-02

### Fixed
- Code formatting and consistency improvements
- Minor JavaScript syntax refinements for better iOS 12 compatibility

## [2.1.0] - 2026-02-02

### Added

#### iOS 12 Compatibility
- iOS 12 JavaScript compatibility through comprehensive ES5 conversion
- `resources/js/ios12-polyfills.js` - Polyfills for modern JavaScript features (Array.includes, String.includes, Array.find, Object.assign, fetch, Promise, Element.closest)
- Babel configuration for automatic ES5 transpilation targeting iOS 12
- Vite legacy plugin with iOS 12 browser target for automatic polyfill injection
- iOS 12 compatibility test page at `/ios12-test.html`

### Changed

#### JavaScript Modernization for Legacy Support
- Converted all arrow functions to regular `function()` syntax across all JavaScript files
- Replaced template literals (backticks) with string concatenation for iOS 12 compatibility
- Replaced optional chaining operators (`?.`) with safe property access checks
- Converted `const`/`let` declarations to `var` for broader browser support
- Replaced `for...of` loops with traditional for loops for array/object iteration
- Replaced modern array methods (`.find()`) with traditional loop-based implementations

#### Build System
- Updated `vite.config.js` with `@vitejs/plugin-legacy` for automatic legacy bundle generation
- Added `babel.config.js` with ES5 preset targeting iOS 12 Safari
- Build process now generates both modern and legacy JavaScript bundles automatically
- Added iOS 12 polyfills as first import in main application bundle

### Fixed
- JavaScript runtime errors on iOS 12 Safari due to unsupported ES6+ features
- Calendar functionality now works on legacy mobile browsers
- Event processing and display compatibility with older Safari versions
- Theme switching and festival animations work on iOS 12
- Modal dialogs and notification system compatible with legacy browsers

## [2.1.0] - 2026-02-01

### Changed
- **Upgraded to Laravel 12** - Minimum PHP version updated to 8.2
- Updated all framework dependencies for Laravel 12 compatibility

### Added

#### Easter Festival Theme
- Easter theme with animated egg emoji decorations replacing zeros in timestamps
- Easter egg bouncing animation (0.6s ease-in-out)
- Animated grass decoration at bottom of page with swaying motion
- Festival-specific CSS in `templates/scss/easter.scss`

#### Festival System
- New `config/festivals.php` configuration for managing seasonal themes
- Festival detection based on actual calendar dates using `easter_date()` function
- Easter theme: Good Friday through Easter Monday (4 days)
- Christmas theme: Full month of December
- Debug query parameter support: `?festival=easter|christmas|none`
- Extensible architecture for adding new festivals

#### JavaScript Improvements
- `resources/js/festival-utilities.js` - Festival callback system for DOM transformations
- Festival utilities now included in Vite bundle instead of separate script
- Callback hooks: `afterRenderDateTime`, `afterRenderEvents`

#### Build System Improvements
- Vite configuration now watches and compiles SCSS files automatically
- SCSS compiler integrated into Vite dev server
- Vite output changed to `public/static/build/` with proper structure
- Updated `package.json` build:sass to process all SCSS files in `templates/scss/`
- Build process now auto-compiles all festival themes
- Added GitHub Actions workflow for Vite builds and Selenium/Dusk browser tests

#### Documentation
- Created consolidated `MIGRATIONS.md` with all migration guides
- Includes Laravel conversion, calendar configuration, and Google credentials storage guides
- Organized root directory: moved documentation to `docs/` folder
- Updated README and QUICKSTART with modern setup guides

### Changed

- `app/Services/ThemeService.php` - Now uses festival configuration system
- `vite.config.js` - Added SCSS compilation plugin and output directory configuration
- `index.blade.php` - Festival selector UI for debug mode, Vite bundle now includes festival utilities
- `docket-main.js` - Enhanced initialization to wait for SunCalc library
- `.gitignore` - Added `/public/static/build` for Vite-generated files
- Holiday detection uses proper Easter date calculation instead of hard-coded date range

### Fixed

- Easter eggs no longer display in February (now only during Easter weekend)
- SunCalc "not yet loaded" warnings eliminated
- CSS asset path issues with Vite rebuild

### Developer Experience

- SCSS changes now hot-reload via Vite dev server
- Festival configuration centralized for easy customization
- New festival themes can be added by updating `config/festivals.php`
- Cleaner separation between source files (`resources/`) and built assets

---

## [2.0.0] - 2026-02-01

### Major Changes - Laravel 11 Conversion

This release represents a complete architectural overhaul, converting the application from a custom PHP structure to Laravel 11.

### Added

#### Core Laravel Structure
- Laravel 11 framework integration
- Standard Laravel directory structure (`app/`, `config/`, `routes/`, `resources/`, `storage/`, `tests/`)
- Artisan command-line tool
- Blade templating engine
- Comprehensive configuration system

#### Application Files
- `app/Http/Controllers/CalendarController.php` - Main application controller
- `app/Http/Controllers/Controller.php` - Base controller
- `app/Console/Kernel.php` - Console command kernel
- `app/Providers/AppServiceProvider.php` - Service provider
- `bootstrap/app.php` - Laravel 11 application bootstrap
- `bootstrap/providers.php` - Service provider registration
- `public/index.php` - Laravel entry point
- `public/.htaccess` - Apache rewrite rules
- `artisan` - Artisan CLI tool

#### Configuration Files
- `config/app.php` - Application configuration
- `config/cache.php` - Cache configuration
- `config/session.php` - Session configuration
- `config/logging.php` - Logging configuration
- `config/filesystems.php` - Filesystem configuration
- `config/view.php` - View configuration
- `config/services.php` - Third-party services (Google Calendar, location)
- `.env.example` - Environment configuration template
- `pint.json` - Laravel Pint (code style) configuration

#### Routing
- `routes/web.php` - Web routes definition
- `routes/api.php` - API routes definition
- `routes/console.php` - Console commands definition

#### Views (Blade Templates)
- `resources/views/index.blade.php` - Main calendar view
- `resources/views/calendar.blade.php` - Single calendar view
- `resources/views/all-calendars.blade.php` - All calendars view
- `resources/views/calendars.css.blade.php` - Dynamic CSS
- `resources/views/docket.js.blade.php` - Dynamic JavaScript

#### Testing
- `tests/TestCase.php` - Base test case
- `tests/Feature/` - Feature tests directory
- `tests/Unit/` - Unit tests directory
- `phpunit.xml` - PHPUnit configuration

#### Storage Structure
- `storage/app/` - Application storage
- `storage/framework/cache/` - Framework cache
- `storage/framework/sessions/` - Session storage
- `storage/framework/views/` - Compiled views
- `storage/logs/` - Application logs

#### Documentation
- `README.md` - Updated with Laravel installation instructions
- `LARAVEL_MIGRATION.md` - Comprehensive migration guide
- `CHANGELOG.md` - This file

#### Scripts
- `bin/laravel-migrate.sh` - Automated migration helper script

### Changed

#### Composer Dependencies
- Updated to Laravel 11.48.0
- Added `laravel/framework` ^11.0
- Added `laravel/tinker` ^2.9
- Updated `google/apiclient` to ^2.18
- Updated `guzzlehttp/guzzle` to ^7.5
- Removed `twig/twig` (replaced with Blade)

#### Development Dependencies
- Added `fakerphp/faker` ^1.23
- Added `laravel/pint` ^1.13
- Added `laravel/sail` ^1.26
- Added `mockery/mockery` ^1.6
- Added `nunomaduro/collision` ^8.0
- Added `phpunit/phpunit` ^11.0

#### Autoloading
- PSR-4 autoloading for `App\` namespace
- PSR-4 autoloading for `Database\Factories\` and `Database\Seeders\`
- PSR-4 autoloading for `Tests\` namespace

#### Application Logic
- Moved from procedural code in `lib/docket.lib.php` to OOP controller methods
- Converted Twig template logic to Blade
- Implemented Laravel routing system
- Implemented Laravel request/response cycle

#### Environment Configuration
- Moved configuration from PHP constants to `.env` file
- Added Laravel-specific environment variables
- Maintained backward compatibility with `MY_LAT`, `MY_LON`

#### Static Assets
- Copied from `htdocs/static/` to `public/static/`
- Updated asset paths in views

#### Git Configuration
- Updated `.gitignore` for Laravel conventions
- Added storage directory `.gitignore` files
- Added Laravel-specific ignore patterns

### Maintained (Backward Compatibility)

#### Legacy Directories
- `htdocs/` - Original directory maintained
- `lib/` - Original library files maintained
- `templates/` - Original Twig templates maintained
- `calendars.inc.php` - Calendar configuration file location

#### Legacy Functionality
- Calendar configuration format
- Google Calendar integration
- iCal proxy functionality
- Theme switching (day/night)
- Festival detection (Christmas theme)
- Git branch detection in debug mode

### Removed

#### Deprecated Dependencies
- `twig/twig` - Replaced with Blade templating
- `laravel/socialite` - Not needed
- `laravel/pail` - Not needed
- `league/oauth1-client` - Not needed

### Migration Path

For upgrading existing installations:

1. Backup current installation
2. Pull latest changes
3. Run `bin/laravel-migrate.sh` or follow manual steps in README.md
4. Update `calendars.inc.php` if needed
5. Configure `.env` file
6. Copy static assets to `public/static/`
7. Test application: `php artisan serve`

### Breaking Changes

- **Entry Point**: Changed from `htdocs/index.php` to `public/index.php`
- **Web Root**: Changed from `htdocs/` to `public/`
- **Templating**: Changed from Twig to Blade (old templates still in `templates/`)
- **Routing**: All routes now managed by Laravel router
- **Autoloading**: Now uses Composer PSR-4 autoloading

### Notes for Developers

- Use `php artisan` for command-line tasks
- Use `./vendor/bin/pint` for code formatting
- Use `php artisan test` to run tests
- Controllers are in `app/Http/Controllers/`
- Views are in `resources/views/`
- Configuration is in `config/` and `.env`
- See `LARAVEL_MIGRATION.md` for detailed migration guide

### Security

- Laravel's CSRF protection enabled
- Environment-based configuration
- Secure session handling
- Input validation support

### Performance

- Opcode caching support
- Route caching: `php artisan route:cache`
- Config caching: `php artisan config:cache`
- View caching: `php artisan view:cache`

### Future Roadmap

- Complete migration of `lib/` functions to Services
- Full Twig to Blade template conversion
- Add comprehensive test coverage
- Database integration for calendar storage
- API authentication for token endpoint
- Queue support for background tasks

---

## Previous Versions

### [1.x] - Before Laravel Conversion

Custom PHP application with:
- Twig templating
- Manual routing in PHP files
- Custom library files in `lib/`
- Direct Google Calendar API integration
- iCal proxy support
