# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Fundamental Principles

1. **Declarative Code**: Express _what_ to do, not _how_ to do it
2. **Composition over Inheritance**: Small components that combine together
3. **Immutability**: Server-owned state reaches Vue as Inertia props; values passed between PHP layers are readonly
4. **Type Safety**: Explicit PHP type hints and return types; typed `defineProps` on every Vue component
5. **Performance First**: Optimizations from the start, not afterwards
6. **KISS (Keep It Simple)**: Simplicity over complexity, always

## Code Practices

- **Single Responsibility**: Each module has a single responsibility
- **DRY (Don't Repeat Yourself)**: Reuse through composition
- **YAGNI (You Aren't Gonna Need It)**: No premature abstractions
- **Fail Fast**: Validation and explicit errors immediately

## Technology Stack

- **Backend:** Laravel 13 + PHP 8.4
- **Frontend:** Vue 3 + Inertia.js v2 + Tailwind CSS v4 + daisyUI 5 + Vite 6; Pinia holds only the auth-modal state (`resources/js/stores/ui.js`)
- **Database:** PostgreSQL 17 via `pgvector`
- **Queues:** database driver locally, Redis + Horizon in production
- **Infrastructure:** Docker + Nginx, deployed to AWS (see `infra/`, `docs/deployment.md`)

## Development Commands

```bash
composer run dev     # PHP server + queue listener + pail logs + Vite, concurrently
npm run dev          # Frontend only
npm run build        # Build assets
npm run lint         # ESLint over resources/js
npm run format       # Prettier write
npm run format:check # Prettier check, as CI runs it

composer run test                                     # config:clear, then full suite in 4 processes
php artisan test --compact tests/Feature/Some/File.php # single file
php artisan test --compact --filter=testName          # single test
vendor/bin/pint --dirty                               # format changed PHP
composer analyse                                      # PHPStan (level 6); run before pushing
npm run test:e2e                                      # Playwright E2E; needs `npm run build` first
```

CI's `test` job runs `composer analyse` before the test suite, so a PHPStan error fails the PR without any test running. The `e2e` job runs the Playwright suite and the `eval` job runs `search:benchmark`; `deploy` waits for both.

Project Artisan commands: `titles:refresh-searchable`, `admin:grant {username}`, `admin:revoke {username}`, `run:job`, `search:evaluate`, `search:explain`, `search:benchmark`, `db:benchmark`, `db:export`.

### Tests need a real PostgreSQL database

`phpunit.xml` pins `DB_CONNECTION=pgsql` against a `tmdb_test` database. SQLite is not an option — search depends on `tsvector`/`ts_rank` and similarity on pgvector operators, and SQLite's loose FK enforcement made error-recovery tests non-deterministic. Create that database before running the suite; see `docs/testing.md`.

### End-to-end tests (Playwright)

`tests/e2e` holds a small Playwright suite for journeys only a browser can break (scrolling, cookies, modals, Inertia partial reloads). It is not a second copy of the PHPUnit suite: test rules and edge cases in PHPUnit, and add an E2E test only for a user journey.

- `playwright.config.js` starts `php artisan serve` on :8010 with `APP_ENV=e2e`, so Laravel loads `.env.e2e` instead of `.env`: database `tmdb_e2e`, array cache, sync queue, and no API keys. Mail goes to `storage/logs/mail.log` (the `mail` log channel); `tests/e2e/support/mailbox.js` reads the latest message to an address and returns a link from it, so the reset and verification tests follow the real emailed link. `OpenAIEmbeddingService` fails fast without a key, so search falls back to lexical ranking without calling OpenAI.
- Global setup runs `migrate` and `E2eSeeder`, which upserts the catalogue in `tests/e2e/fixtures/catalogue.json`. Tests read the same file through `tests/e2e/support/catalogue.js` instead of hardcoding names or counts. Both E2E seeders refuse to run outside `APP_ENV=e2e`.
- Tests never share mutable state: a test that signs in takes the `signedIn` fixture, which creates a fresh user through `E2eUserSeeder` and signs in over HTTP; `unverifiedUser` comes from `E2eUnverifiedUserSeeder`. There are no test-only routes.
- The fixtures in `tests/e2e/support/fixtures.js` abort every request that leaves the app's host, and fail a test on any uncaught page error. Stub a third party with `page.route()` (see the ipapi.co stub in `account.spec.js`).
- Locate elements by role and accessible name. When a locator needs a hook, give the markup a real accessible name (`TitleCard` is an `article` named after its title, `TitleGrid` a region named by its heading) rather than a `data-test` attribute. Wait for a response or a visible state, never a fixed delay.

## Architecture Overview

Laravel + Vue 3 SPA bridged by **Inertia.js v2**. `routes/api.php` is deliberately empty — every route lives in `routes/web.php` so it shares the session, CSRF and viewer cookies. Pages receive data as Inertia props. Six component-level JSON endpoints (`title-show`, `title-similar`, `search-title`, `search-answer`, `title-graph-neighbors`, `user.post-title-event`) also live there, and the client reaches them only through `resources/js/utils/api.js`; ESLint blocks `fetch` and `axios` elsewhere.

`Title` is the central model: movies and TV live in one table discriminated by `type`. Genres, keywords, production companies, providers and people are many-to-many; language is a direct FK.

### Viewer context and the two global Title scopes

Viewer preferences are server-owned. The movie/TV mode and a guest's country live in encrypted cookies written by `PATCH /preferences` (`ViewerPreferenceController`); a signed-in user's country is `users.country_id`. `ResolveViewerContext` (web middleware) turns them into an `App\Data\Contexts\ViewerContext` bound for that request only, and the client reads them back from the shared `viewer` prop — never from a store of its own.

Both scopes live in `app/Models/Scopes/` and read `ViewerContext::current()`, which is `null` outside web requests, so queue workers and commands see no viewer filtering by construction. Jobs still call `withoutGlobalScopes()` explicitly, because a `sync`-driver job runs inside the request that dispatched it.

- `AvoidedKeywordScope` — hides titles tagged with the viewer's avoided keywords.
- `TitleTypeScope` — narrows to `titles.type` when the viewer has picked movie or TV.

Lists honour both scopes; lookups by id or slug (`Title` route binding, the graph root) ignore both, so direct links always resolve. Only the scopes and the shared `viewer` prop in `HandleInertiaRequests` call `ViewerContext::current()`; everything else takes `ViewerContext` as an argument (controller method injection, then passed down).

### Modules

A light modular monolith: capabilities are folders under `app/Services`, sharing one database and one set of Eloquent models. Entry points (controllers, jobs, commands, models, pipelines) stay where Laravel expects them. The README has the module diagram.

Each module exposes a few entry services; the rest of its classes are internal, by convention rather than by test. Call a module through its entry services. The `search:*` diagnostics are the one exception: they may read Search internals.

| Module | Entry services | Internal | Called from |
| --- | --- | --- | --- |
| `Catalog` | `TitleBrowseService` (browse rows, paginated listings, title detail), `TitleRelations` (viewer eager loads, for other modules), `TmdbImage` | | Genre, Provider, Keyword, Language, Title controllers; title resources |
| `Ingestion` | `TitleService`, `TmdbApiService`, `WatchProviderSyncService`, `Credits/TmdbCreditService`, `Providers/ProviderCatalogImporter`, `Providers/TitleProviderWriter`, `Providers/WatchmodeService`, `Providers/StreamingAvailabilityService` | `NameSlugger`, `TmdbCreditNormalizer`, `TmdbCreditSelector`, `ProviderCatalog`, `ProviderMerger` | `Fetch*`, `Enrich*`, `Import*` jobs, `TitlesBatchInsertJob`, `Pipelines/Stages`, seeders |
| `Search` | `TitleSearchService` (quick search, search page), `TitleAnswerService` (LLM picks), `HybridSearchService` (ranking), `SearchDocumentBuilder` | `HypotheticalDocumentGenerator`, `FaithfulnessJudge` | `SearchController`, search-embedding jobs, `search:*` commands |
| `KnowledgeGraph` | `GraphService` (neighbourhoods, similar titles), `ConstellationService`, `ReasonBuilderService`, `TitleDocumentBuilder` | | `TitleGraphController`, `TitleController@similar`, `HomeController`, embedding and similarity jobs |
| `Personalisation` | `TitleInteractionService`, `TasteService`, `RecommendationService`, `OnboardingService`, `UserTitleListService` | | `TitleEventController`, `UserTitleListController`, `OnboardingController`, `HomeController`, `RefreshStaleTastesJob` |
| `Accounts` | `UserService` (registration, Google sign-in, password reset, profile), `AvatarService` | | Auth controllers, `ProfileController`, `ViewerPreferenceController`, `admin:*` commands |
| `Llm` (platform) | `LlmGateway`, `OpenAIEmbeddingService` | | Search, Personalisation, the title and search embedding jobs |
| `Telemetry` (platform) | `LatencyTrace` (steps of a search request), `Stopwatch` (elapsed milliseconds) | | Search, Llm, `LogSearchLatency` middleware, `MeasureDatabaseCost` job middleware, `search:benchmark` |
| `Database` (ops) | `QueryCounter` | | `MeasureDatabaseCost` job middleware, `db:*` commands |

Each folder holds one kind of class:

- `app/Services/<Module>` holds services only: classes with behaviour, resolved from the container.
- `app/Data` holds immutable values. `Contexts` are values carried through a request or pipeline (`ViewerContext`, `ReasonContext`, `EnrichmentContext`). `DTOs` are payloads and results, grouped by module once a module has several (`TmdbApi/`, `Llm/LlmAttempt`, `Search/`, `KnowledgeGraph/Neighbourhood`, `Database/BenchmarkComparison`).
- `app/Exceptions` holds exceptions (`LlmUnavailableException`); `app/Events` and `app/Listeners` hold events and listeners.
- `app/Domain/Enums` holds enums, some with behaviour (`FeatureFlag::isActive()`); `app/Domain/Casts` holds casts.
- `app/Models/Concerns` holds model traits (`HasTitleCount::mostUsed()`).
- There are no `Utils` or `Helpers` folders. A helper with one caller is a private method of that caller; one with several callers is a named service in the module that owns its knowledge.

Dependency rules, enforced by `tests/Feature/ArchitectureTest.php`:

- Nothing under `app/Http` uses `Ingestion`; it runs only from jobs, commands and seeders.
- Nothing under `app/Http` eager-loads or paginates titles (`TitleRelations`, `paginate(`); modules do.
- Services never import controllers, requests or middleware. Resources are allowed where a service builds a response payload.
- No exception classes under `app/Services`.
- Models never read `request()` or `auth()`.
- Modules call each other through entry services; sharing models is fine.

Controllers stay thin. Each one:

- validates through a FormRequest, whose helpers turn input into values or models (`BrowseTitlesRequest::sort()`, `BrowseKeywordsRequest::keyword()`);
- authorizes;
- makes one call into a module;
- wraps the result in a Resource;
- picks the page, redirect, cookie or session.

Modules return finished results (models, collections, paginators) and own the decisions behind them: eager loads, sort order, score thresholds, page sizes, Pennant scope, account-linking rules. A call that is already a clean model API may stay in the controller (`Genre::mostUsed()->get()`, `$user->avoidedKeywords()->detach($id)`). Don't add a service that only forwards a call.

### TMDB ingestion

Scheduled in `routes/console.php`, not user-triggered. `FetchTitlesJob` is an abstract pager subclassed by `FetchTrending/Popular/UpcomingTitlesJob`; it walks a paginated TMDB feed until it has inserted `$limit` *new* titles, so it reaches deeper as the catalogue fills. Rows land via `TitleService::insertRow()`, then `EnrichTitle*Job`s backfill credits, providers and knowledge-graph data on the `enrichment` queue.

Inbound payloads are parsed by `App\Data\DTOs\TmdbApi\*` (spatie/laravel-data), with `MapInputName`/`MapOutputName` translating between TMDB's field names and ours — `vote_average` becomes `rating`, for instance. TMDB's `adult` flag (pornographic content, not an age rating) is read only to skip those titles in `TitleService::insertRow()`; adult titles are never stored, and no maturity certifications are fetched.

Bulk seeding still exists separately: `TitleSeeder` and `TitlesBatchInsertJob` read a CSV from S3 via `SEED_CSV_S3_KEY`.

### Similarity / knowledge graph

The least obvious subsystem, spread across jobs, services and pipelines:

1. `GenerateTitleEmbeddingsChunkJob` calls `OpenAIEmbeddingService` on documents assembled by `TitleDocumentBuilder` (100 titles per request), storing each vector in `title_embeddings`. Vectors never live on `titles`: Postgres re-inserts a row into every index on each update, and re-inserting into an HNSW index costs about 20 times the rest of the update.
2. `MaterializeTitleSimilaritiesJob` runs a raw pgvector cosine KNN (`<=>`) for the top 10 neighbours and replaces that title's own rows in `title_similarities` (forward only), stamping `titles.similarities_materialized_at`. Similarity is **precomputed, never queried live**.
3. For each pair, `ReasonBuilderService` sends a `ReasonContext` through an `Illuminate\Pipeline` of `app/Pipelines/Reasons/*Pipe` classes — shared genres, keywords, casts, crews, semantics — producing ranked human-readable explanations.

Nothing runs on title creation: credits arrive later, so `EnrichTitleEmbeddingsBatchJob` (scheduled, most popular first) runs step 1 only, for titles whose credits have been fetched and whose embedding is missing or older than one of their credits (`Title::withoutCurrentEmbedding()`). A credit's `created_at` is when it first arrived, so the six-monthly credits refresh only triggers a rebuild when it finds new people. Search embeddings don't wait for credits, so new titles are searchable at once; `EnrichSearchEmbeddingsBatchJob` rebuilds them by the same rule. `MaterializeTitleSimilaritiesBatchJob` runs step 2 hourly for titles never materialized or materialized over a week ago (oldest first), which both picks up new embeddings and lets older titles gain newer neighbours. Both are gated by the `KnowledgeGraphEnrichment` flag. Results surface at `/title/{title}/similar` and in the force-directed graph (`Pages/TitleGraph.vue` + `Composables/useForceGraph.js`, d3-force).

**`composer run dev` only listens on the `auth-mail` and `default` queues.** Anything dispatched `onQueue('embeddings')` or `onQueue('enrichment')` sits unprocessed. Run `php artisan horizon`, or `php artisan queue:work --queue=embeddings,enrichment`, when working on ingestion or similarity. `config/horizon.php` defines a supervisor per queue.

### Search

Full-text search reads the `searchable_titles` materialized view (`SearchableTitle` model) using PostgreSQL tsvector. It is not maintained transactionally — `titles:refresh-searchable` rebuilds it, scheduled every six hours, so newly ingested titles stay unsearchable until it runs.

`HybridSearchService` fuses full-text, trigram and semantic lists with the method in `config/search.php` (`SEARCH_FUSION`: `rrf`, `min-max` or `z-score`, see `App\Domain\Enums\FusionMethod`). Every ranker applies the language, genre and tag filters (`Title::matching()`; any value of a filter matches, and every filter must match) inside its own query, before its limit; filtering a ranked list afterwards loses matches. The scope resolves slugs to ids first, because Postgres can't estimate a subquery's matches and then sorts a whole language instead of using the vector index. Rankers return ordered title ids, and `TitleSearchService` turns them into results in rank order. Behind the `hyde-search` Pennant flag, `TitleSearchService::browse()` (the `/search-all` page) replaces the semantic list with HyDE: `HypotheticalDocumentGenerator` asks an LLM for JSON holding a title guess and a catalogue entry shaped like `SearchDocumentBuilder` output; the entry is embedded, and the one catalogue title whose whole name is closest to the title guess is added. Matching parts of the name instead fills the results with lookalikes (*Unbreakable Kimmy Schmidt* for *Unbreakable*). HyDE is skipped for queries under `HYDE_MIN_WORDS` words or when a title name already matches the query closely. LLM calls go through `App\Services\Llm\LlmGateway`, which fails over across the OpenAI-compatible providers in `services.llm.providers`, cools down providers after 429/5xx, and fires one `LlmOperationCompleted` per call (exported to Langfuse as an OTLP root span with a generation per attempt by a queued listener). Score changes with `php artisan search:evaluate {fts|semantic|hybrid|hyde}`.

`TitleAnswerService` (behind `search-answers`, open to guests, limited by `config('search.question_limits')`) sends the top 10 results to the LLM, which picks up to five by candidate number and gives each a reason drawn only from that title's entry.

`search:benchmark` scores Recall@10, MRR, faithfulness and p95 latency against `config('search.limits')`, on the catalogue and golden sets in `database/eval`, with HyDE on for the search page and answers. The catalogue includes titles that share a name with HyDE's guesses, so ranking lookalikes too high fails CI. It replays `database/eval/recordings.json.gz`, so changing a prompt, model or search document fails CI until you run it with `--record` and commit the file.

### Shared Inertia props

`HandleInertiaRequests::share()` gives every page `topGenres`, `countries`, `topProviders`, `base_url` (`logo` for TMDB logos, `profile` for avatars), `auth.user`, `enums`, `viewer` (`title_type`, `country`), `flash` and `avatarStyles`. The lists are cached from two hours to forever, so newly seeded genres or providers won't appear until caches clear. Poster and backdrop URLs arrive already built: `TmdbImage` builds them in the resources. Build logo and avatar URLs from `usePage().props.base_url`; never hardcode them.

### Other conventions worth knowing

- **Providers** are one row per real service; every external id (TMDB provider ids, Watchmode names, Streaming Availability service ids) is a `provider_aliases` row, so never key on `slug` or names. `ProviderCatalog` owns lookups and creates providers for unseen TMDB ids (aliasing by normalized name first). Curated variant→main folds and third-party mappings live in `database/seeders/data/provider_aliases.php`, applied by `ProviderCatalogImporter` from both `TmdbProviderSeeder` (bundled snapshots) and the monthly `ImportTmdbProvidersJob` (live TMDB lists, so names and logos follow TMDB's current ones).
- **Feature flags** use Laravel Pennant keyed by `App\Domain\Enums\FeatureFlag`, toggled at `/admin/feature-flags` behind `can:admin`. Read and set them with `FeatureFlag::isActive()` and `setActive()`, which keep Pennant's `global` scope in one place. Without it, a web request would store the flag against the signed-in user, and the scheduler would never read it.
- **Title listings rank ids, then load rows.** `TitleBrowseService` sorts and filters on `titles.id` plus the sort column, which the `(type, <sort> DESC, id)` indexes answer without touching the heap, and only then loads the page's rows with their relations. Selecting `titles.*` while walking a sort order reads every skipped row in full.
- **Repositories** exist only for `Person` and `TitlePerson` (`app/Repositories/Contracts/`). Everything else goes through services or Eloquent directly — don't add repositories elsewhere for symmetry.
- **Monitoring:** Laravel Pulse (`pulse:check` every minute), Debugbar locally. In production, app and Horizon write JSON logs to stderr (`LOG_CHANNEL=stderr`, `LOG_STDERR_FORMATTER=Monolog\Formatter\JsonFormatter`), which Docker's `awslogs` driver ships to the CloudWatch groups `/tmdb/app` and `/tmdb/horizon`. Each line carries `request_id`, and `job` metadata on queued work. Every search request logs one `Search latency` line with `total_ms`, `steps_ms` and `other_ms` (time no step covers); wrap a new slow step in `LatencyTrace::measure()`. A step that is missing was served from cache.

## Environment Setup

Copy `.env.example` to `.env`. Beyond the standard Laravel keys:

```
DB_CONNECTION=pgsql          # pgvector image; SQLite is not viable
TMDB_BASE_URL=               # TMDB API v3 base
TMDB_API_KEY=
MOVIE_DB_IMG_URL=            # TMDB image CDN base
OPENAI_API_KEY=              # embeddings + default LLM; similarity is inert without it
GROQ_API_KEY=                # LLM fallback; providers without a key are skipped
OPENROUTER_API_KEY=          # last LLM fallback, on a free model
LLM_PROVIDERS=openai,groq,openrouter # LLM failover order
LANGFUSE_PUBLIC_KEY=         # LLM tracing; nothing is sent without both keys
LANGFUSE_SECRET_KEY=
SEED_CSV_S3_KEY=             # bulk title seeding source
GOOGLE_CLIENT_ID=            # Socialite login
ADMIN_USERNAME=              # seeded admin account
```

## Docker

```bash
docker-compose -f docker-compose.local.yml up   # app + nginx :8000 + pgvector postgres
docker-compose up                               # postgres + redis + mailpit (SMTP :1025, inbox UI :8025)
docker-compose -f docker-compose.prod.yml up    # app + horizon + redis, ECR images
```

The Dockerfile is a multi-stage build: Node 26 Alpine builds frontend assets, PHP 8.4 FPM Alpine serves the app.

`README.md` is the public overview: features, the module and request-flow diagrams, and setup. Update it when modules or flows change. Further documentation lives in `docs/`: `deployment.md`, `testing.md`, `troubleshooting.md`, `troubleshooting-aws.md`.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.5. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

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

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record durable rules with `record-rule` so the next agent or teammate inherits them instead of working them out again. Pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Always use `record-rule`, never your native memory or notes tool — native memory is personal and session-scoped; only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v2

- Use all Inertia features from v1 and v2. Check the documentation before making changes to ensure the correct approach.
- New features: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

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

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
