# AI Handoff — Repository Engineering Work

This file is intended to let a new AI assistant or developer continue work without relying on old chat history.

## Read first

1. `docs/audit/AUDIT_REPORT.md`
2. `docs/audit/FINDINGS_REGISTER.md`
3. `docs/audit/AUDIT_CHECKLIST.md`
4. `PROJECT_CONTEXT.md`
5. `ADMIN_GUIDE.md`
6. `docs/ROADMAP.md`
7. `README.md`

The audit report and findings register describe the inspected snapshot, not necessarily the latest working tree. Always compare with current Git status before acting.

## Non-negotiable working rules

- Do not assume that a previous audit finding is still open or already fixed. Verify the current file and test evidence.
- Do not repeat a completed audit unless relevant files, dependencies, schema, requirements, or environment changed.
- Before editing, inspect `git status --short --branch` and preserve all existing user changes.
- Never run destructive commands (`git reset --hard`, `git clean -fd`, `migrate:fresh`, database truncation, force push) without explicit approval and a verified backup.
- Never print or commit `.env`, credentials, API keys, tokens, real personal data, or private PDF contents.
- Do not run seeders against production. `DatabaseSeeder` no longer creates an administrator, but `TopicSeeder` may create development taxonomy/sample data when the database is empty.
- Do not claim tests/builds passed unless they were actually run successfully in the current environment.
- Make small, reviewable changes. Explain the issue, evidence, proposed change, risks, and verification plan before broad refactoring.
- Update the relevant finding ID after each change. Use `Fixed` only after code change; use `Verified` only after a successful test or equivalent evidence.
- Update project documentation when implementation, architecture, configuration, or workflow changes.
- Prefer additive migrations for an already-used database. Do not rewrite applied migration history without a migration/backup plan.

## Finding lifecycle

`Open` → `In Progress` → `Fixed` → `Verified`

Use `Needs verification`, `Blocked`, or `Pending decision` when evidence or owner input is missing. Use `Accepted risk` only when the project owner explicitly accepts the documented risk.

## Historical snapshot context

- Uploaded snapshot date: 2026-11-30.
- Git branch: `main`, tracking `origin/main`.
- Counts below describe the uploaded snapshot only; they are not the current worktree inventory.
- Current working-tree recommendation code differs from `HEAD`: working tree uses TF-IDF/Cosine-only ranking; `HEAD` contains hybrid bonuses. Do not choose one without the project owner's decision.
- PHP syntax lint passed for 153 files, but PHPUnit was blocked by missing PHP extensions in the audit runtime.
- Vite build was blocked by a missing Linux Rolldown native binding in the bundled `node_modules`.
- The ZIP included `.env`, logs, and PDFs. Do not add those files to Git or include them in future audit bundles.

## Required completion note for every task

Record:

- Finding IDs addressed
- Files changed
- Why the change was necessary
- Commands/tests actually run and their result
- Remaining risks or blocked checks
- Documentation files updated
- Any pending owner decision

## Earlier static checkpoint — 2026-12-01

### Implemented statically

- Removed the fixed administrator account from `DatabaseSeeder`; added interactive `app:provision-admin` and enabled command discovery in `bootstrap/app.php`.
- Consolidated student authentication routes, added throttling, and removed the obsolete CSRF exclusion. Filament owns admin login at `/admin/login`.
- Updated recommendation refresh after publication edits, result replacement transactionality, method filtering, topic dictionary cache invalidation, topic merge/undo transactions, and legacy recommendation sections.
- Replaced Tailwind CDN styling with the Vite/Tailwind build on the main layout and PDF viewer.
- Corrected file view/download permission handling on the legacy route. Private paths are constrained to the private storage root; legacy public file delivery remains until data is mapped.
- Updated README, project context, standards, ADR, thesis traceability, roadmap, audit report/checklist/register/log.

### Validation status at that checkpoint

- This section predates the later verification checkpoints below; do not treat it as current test or Git status.
- Browser/session, production configuration, historical storage, and recommendation quality still require dedicated evidence.
- Existing database rows may still contain the previously seeded administrator. Review/rotate that account through a controlled process.

### Owner-confirmed file policy

Admins choose file visibility per file: public, authenticated student, or admin-only. Old files under `storage/app/public` have not been mapped or migrated. A direct public storage URL can bypass controller checks, so do not mark file access fully verified until each file is matched to its record and visibility.

### Legacy and duplicate-looking files

- The unused `app/Http/Controllers/AuthController.php` was removed after confirming there were no active route or code references. Student auth is handled by `Auth\StudentAuthController`, and admin auth belongs to Filament.
- `/login`, `/register`, `/mahasiswa/*`, and `/student/*` are compatibility URL aliases that converge on the same student controller. They are repeated route declarations for backwards compatibility, not copies of the business logic.
- `.bak` and `.before-*` files are snapshots from previous scoring/test edits. They are not loaded as PHP application classes because their suffixes differ; preserve until their Git status and archival intent are known.
- `resources/views/old index.blade.php files/*.txt` and `PublicationController.php.txt` are textual historical snapshots, not active Blade/PHP entry points.
- `repo-context.xml`, `repomix-output.xml`, `repository-repomix.xml`, and `route-list.json` are retained under `docs/archive/generated/`. They can contain stale code/routes and are not sources of truth; do not use them instead of live source. Historical PHPUnit XML reports are archived there as well.
- `scripts/debug_post_register.php` writes temporary request output under storage and should remain a debug-only script; do not run it against a live environment.

### Next work

1. Continue a read-only inventory of remaining old controllers, backup files, generated bundles, scripts, and documentation; determine their purpose and references before any further cleanup.
2. Verify existing behavior in the intended local environment before broad refactoring.
3. Only after mapping file records and paths, prepare a reviewed, reversible migration plan for restricted files in the public root.
4. Confirm the recommendation baseline against the approved thesis and supervisor guidance; collect relevance judgments before reporting metrics.

### Verification checkpoint — 2026-12-01

The repository is on `main` tracking `origin/main`. At checkpoint start, Git showed 24 modified tracked files plus existing untracked work; those changes were preserved. Git access required adding this repository path to local global `safe.directory` because its filesystem owner differs from the current process user.

`php artisan test` now passes 42 tests / 126 assertions. A failing document-access test exposed an ambiguity in the legacy `/dokumen/{file}` endpoint. That endpoint now consistently requires download permission and serves a download; inline viewing remains on `/document/{file}/stream` and uses view permission. The feature test covers guest, student, and admin visibility with a fake local disk. Pint passes for the changed PHP files, and `npm run build` succeeds. These checks do not validate old public-storage files, production configuration, browser accessibility, or recommendation quality.

`RecommendationScorer` now batches publication-topic pivot rows and topic-child loading when calculating taxonomy overlap, eliminating the per-candidate topic queries while keeping the cosine formula and current overlap context unchanged. A unit test verifies topic-context query count stays constant as candidate count grows. Auto-tagging now skips inactive/merged topics and ancestors while preserving manual topic assignments. The full test suite passes. `php artisan route:list --except-vendor` resolves 46 routes. A repository-wide `vendor/bin/pint --test` reports formatting/import issues across existing files; no mass formatting was applied because that would create a broad diff over existing local work.

Dependency checks on 2026-12-01 found 83 Composer advisories across 21 locked packages (including a critical Laravel TokenGuard advisory) and 6 npm advisories (including critical/high entries). `npm audit fix` updated only within declared major ranges; follow-up `npm audit` reports zero vulnerabilities. A broad Composer dry-run proposed 83 updates/removals including Guzzle 7→8 and Symfony 7→8, so that broad plan was not applied.

The Laravel critical advisory was then remediated with a scoped Composer update: `laravel/framework` 13.11.2→13.44.1 and `laravel/prompts` 0.3.18→0.3.28; no packages were installed or removed. The Composer post-update `filament:upgrade` hook ran for a long time without output and was interrupted; `php artisan filament:upgrade` then completed separately and published Filament assets/cleared caches. Post-update tests pass (42/42, 126 assertions), route listing works, npm audit reports zero, and Vite build passes. Composer audit still reports 78 advisories: 13 high, 24 medium, 3 low, and 38 with no severity supplied in the feed. High findings remain in Filament, Guzzle, CommonMark, Symfony HttpFoundation, and Tiptap. Broad remediation remains pending because the resolver proposes cross-major transitive updates, and Composer's security blocker would not resolve the Guzzle 7 or Symfony 7 patch lines under the tested constraints.

No BAB I–III thesis files were found in the repository. The active recommendation job passes every publication except the target to the scorer, so its IDF is corpus-wide per job; direct scorer calls use whichever candidate subset they receive. Corpus statistics are recalculated from scratch for every job and are not cached. **This paragraph records the state at that historical checkpoint and is superseded by the latest continuation checkpoint below.** Do not alter the population or mathematical formula before thesis alignment and relevance evaluation. No migration or user data was changed at that checkpoint.

### Latest continuation checkpoint — 2026-12-01

- Git was checked before editing: branch `main`, with pre-existing local changes. Those changes were preserved; no stash, reset, or cleanup was performed.
- Removed the unused legacy `AuthController` after route and reference checks. Renamed `tests/Feature/ExampleTest.php` to `tests/Feature/RepositoryWorkflowTest.php` and added a login rate-limit test.
- Added `.github/workflows/ci.yml` for PHP syntax checks, PHPUnit, and the frontend build.
- Updated README, project context, roadmap, audit report, checklist, findings register, and this handoff to reflect current implementation/evidence.
- `php artisan test`: 43 tests / 132 assertions passed. `php artisan route:list --except-vendor`: 46 routes. `npm run build`: succeeded with Vite 8.4.0. Pint passed for the renamed feature test.
- `php -l` passed for 119 files under `app`, `database`, `routes`, and `tests`; `composer validate --strict` and `git diff --check` passed.
- Repository-wide `vendor/bin/pint --test` still fails on many pre-existing files; no mass formatting was applied. A GitHub-hosted CI run has not yet been observed.
- Backup files, generated snapshots, historical reports, one-off scripts, database files, and publication files were retained. No `.env` was read or changed; no migration or seeder was run.

### Latest continuation checkpoint — 2026-12-01

- Worktree changes were preserved. No migration/seeder ran against the configured application database; tests ran on SQLite in-memory and include one focused dictionary-seeder test. The `.env` file was not opened or edited. No production DB or publication file was changed.
- Implemented cached Global IDF across all `publications` rows and corpus cache version invalidation on publication create/text update/delete and topic-dictionary save/delete.
- Publication text changes schedule recommendation jobs for affected targets. Research-method-only edits do not trigger corpus-wide fan-out. Admin edit and rescan flows still refresh a target after auto-tagging.
- The default development seeder now initializes a small idempotent topic dictionary when legacy config mappings are empty.
- The legacy download action no longer searches the public storage root. Existing direct `public/storage` URLs still require an inventory and policy decision.
- Added tests for global corpus IDF, dictionary fallback/cache invalidation, and recomputation dispatch.
- Corpus cache construction now scans selected publication columns in two passes of 200-row chunks, avoiding simultaneous raw-TF and TF-IDF matrices. Job candidate queries select only ID/title/keywords/abstract and no longer eager-load topics.
- Current verification: 47 tests / 140 assertions passed; 119 PHP files linted; targeted Pint passed; frontend build passed; Composer validation passed; `npm audit` reports zero vulnerabilities.
- Updated `league/commonmark` from 2.8.2 to 2.10.11 and `ueberdosis/tiptap-php` from 2.1.0 to 2.2.1; both remain within their existing major versions. Composer audit fell from 78 advisories across 20 packages to 65 across 18; npm audit remains clean. Tests, build, route listing, Composer validation, and targeted Pint all passed after the update.
- A Filament-only update without dependency widening does not resolve; the minimal `-W` plan proposes 24 updates, 5 installs, and 2 removals including Guzzle 7→8 and Symfony 7→8. It was not applied because of compatibility risk.
- A dry-run constraining Guzzle to 7.x and HttpFoundation to 7.4.x also could not resolve: Composer's security blocker excluded available Symfony 7.4 candidates because of associated advisories. No changes were made from either dry-run.
- The GitHub workflow remains local and is not yet visible on the remote, so there is no hosted CI evidence.

### UX and discovery checkpoint — 2026-12-01

- Search now exposes research-method filters on desktop and mobile, preserves the selected method with other filters, and has labeled mobile controls that close on Escape.
- The home page now lists only publications with nonzero view counts in its popular section, makes the supported search fields clearer, and accurately describes topic-preference recommendations.
- Search results now highlight query terms (up to nine) in a bounded abstract preview. The controller escapes both the source text and each highlighted segment before the Blade partial renders the generated markup.
- The `repo:scan-ulang` command now scans a fixed initial ID range using 200-row `chunkById` batches instead of loading the full publication collection. A feature test crosses the batch boundary and verifies multiple bounded reads and all 201 queued jobs; recomputation fan-out is unchanged.
- Shared layout titles are contextual on the main pages. Authenticated mobile navigation includes profile and CSRF-protected logout actions.
- Recommendation cards display only concrete metadata matches or the actual preferred-topic match. Generic fallback explanations were removed.
- Added/updated focused feature coverage for method filtering, safe multi-term highlighting, homepage popularity, page titles, mobile navigation, and recommendation metadata labels.
- At this checkpoint, `php artisan test` passed 51 tests / 173 assertions; `npm run build`, Pint for `ScanPublications`, PHP syntax check, and `git diff --check` passed. Pint on `ScanPublicationsCommandTest` reports a line-ending fixer; no mass line-ending normalization was applied. Mobile interactions have not been browser-tested; filter keyboard/focus behavior still needs browser verification.
- No migration, seeder, production database, `.env`, or publication file was touched.

### Recommendation score provenance — 2026-12-01

- Added nullable `recommendations.scorer_version`; new jobs record the active scorer version. Legacy rows remain null and are not rewritten.
- The publication detail UI does not expose numeric recommendation scores or scorer terminology to students. The stored scorer version remains internal provenance for future diagnostics and algorithm changes.
- Focused feature tests verify version persistence and that detail pages hide scores for both legacy and current rows. After this UI adjustment, `php artisan test` passes 52 tests / 180 assertions; targeted Pint and `git diff --check` pass.
- Migration was exercised through the test suite only. No application database migration, seeder, `.env`, or publication file was touched. Existing stored recommendation rankings are not refreshed or certified by this metadata change.

### Legacy public file cleanup — 2026-12-02

- Initial read-only inventory found 13 PDFs (about 44 MB) in `storage/app/public`; `public/storage` is a junction to that directory. None had an exact path match to a current database record. The owner confirmed they were development leftovers and authorized deletion.
- Deleted only those 13 explicit PDF paths. Verification found 0 PDFs remaining under the public disk; the 8 JSON files there were left untouched. The private root still contains 87 PDFs.
- A SELECT-only query of `publication_files` found 27 rows: 14 public, 12 authenticated, and 1 admin. Every row's path resolves under private storage.
- No PDF contents or `.env` values were read, and no database write or migration was run. The remaining JSON files' contents and intended visibility have not been reviewed.

### Recommendation scoring optimization — 2026-12-01

- The cosine loop now calculates the target-vector norm once per scoring call and avoids allocating/uniquing a merged term list for every candidate. It preserves the same sparse-vector cosine calculation and accumulation order.
- Focused scorer tests pass (4 tests / 7 assertions); the full suite passes (52 tests / 180 assertions), targeted Pint passes, and `git diff --check` passes.
- This reduces per-candidate temporary work but does not solve per-target queue fan-out or the overall corpus-scale cost. No performance benchmark has been run; PERF-001 remains open.

### Indonesian interface language pass — 2026-12-02

- Reviewed and refined Indonesian copy across the public pages, student account pages, PDF viewer, Filament forms/tables/widgets, publication type labels, and user-facing access and validation messages. Standardized common terms such as “bacaan tersimpan”, “berkas”, “kata sandi”, and “masuk”.
- Set the application locale default and `.env.example` to `id`, added Indonesian Laravel validation messages, and confirmed Filament's installed Indonesian translations are available. An existing `.env` was not read or changed; an explicit `APP_LOCALE` value there still takes precedence.
- Verification with `APP_LOCALE=id`: `php artisan test` passed 52 tests / 181 assertions; targeted Pint and `git diff --check` passed. No frontend build was run because this pass changed no assets.
- This was a copy and language-consistency pass, not a full browser accessibility review. Identity-verification policy, the 8 unreviewed public JSON files, recommendation-scale performance, remaining Composer advisories, and hosted CI evidence are still open.

### Dependency status refresh — 2026-12-02

- `composer audit --locked` still reports 65 advisories across 18 packages: 3 high, 21 medium, 3 low, and 38 without a severity value.
- `npm audit --omit=dev` reports 0 production dependency vulnerabilities.
- No dependencies or lockfiles were changed. Previously tested Composer remediation plans required cross-major Guzzle/Symfony updates; compatibility review is still needed before attempting them.

### Livewire temporary upload storage — 2026-12-02

- Runtime configuration showed the default filesystem disk was `public` while Livewire's temporary upload disk was unset. Livewire therefore staged uploads on the directly served public disk.
- `AppServiceProvider` now defaults an unset Livewire temporary-upload disk to `local`, which resolves under `storage/app/private`; `.env.example` explicitly documents the same setting. An explicitly configured `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK` remains respected.
- Eight `*.pdf.json` files were inventoried under `storage/app/public/livewire-tmp`; their structure contains only `name`, `type`, `size`, and `hash`, and no matching temporary PDFs existed. Field values were not displayed. The owner approved deletion, and only those eight exact paths were removed; post-delete verification found no matching metadata files remaining.
- Focused storage test passes (1 test / 2 assertions). Full suite passes 53 tests / 183 assertions; targeted Pint and `git diff --check` pass. A browser-based temporary upload test has not been run.

### Student registration policy — 2026-12-02

- The owner chose to defer email verification to avoid expanding the current thesis scope. No registration code or mail configuration was changed.
- Existing self-registration still checks NPM format/uniqueness and email uniqueness, then creates the account. This does not verify email ownership or that the NPM belongs to the registrant; revisit before using real student data.

### CLI wording — 2026-12-02

- Replaced mixed Indonesian/English progress messages in `repo:scan-ulang` with clear Indonesian wording. The scan behavior, chunking, and queue dispatch are unchanged.
- `php artisan test --filter=ScanPublicationsCommandTest` passed (4 tests / 11 assertions); targeted Pint and `git diff --check` passed.

### Recommendation discovery and explanations — 2026-12-02

- Publication-detail recommendations now use the scorer's stored or freshly computed hierarchical topic overlap consistently for complementary grouping and explanation. Parent/child matches are identified as “Rumpun topik terkait”; cosine scores and ranking are unchanged.
- The homepage now explains when a student with saved topic preferences has no new unbookmarked recommendations and links to publication search and topic-preference management.
- Feature coverage includes saved and fallback hierarchical recommendations plus the empty state. Full suite passes 55 tests / 191 assertions with `APP_LOCALE=id`; targeted Pint and `git diff --check` pass.

### Bounded recommendation scoring — 2026-12-02

- The scorer now consumes candidate iterables in 200-record chunks, batch-loads topic contexts per chunk, and optionally retains only an exact top-N ranking. The recommendation job and synchronous detail fallback request the top 12; the fallback hydrates relations only for positive top results.
- Tests verify that limited top-12 results match the full ranking across a chunk boundary and that jobs persist exactly 12 candidates when enough positive candidates exist.
- Full suite passes 57 tests / 195 assertions; targeted Pint and `git diff --check` pass. This bounds intermediate candidate/result memory, but the cached global TF-IDF vectors still span the corpus, every target is still compared with all candidates, detail fallback remains synchronous, and text edits still fan out one job per target. PERF-001 and PERF-003 remain open; no load benchmark has been run.

### Recommendation benchmark and preprocessing cache — 2026-12-02

- Added `repo:benchmark-rekomendasi` with `--candidates` and `--iterations`. It uses synthetic publication objects, writes no database records, and reports median time, candidate throughput, and peak added memory.
- `TextPreprocessor` now caches normalized text and stems within the service instance. This is safe for repeated identical text and does not change the TF-IDF formula or persistent corpus statistics.
- Benchmark evidence: 100 candidates improved from 111.784 seconds before the cache to 0.155 seconds after it; 1,000 candidates over three iterations had a median 0.108 seconds, throughput 9,219 candidates/second, and 2.0 MiB peak added memory.
- Full suite passes 58 tests / 198 assertions. Synthetic benchmark is not a real-corpus or queue-worker benchmark; PERF-001 and PERF-003 remain open.

### Search result ordering — 2026-12-02

- Added user-selectable “Terbaru ditambahkan” (existing default ordering) and “Paling banyak dilihat” sorting on the search results page. Search terms and active topic/type/method/year filters are preserved when changing sort; pagination retains the query string.
- Popular ordering sorts by `views_count` descending and then newest record. Invalid sort input safely falls back to the existing recent order.
- Full suite passes 59 tests / 201 assertions; targeted Pint and `git diff --check` pass.

### Publication detail recommendations UX — 2026-12-02

- The publication-detail page now briefly explains that similar publications are ordered using title, keyword, and abstract similarity, while topic/method details are contextual information. Compact recommendation cards label these as “Info terkait”, not as the scoring rationale.
- When no related recommendations, topic readings, books, or method matches are available, the page now provides an empty state and a link to browse the catalog.
- Full suite passes 60 tests / 206 assertions; targeted Pint and `git diff --check` pass.

### Student dashboard and saved readings — 2026-12-02

- The dashboard loads only the three most recent saved publications and queries the total count separately. Empty saved-reading and favorite-topic widgets now link to publication search; selected topic chips link to their filtered result lists and include a clear management link.
- The saved-reading page paginates at 12 records, displays the total across all pages, links to search when empty, and always shows topic-preference guidance. Favorite-topic chips link to filtered search and have topic-specific removal labels.
- Feature tests cover recent-vs-total dashboard behavior, saved-list pagination and counts, navigable/removable topics, and empty states. Full suite passes 63 tests / 232 assertions; targeted Pint and `git diff --check` pass.

