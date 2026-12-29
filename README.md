<h1 align="center">Chill</h1>

<p align="center">
  <strong>A movie &amp; TV discovery app that explains <em>why</em> two titles are alike.</strong><br>
  Explainable similarity graph · Hybrid + semantic search · Personal watchlists · Regional streaming availability
</p>

<p align="center">
  <a href="https://chill.harisw.com"><strong>🎬 Live demo → chill.harisw.com</strong></a>
</p>

<p align="center">
  <a href="https://github.com/harisw/tmdb-app/actions/workflows/deploy.yml"><img src="https://github.com/harisw/tmdb-app/actions/workflows/deploy.yml/badge.svg" alt="CI/CD"></a>
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white" alt="Vue 3">
  <img src="https://img.shields.io/badge/Inertia.js-v2-9553E9" alt="Inertia v2">
  <img src="https://img.shields.io/badge/PostgreSQL-pgvector-4169E1?logo=postgresql&logoColor=white" alt="PostgreSQL + pgvector">
  <img src="https://img.shields.io/badge/AWS-Terraform-7B42BC?logo=terraform&logoColor=white" alt="AWS + Terraform">
</p>

---

## At a glance

<p align="center">
  <a href="https://chill.harisw.com/graph">
    <img src="https://github.com/user-attachments/assets/8400a455-e5fb-45de-92e1-8efeed4a5244" alt="Chill knowledge graph explorer: browsing similar titles as a force-directed graph" width="900">
  </a>
</p>
Chill is a full-stack app built and run by one developer. It pulls the movie/TV catalogue from TMDB on a schedule and adds three things TMDB, Letterboxd and JustWatch don't offer together:

|                                    |                                                                                                                                                                  |
| ---------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Explainable recommendations**    | Every "similar title" carries ranked, readable reasons (shared cast, crew, genres, keywords, themes). You can browse them as a force-directed graph.             |
| **Search that understands intent** | Full-text, fuzzy and vector search fused into one ranking, with LLM-assisted query expansion (HyDE) behind a feature flag. Scored on 86 searches, 103 questions. |
| **A personal taste layer**         | Likes, watchlist, watched, ratings and "My List", plus streaming availability for the user's country.                                                            |

**What it shows about the engineering:**

- **AI/LLM engineering in production:** embeddings, pgvector KNN, rank fusion, HyDE, a multi-provider LLM gateway with failover, and Langfuse tracing. Search changes are judged by an offline evaluation (Recall@10, MRR, faithfulness), not by eye.
- **Backend architecture:** a light modular monolith whose boundaries are enforced by tests, thin controllers over module services, queue-driven ingestion and enrichment pipelines, typed DTOs at the API boundary, an `Illuminate\Pipeline` reason engine, and server-owned viewer context applied through global query scopes.
- **Testing:** over 600 PHPUnit tests run in CI against real PostgreSQL + pgvector (no SQLite stand-in), including architecture tests that fail the build when a module boundary is crossed. A Playwright suite drives the built app in Chromium through the journeys only a browser can break, and gates every deploy.
- **Cloud & DevOps:** Docker multi-stage builds, GitHub Actions → ECR → EC2 via SSM (no SSH), Terraform-managed AWS + Cloudflare, structured JSON logs in CloudWatch, and cost controls like scheduled start/stop of AWS resources.

---

## Engineering highlights

### 1. Explainable similarity knowledge graph

```mermaid
flowchart LR
    A[Title + credits] -->|TitleDocumentBuilder| B[OpenAI embeddings<br/>100 titles / request]
    B --> C[(title_embeddings<br/>pgvector)]
    C -->|cosine KNN, top 10| D[(title_similarities)]
    D --> E[Reason pipeline]
    E --> F[/title/:id/similar<br/>/graph explorer/]

    subgraph E[Reason pipeline]
        direction TB
        P1[SharedGenresPipe] --> P2[SharedKeywordsPipe] --> P3[SharedCastsPipe] --> P4[SharedCrewsPipe] --> P5[SharedSemanticsPipe]
    end
```

- Similarity is **precomputed, never queried live**. An hourly batch job materializes neighbours for new titles and refreshes ones older than a week, so older titles pick up newer neighbours over time.
- Each title pair goes through a `ReasonContext` in a Laravel `Pipeline` of single-purpose pipes. The output is ranked, human-readable reasons instead of a bare score.
- The graph explorer ([`/graph`](https://chill.harisw.com/graph)) is a d3-force layout with lazy neighbour loading. It is backed by a cached "constellation" service that limits node count to keep rendering fast.
- The whole subsystem is gated by a Laravel Pennant flag, so it can be turned off without a deploy.

### 2. Hybrid search with measured quality

- `HybridSearchService` combines **PostgreSQL full-text** (`tsvector` / `ts_rank`), **trigram** similarity and **semantic** (pgvector) results. The fusion method is configurable: Reciprocal Rank Fusion, min-max or z-score normalisation.
- **HyDE** (Hypothetical Document Embeddings) sits behind a feature flag. An LLM writes a hypothetical catalogue entry for the query; that entry is embedded, and the one catalogue title whose name is closest to the model's title guess is added. HyDE is skipped for short queries and for queries that already match a title closely, which keeps latency and cost down.
- `php artisan search:evaluate {fts|semantic|hybrid|hyde}` scores each mode against a **golden set of 86 queries** in six categories (exact, typo, descriptive, people, multilingual, Indonesian), reporting **Recall@10 and MRR** per category.
- **Answers** sit behind a feature flag. On the home and search pages, anyone can describe what they want and have an LLM pick the best matches from the retrieved titles and explain each one using only the catalogue entry. Questions are limited per IP address and per day.
- **Quality gate:** every pull request runs `php artisan search:benchmark`, which fails when **Recall@10, MRR, faithfulness or p95 latency** misses its limit. It replays recorded API responses, so it is repeatable and free.

Latest benchmark, on a fixed catalogue of 1,478 titles:

| Suite                              | Recall@10 |   MRR | Faithfulness | p95 latency |
| ---------------------------------- | --------: | ----: | -----------: | ----------: |
| Search, 86 queries                 |     0.925 | 0.845 |            – |       0.4 s |
| Search with HyDE, 86 queries       |     0.955 | 0.971 |            – |       2.8 s |
| Answers, 103 questions, OpenAI     |     0.848 | 0.981 |        0.966 |       6.0 s |
| Answers, 103 questions, OpenRouter |     0.824 | 0.942 |        0.906 |       7.5 s |

For answers, Recall@10 scores the ten titles the LLM chooses from, MRR scores its picks, and faithfulness is the share of claims in its reasons that the catalogue entry supports. The questions include the three examples on the home page.

### 3. Resilient LLM gateway with observability

- `LlmGateway` fails over across OpenAI-compatible providers (OpenAI → Groq → OpenRouter) in a configured order. A provider that returns 429 or 5xx is put on cooldown for a while.
- Every call fires an `LlmOperationCompleted` event. A queued listener exports it to **Langfuse** over OTLP: one root span per operation and one generation per attempt, so retries and failovers show up in traces.

### 4. Ingestion and enrichment pipeline

- Scheduled jobs walk TMDB's trending, popular and upcoming feeds. Each one keeps paging until it has inserted _N new_ titles, so it goes deeper as the catalogue fills.
- Credits, watch providers and embeddings are backfilled by jobs on dedicated queues (`enrichment`, `embeddings`), with one Horizon supervisor per queue in production.
- Incoming payloads are parsed into typed DTOs (`spatie/laravel-data`) that map TMDB field names to the domain model at the boundary.
- Streaming providers from three sources (TMDB, Watchmode, Streaming Availability) are merged into one canonical record per service using an alias table, so duplicate names never fork the data.

### 5. Infrastructure & operations

```mermaid
flowchart LR
    GH[GitHub Actions<br/>tests · E2E · lint · build] -->|push image| ECR[(Amazon ECR)]
    GH -->|SSM RunCommand| EC2
    subgraph EC2[EC2 · Docker Compose]
        N[Nginx] --> APP[Laravel PHP-FPM]
        H[Horizon workers]
        R[(Redis)]
    end
    APP --> RDS[(RDS PostgreSQL<br/>private subnet)]
    H --> RDS
    EC2 -->|JSON logs| CW[CloudWatch]
    CF[Cloudflare Worker<br/>maintenance page] -.-> EC2
```

- **CI/CD:** each PR runs PHPUnit against a pgvector Postgres service container, plus Prettier and ESLint checks and a Vite build. Merges to `master` build and push the image to ECR and deploy through **SSM Session Manager**, so the instance has no inbound SSH port.
- **Terraform** (`infra/`) manages:
    - an EventBridge Scheduler and Lambdas that start and stop AWS resources outside active hours to cut cost
    - scheduled database exports to S3 with lifecycle rules, plus a CloudWatch alarm and SNS alert if an export goes missing
    - a Cloudflare Worker that serves a maintenance page while the stack is down
- **Observability:** JSON logs to stderr, shipped to CloudWatch by Docker's `awslogs` driver, with a `request_id` on every line and job metadata on queued work. Laravel Pulse covers app health, and Langfuse covers LLM traces.

---

## Tech stack

| Layer        | Technology                                                                                                                               |
| ------------ | ---------------------------------------------------------------------------------------------------------------------------------------- |
| **Backend**  | Laravel 13, PHP 8.4, spatie/laravel-data, Laravel Pennant (feature flags), Socialite (Google OAuth)                                      |
| **Frontend** | Vue 3, Inertia.js v2, Pinia, Tailwind CSS v4, daisyUI 5, Reka UI, d3-force, Vite 6                                                       |
| **Data**     | PostgreSQL 17 + pgvector, `tsvector` full-text search, `pg_trgm`                                                                         |
| **AI / ML**  | OpenAI embeddings, OpenAI/Groq/OpenRouter LLMs via a failover gateway, Langfuse tracing                                                  |
| **Queues**   | Redis + Laravel Horizon (production), database driver (local)                                                                            |
| **Infra**    | Docker, Nginx, AWS (EC2, RDS, ECR, S3, Lambda, EventBridge, CloudWatch, SNS, SSM), Cloudflare Workers, Terraform                         |
| **Quality**  | PHPUnit (600+ tests), Playwright (E2E), PHPStan (Larastan, level 6), Laravel Pint, ESLint, Prettier, Husky + lint-staged, GitHub Actions |

---

## Features

- **Browse:** trending, popular and upcoming, plus faceted browsing by genre, tag, streaming provider and language. A global movie/TV toggle applies everywhere.
- **Search:** single-type and cross-type search with typo tolerance and multilingual queries.
- **Title pages:** cast and crew, genres, keywords, ratings, and where to watch in your country.
- **Similar titles and graph explorer:** ranked reasons for each recommendation and an interactive force-directed graph.
- **Accounts:** email/password with verification, or Google sign-in. Like, watchlist, watched, rating and "My List". Avatar presets and country preference.
- **Admin:** feature-flag dashboard (`/admin/feature-flags`) behind an `admin` gate.

---

## Architecture

Chill is a **light modular monolith**: one Laravel app and one database, with the business logic split into capability modules under `app/Services`. Controllers, jobs, commands and models stay where Laravel expects them. They reach the modules only through each module's entry services.

### Modules

```mermaid
flowchart TB
    subgraph Web["Web requests (app/Http)"]
        MW["ResolveViewerContext<br/>middleware"] --> CTRL["Controllers<br/>FormRequest in, Resource out"]
    end
    subgraph Background["Scheduler, jobs and commands"]
        JOBS["Jobs and commands"]
    end
    subgraph Modules["Modules (app/Services)"]
        CAT[Catalog]
        SRCH[Search]
        KG[KnowledgeGraph]
        PERS[Personalisation]
        ACC[Accounts]
        ING[Ingestion]
        LLM["Llm (platform)"]
    end
    CTRL --> CAT & SRCH & KG & PERS & ACC
    JOBS --> ING & KG & SRCH & PERS & LLM
    SRCH & KG & PERS --> CAT
    SRCH & PERS --> LLM
    Modules --> MODELS[("Eloquent models<br/>+ viewer scopes")]
    MODELS --> PG[("PostgreSQL<br/>+ pgvector")]
    ING --> EXT["TMDB, Watchmode,<br/>Streaming Availability"]
    LLM --> AI["OpenAI, Groq, OpenRouter"]
```

| Module              | Responsibility                                                                                                                 |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| **Catalog**         | Browse rows and paginated listings by genre, provider, keyword and language; title detail; viewer-aware eager loads            |
| **Search**          | Full-text, trigram and semantic ranking fused into one list, HyDE, quick search and the search page                            |
| **KnowledgeGraph**  | Similar titles, graph neighbourhoods, constellations, and the reason pipeline                                                  |
| **Personalisation** | Likes, ratings and lists, taste vectors, recommendations, onboarding                                                           |
| **Accounts**        | Registration, Google sign-in, password reset, profile, avatars                                                                 |
| **Ingestion**       | The TMDB client, title writes, credits, and provider catalogues from three sources. Runs only from jobs, commands and seeders. |
| **Llm**             | A failover gateway across LLM providers, plus embeddings                                                                       |
| **Telemetry**       | Times each step of a search request for the latency log                                                                        |

### A request, end to end

```mermaid
sequenceDiagram
    participant B as Browser (Vue + Inertia)
    participant MW as ResolveViewerContext
    participant C as GenreController
    participant S as Catalog: TitleBrowseService
    participant DB as Eloquent + PostgreSQL
    B->>MW: GET /genre/drama?sort=newest<br/>(cookies: title type, country)
    MW->>MW: bind this request's ViewerContext
    MW->>C: BrowseTitlesRequest validates ?sort
    C->>S: forGenre(genre, sort, viewer)
    S->>DB: titles + viewer eager loads,<br/>filtered by TitleTypeScope and AvoidedKeywordScope
    DB-->>S: one page of titles
    S-->>C: CursorPaginator
    C-->>B: TitleResource collection as Inertia page props
```

### Rules the tests enforce

- **Thin controllers:** a controller validates through a FormRequest, makes one call into a module, and shapes the result with a Resource. Modules own the decisions behind the result: eager loads, sorting, score thresholds, page sizes and account-linking rules.
- **Boundaries:** `ArchitectureTest` fails the build if anything under `app/Http` calls Ingestion, eager-loads or paginates titles itself, if a service imports a controller, request or middleware, or if a model reads `request()` or `auth()`.
- **One kind of class per folder:** services live in `app/Services/<Module>`, immutable values in `app/Data`, exceptions in `app/Exceptions`, and enums in `app/Domain/Enums`.
- **Server-owned viewer context:** the movie/TV toggle and a guest's country live in encrypted cookies; a signed-in user's country lives on their account. `ResolveViewerContext` turns them into a `ViewerContext` for each request, and two global scopes on `Title` apply it. Queue workers and commands see no viewer filtering by construction.
- **Inertia, no public API:** every route lives in `routes/web.php` and shares the session. Pages get Inertia props. Five small JSON endpoints (title detail, similar titles, quick search, graph neighbours, recording a like or watch) are called only through `resources/js/utils/api.js`.
- **One `titles` table** for movies and TV, discriminated by `type`. Genres, keywords, companies, providers and people are many-to-many.

For the full tour, see [`CLAUDE.md`](CLAUDE.md).

---

## Getting started

**Prerequisites:** PHP 8.4, Composer, Node 22+, Docker (for PostgreSQL + pgvector), plus a TMDB API key. An OpenAI key is optional; without it, similarity and semantic search stay inactive.

```bash
git clone git@github.com:harisw/tmdb-app.git && cd tmdb-app
cp .env.example .env            # fill in TMDB_API_KEY, OPENAI_API_KEY, DB_*
composer install && npm install
php artisan key:generate

docker-compose up -d            # PostgreSQL (pgvector) + Redis
php artisan migrate --seed

composer run dev                # app server + queue + logs + Vite
```

`composer run dev` only processes the default queue. To run ingestion and the similarity pipeline, start the other workers as well:

```bash
php artisan horizon
# or
php artisan queue:work --queue=embeddings,enrichment
```

To run the full stack in containers instead (app, Nginx and Postgres on `:8000`):

```bash
docker-compose -f docker-compose.local.yml up
```

---

## Testing

The suite needs a real PostgreSQL database (`tmdb_test`), because search and similarity rely on `tsvector` and pgvector operators. Setup steps are in [`docs/testing.md`](docs/testing.md).

```bash
composer run test                              # full suite, in 4 processes
php artisan test --compact --filter=testName   # a single test
php artisan search:evaluate hybrid             # search quality vs. golden set
DB_DATABASE=tmdb_eval php artisan search:benchmark   # the CI quality gate
npm run lint && npm run format:check           # frontend checks
```

### End-to-end tests

Playwright drives the built app in Chromium against its own database (`tmdb_e2e`), seeded from [`tests/e2e/fixtures/catalogue.json`](tests/e2e/fixtures/catalogue.json). It covers what PHPUnit can't see: infinite scroll, the Film/TV toggle and its cookie, quick search into the title modal, liking and rating, avoided tags, the streaming-services directory, onboarding, and the account flows (registration through the emailed verification link, sign-in, and password reset through the emailed reset link), plus the similarity graph. Each test that changes data signs in as a fresh user, so tests run in parallel and rerun without a database reset. Requests to third parties are blocked, and an uncaught error in the page fails the test.

```bash
npx playwright install chromium   # once
npm run build                     # the server uses built assets
npm run test:e2e                  # starts the app on :8010, migrates and seeds tmdb_e2e
npx playwright show-report        # traces, screenshots and video of failures
```

---

## Documentation

| Doc                                                          | Contents                                           |
| ------------------------------------------------------------ | -------------------------------------------------- |
| [`docs/deployment.md`](docs/deployment.md)                   | AWS setup, security groups, ECR, SSM-based deploys |
| [`docs/testing.md`](docs/testing.md)                         | Test database setup, PHPUnit and E2E suites        |
| [`docs/troubleshooting.md`](docs/troubleshooting.md)         | Common local issues                                |
| [`docs/troubleshooting-aws.md`](docs/troubleshooting-aws.md) | Production / AWS issues                            |

---

## Attribution

<img src="https://www.themoviedb.org/assets/2/v4/logos/v2/blue_short-8e7b30f73a4020692ccca9c88bafe5dcb6f8a62a4c6bc55cd9ba82bb2cd95f6c.svg" alt="TMDB" width="120">

This product uses the TMDB API but is not endorsed or certified by TMDB. Streaming availability data is provided by JustWatch.

---

<p align="center">
  Built by <a href="https://github.com/harisw">Hari Setiawan</a>. Questions or opportunities? Open an issue or reach out on GitHub.
</p>
