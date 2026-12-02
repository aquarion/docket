<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.5.2
- laravel/framework (LARAVEL) - v12
- laravel/prompts (PROMPTS) - v0
- laravel/dusk (DUSK) - v8
- laravel/mcp (MCP) - v0
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- phpunit/phpunit (PHPUNIT) - v11

## Skills Activation

This project has domain-specific skills available. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan

- Use the `list-artisan-commands` tool when you need to call an Artisan command to double-check the available parameters.

## URLs

- Whenever you share a project URL with the user, you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain/IP, and port.

## Tinker / Debugging

- You should use the `tinker` tool when you need to execute PHP to debug code or query Eloquent models directly.
- Use the `database-query` tool when you only need to read from the database.

## Reading Browser Logs With the `browser-logs` Tool

- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)

- Boost comes with a powerful `search-docs` tool you should use before trying other approaches when working with Laravel or Laravel ecosystem packages. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic-based queries at once. For example: `['rate limiting', 'routing rate limiting', 'routing']`. The most relevant results will be returned first.
- Do not add package names to queries; package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'.
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit".
3. Quoted Phrases (Exact Position) - query="infinite scroll" - words must be adjacent and in that order.
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit".
5. Multiple Queries - queries=["authentication", "middleware"] - ANY of these terms.

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.

## Constructors

- Use PHP 8 constructor property promotion in `__construct()`.
  - <code-snippet>public function \_\_construct(public GitHub $github) { }</code-snippet>
- Do not allow empty `__construct()` methods with zero parameters unless the constructor is private.

## Type Declarations

- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<code-snippet name="Explicit Return Types and Method Params" lang="php">
protected function isAccessible(User $user, ?string $path = null): bool
{
    ...
}
</code-snippet>

## Enums

- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.

## Comments

- Prefer PHPDoc blocks over inline comments. Never use comments within the code itself unless the logic is exceptionally complex.

## PHPDoc Blocks

- Add useful array shape type definitions when appropriate.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using the `list-artisan-commands` tool.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## Database

- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries.
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `list-artisan-commands` to check the available options to `php artisan make:model`.

### APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## Controllers & Validation

- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

## Authentication & Authorization

- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Queues

- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

## Configuration

- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- Since Laravel 11, Laravel has a new streamlined file structure which this project uses.

## Laravel 12 Structure

- In Laravel 12, middleware are no longer registered in `app/Http/Kernel.php`.
- Middleware are configured declaratively in `bootstrap/app.php` using `Application::configure()->withMiddleware()`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- The `app\Console\Kernel.php` file no longer exists; use `bootstrap/app.php` or `routes/console.php` for console configuration.
- Console commands in `app/Console/Commands/` are automatically available and do not require manual registration.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- You must run `vendor/bin/pint --dirty` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test`, simply run `vendor/bin/pint` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This application uses PHPUnit for testing. All tests must be written as PHPUnit classes. Use `php artisan make:test --phpunit {name}` to create a new test.
- If you see a test using "Pest", convert it to PHPUnit.
- Every time a test has been updated, run that singular test.
- When the tests relating to your feature are passing, ask the user if they would like to also run the entire test suite to make sure everything is still passing.
- Tests should cover all happy paths, failure paths, and edge cases.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files; these are core to the application.

## Running Tests

- Run the minimal number of tests, using an appropriate filter, before finalizing.
- To run all tests: `php artisan test --compact`.
- To run all tests in a file: `php artisan test --compact tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `php artisan test --compact --filter=testName` (recommended after making a change to a related file).
  </laravel-boost-guidelines>

=== Aquarion specific lessions ===

## Changelog Management

- Keep [docs/CHANGELOG.md](../docs/CHANGELOG.md) up to date with all changes
- Add entries to the `[Unreleased]` section before completing work
- Use existing sections: Added, Changed, Fixed, Removed, Deprecated
- Create new subsections as needed (e.g., "Easter Festival Theme", "Laravel 12 Upgrade")
- Update this file in the same PR/commit as the feature implementation

## General Laravel Development Lessons

- **Always check Artisan command options first** - Use `php artisan command:name --help` to see available flags before implementing complex workarounds. For example, `php artisan key:generate --env=testing` is simpler than storing test keys in config files.
- **Use Sail consistently** - This project uses Laravel Sail for Docker containerization. Always use `./vendor/bin/sail` commands instead of `php artisan serve`. The application runs on `http://localhost` via Sail, not on a custom port with artisan serve.

## Code Modularization - CRITICAL Safety Protocol

**NEVER delete code during file splits without complete verification**:

- **Audit first**: Do complete inventory of ALL functions/classes/styles before splitting monolithic files
- **Diff verification**: Use `wc -l` and `diff` tools to compare before/after line counts and content
- **Incremental testing**: Test functionality after each module is split, not after the entire refactor
- **Keep originals**: Preserve original files as `.old` until split is verified complete
- **Common failures**: Missing JavaScript functions (updateTheme, getTodayEvents), missing CSS layouts (#switch, #datetime, #nextUp)

Pattern of data loss during modularization has occurred multiple times:

- JavaScript function splits lost critical UI functions
- SCSS modularization lost core layout styles and positioning
- Always verify nothing is lost when moving from monolithic to modular structure

## Debugging Methodology - Git Comparison First

**CRITICAL**: When encountering complex syntax/structural errors, ALWAYS compare to last working version BEFORE deep debugging:

- Use `git diff HEAD -- filename` to see what changed since last commit
- Structural damage from edits is often the real issue, not the symptoms
- Revert to working version with `git checkout HEAD -- filename` then apply minimal fixes
- Don't get lost debugging symptoms when the structure is broken

=== docket-specific lessons ===

# Docket Development Lessons

## Parameter Refactoring Across Layers

When renaming parameters (e.g., `version` → `calendar_set`), search comprehensively:

- Backend controllers: validation rules and parameter access
- Frontend JavaScript: constant names and fetch URLs
- HTML templates/views: query parameters and generated links
- Dynamic JS generation: blade templates that output JavaScript
- Comments and docstrings

**Search all file types**: `.php`, `.js`, `.blade.php` - use `grep_search` with broad patterns first.

## Lazy-Loading vs Eager Validation

The GoogleAuthService uses lazy validation (validates in methods, not constructor) for better performance:

- Do not change implementation to match test expectations
- Update tests to match implementation instead
- If testing validation, call the validating method within the test
- Document lazy-loading behavior in method comments
- This pattern is preferred: validate only when needed

## Tests Can Drift from Implementation

After HTML/component changes, verify related tests still match structure:

- Browser tests are fragile - they break when DOM selectors change
- Always search for test files referencing changed elements
- Run browser tests when making UI structure changes
- Check test selectors: `#switch a` → `#calendar-selector-btn` after button conversion

## File State Changes Between Requests

- Always use `read_file` to check current state before editing
- Context warnings about file modifications should trigger a read
- Auto-formatters (Pint, Biome) may modify files between requests
- Don't assume file content from previous reads

## JavaScript Template Structure (docket-js.blade.php)

The Blade template generates production JavaScript - syntax errors cascade:

- **Function Definition Order**: Functions must be defined before they're called in generated JS
- **Brace Structure**: Missing/extra braces break entire production script
- **Context Preservation**: Use `var self = this;` pattern when converting arrow functions in timers
- **Always rebuild**: Template changes require `npm run build` to take effect
- **Always test syntax**: `curl -s "https://docket.hubris.house/docket.js" | node --check`

## ES5 Compatibility (iOS 12 Support)

**This application must support iOS 12 Safari, which only supports ES5 JavaScript.** When making changes to JavaScript, ensure that the generated code remains ES5 compatible. This may require using older syntax and patterns rather than modern ES6+ features.

Systematic conversion patterns for legacy browser support:

- Arrow functions: `=>` → `function() {}`
- Variables: `const`/`let` → `var`
- Array iteration: `.forEach()` → traditional `for` loops
- Async requests: `fetch()` → `XMLHttpRequest`
- Template literals: `` `${var}` `` → `"" + var + ""`
- Optional chaining: `obj?.prop` → `obj && obj.prop`

## Multi-Account Support Pattern

For Google Calendar API multi-account support:

- All accounts use the same credentials file: `storage/app/google/credentials.json` (or native authentication on GCP)
- Account-specific tokens: `storage/app/google/tokens/token_{account}.json`
- Implement fallback: specific path → default path
- Pass account parameter through entire auth chain
- Test both account-specific and default paths
- All credentials and tokens are accessed via Laravel Storage facade

## Cache Design for Calendar Data

- Cache keys include filtered value: `calendars:filtered:{$setId}`
- Use reasonable TTL: 15 minutes for calendar data
- Provide manual clearing method: `clearCache()`
- Document cache invalidation strategy for future enhancements
- Use Redis for performance optimization on frequently accessed data

## Festival/Theme Detection

- Festival is server-side determined value
- Pass to JavaScript via config constant: `CALENDAR_SET` and `FESTIVAL`
- Browser periodically checks if festival changed during refresh cycle
- Force full reload on change: `window.location.reload(true)`
- Check happens every 5 minutes (refresh cycle interval)

## Pre-Change Verification Checklist

- [ ] Search all references to changed parameter/variable names
- [ ] Update comments and docstrings to reflect actual behavior
- [ ] Verify tests match implementation (not vice versa)
- [ ] Check related tests in different files remain valid
- [ ] Run build: `npm run build` for JS changes
- [ ] Run full test suite before finalizing
- [ ] Verify backward compatibility where needed
- [ ] Cache keys are unique and descriptive

## Key Files for Refactoring

When making changes, these files often need updates:

1. `app/Http/Controllers/CalendarController.php` - validation and response
2. `resources/views/index.blade.php` - HTML template
3. `resources/views/docket-js.blade.php` - dynamic JS generation
4. `public/static/js/docket-*.js` - JavaScript logic
5. `tests/Browser/*.php` - browser tests with selectors
6. `tests/Unit/*.php` - unit tests
7. `app/Services/*.php` - business logic

## Vite and Asset Bundling

When working with Vite for asset bundling:

### Import Path Resolution

- Vite expects all source files in `resources/` directory (resources/js/, resources/css/)
- Files in `public/` are for built/static assets, not source files
- From `resources/js/app.js`, import other files in resources using relative paths: `import './date-utils.js'`
- To import from `public/` directory: use `../../public/static/js/file.js` (go up from resources/js/ to project root)
- NEVER use paths like `../../../public/` - that goes too far up the directory tree
- Test imports with `npm run build` before committing

### ES Module Imports

- Import libraries correctly: `import ICAL from 'ical.js'` or `import SunCalc from 'suncalc'`
- Not: `import 'ical.js'` (unless you only want side effects)
- Assign to window if needed: `window.ICAL = ICAL;`
- For libraries with default exports, use named imports when appropriate

### Generated Files Organization

- All generated front-end assets must go through Vite (inputs in `vite.config.js`),
  so they land in `public/build/` and are referenced with `@vite(...)` / `Vite::asset(...)`
- Production nginx only serves `/build/` as static files; everything else is routed
  to PHP, so a file written anywhere else under `public/` will 404 in production

### Node.js Version Compatibility

- Vite 7+ requires Node.js 20.19+ or 22.12+
- If user encounters version errors, they need to upgrade Node.js (via nvm or system package manager)
- Don't try to downgrade Vite - let user upgrade Node.js

### Build Process

- After changes to JS/CSS: run `npm run build` to compile
- For development: `npm run dev` starts Vite dev server with HMR (requires compatible Node.js version)
- Laravel serves built assets from `public/build/` automatically via @vite directive
- Test that application works after Vite build before considering migration complete

## Browser Testing with Dusk

- Laravel Dusk is installed for browser testing (Selenium/ChromeDriver based)
- Test files go in `tests/Browser/`
- Run with: `php artisan dusk`
- Application must be running (`php artisan serve`) before running Dusk tests
- Wait for elements with `->waitFor('.selector', seconds)` before assertions
- Use `->pause(milliseconds)` when testing animations or transitions
- Browser tests are fragile - keep selectors specific but stable

## Debugging and Development Best Practices

### Error Message Analysis First

**CRITICAL**: Always read error messages literally before exploring complex explanations.

- `NotificationUtils.info is not a function` = missing method, not timing/loading issues
- `syntax error, unexpected variable "$decrypted", expecting "function"` = orphaned code outside functions
- `SQLSTATE[HY000]: General error: 1 no such table: calendar_sets` = missing migrations, not application logic

### Container Environment Awareness (Laravel Sail)

**This application runs in Laravel Sail containers** - always think "container-first":

- Use `./vendor/bin/sail artisan` instead of `php artisan`
- Use `./vendor/bin/sail exec laravel.test` for container file operations
- Check `./vendor/bin/sail ps` to verify all services are running before debugging
- Application runs on `http://localhost` (port 80) via Sail, not `php artisan serve` on 8000
- Database is inside container: `/var/www/html/database/database.sqlite`
- Redis connection issues may resolve themselves as container services stabilize

### Security Best Practices

**Authentication Token Handling:**

- Never expose API tokens to browser via `window.userToken` or similar (XSS risk)
- Use session-based authentication with CSRF tokens for same-domain SPAs
- API routes: use `auth` + `web` middleware, not `auth:sanctum` for session auth
- Keep Google OAuth tokens server-side only - frontend never needs direct access
- Google tokens are stored in database and used only by backend services

### Systematic Legacy Code Removal

When removing authentication systems or major components:

- Search comprehensively: routes, controllers, services, JavaScript, views, tests, documentation
- Remove in layers: routes → controllers → services → frontend → tests
- Check for orphaned code fragments that can cause syntax errors
- Update initialization code that calls removed functions (`initAuthSettings`)
- Run migrations to ensure database changes are applied
- Rebuild frontend assets after JavaScript changes

### Development Process

- **Start simple**: Check if function exists before investigating complex dependency issues
- **Run migrations after major changes**: `./vendor/bin/sail artisan migrate --force`
- **Rebuild assets after JS changes**: `npm run build`
- **Clear caches when in doubt**: `./vendor/bin/sail artisan cache:clear`
- **Test incrementally**: Fix one error, verify fix, then move to next

### Missing Dependencies/Methods

- Check if methods exist before assuming loading issues: `grep -r "methodName" resources/js/`
- Add missing methods rather than complex workarounds
- Verify script loading order only after confirming methods exist
- Common missing methods: `NotificationUtils.info()` may need to be added alongside existing `warning`, `error`, `success`
