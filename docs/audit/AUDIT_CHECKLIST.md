# Audit Checklist â€” Snapshot v0.1

Legend: `Done (static)` = inspected statically; `Partial` = needs dynamic verification; `Blocked` = could not run; `Not started` = not yet audited in depth.

| Domain | Status | Notes |
|---|---|---|
| Project/framework identification | Done (static) | Laravel 13, Filament 5, Blade, Vite/Tailwind 4; exact resolved versions are in lockfiles |
| Repository/Git state | Done (static) | Branch is `main`; existing modified/untracked work was inspected and preserved |
| PHP syntax | Done (local) | `php -l` passed on 119 PHP files under app, database, routes, and tests |
| PHP coding style | Partial | Targeted Pint passes for the renamed feature test; repository-wide Pint reports many pre-existing formatting changes |
| Authentication | Partial | 46 routes resolve; login limiter has a passing integration test. Real browser/session and proxy behavior still need verification |
| Authorization | Partial | Admin panel gate and document permission methods inspected; runtime matrix still needed |
| CSRF | Partial | Legacy VerifyCsrfToken exclusion identified; active middleware behavior and browser/session verification still pending |
| File/document access | Partial | Publication-file records resolve to private storage; stale Livewire metadata sidecars were removed, while browser upload verification remains pending |
| Database schema | Partial | Migration definitions inspected; fresh migrate/rollback not run |
| Migration reversibility | Partial | Duplicate guarded migrations and risky `down()` methods identified |
| Recommendation algorithm | Partial | Active TF-IDF/cosine baseline documented in ADR; align with approved thesis method and evaluate with relevance labels |
| Queue/recommendation reliability | Partial | Scorer query-count test passes; queue worker behavior and cross-publication freshness remain unverified |
| NLP/topic dictionary | Partial | Bootstrap seeder and cache-key mismatch identified |
| Search | Partial | Research-method filter implemented; browser/feature verification pending |
| Frontend architecture | Partial | Main layout and PDF viewer now use Vite/Tailwind; production build and browser inspection not run |
| Accessibility | Partial | PDF canvas/text-layer limitation identified; WCAG audit not run |
| Performance | Partial | Candidate records and retained ranking are bounded; repeated preprocessing is cached. A synthetic 1,000-candidate benchmark measured a median 0.108 seconds and 9,219 candidates/second. Full-corpus vector cache, per-target recomputation, worker throughput, and real-corpus benchmarks remain |
| Documentation | Done (static) | README, PROJECT_CONTEXT, progress, roadmap and admin guide compared |
| Dependency vulnerability audit | Partial | Composer audit was refreshed on 2026-12-02 and still reports 65 advisories; compatible remediation remains unresolved |
| Automated tests | Done (local) | `php artisan test`: 43 tests / 132 assertions passed |
| Frontend production build | Done (local) | `npm run build` succeeded with Vite 8.4.0 |
| Deployment/production configuration | Not started | No live server/deployment environment supplied |
| SEO/browser compatibility | Not started | Requires rendered app and target-browser testing |
| CI/CD | Partial | `.github/workflows/ci.yml` added for PHP syntax, tests, and frontend build; hosted run pending |

## Re-review update — 2026-12-01

The table above is an earlier audit snapshot. Current verified local evidence:

- Latest `php artisan test`: 65 tests / 234 assertions passed on 2026-12-02.
- Admin login was manually verified by the project owner after the Livewire asset fix.
- PHP syntax lint: 119 files under `app`, `database`, `routes`, and `tests` passed.
- `npm run build`: passed.
- Targeted Pint check for changed PHP files: passed; repository-wide Pint remains failing on legacy formatting.
- `composer validate --strict`: valid.
- `npm audit`: zero vulnerabilities.
- `composer audit --locked`: 65 advisories across 18 locked packages (3 high, 21 medium, 3 low, 38 without severity); remaining remediation needs a scoped compatibility review.
- `npm audit --omit=dev`: 0 vulnerabilities.
- Targeted Pint and `git diff --check` pass for the recent interface-language changes.
- Livewire temporary uploads now default to the private `local` disk when no dedicated disk is configured. A focused test confirms the configured disk/root; an actual browser upload is still unverified.
- With owner approval, the 8 previously inventoried `*.pdf.json` sidecars were deleted by exact path; a post-delete check found none of that file type remaining in `livewire-tmp`.
- Recommendation explanations now use stored or freshly scored topic-hierarchy overlap consistently; the homepage also offers discovery actions when preferred topics have no unbookmarked publications.
- Recommendation scoring now processes candidates/topic context in 200-row batches and retains only the requested top 12; a test confirms the limited result is identical to the full ranking across a chunk boundary. Corpus-wide vector caching and per-target fan-out remain open.
- `TextPreprocessor` caches normalized text and stems within the service instance; benchmark 100 candidates fell from 111.784 seconds to 0.155 seconds, and 1,000 candidates over three iterations had a median 0.108 seconds and 9,219 candidates/second. The benchmark used synthetic objects and wrote no database records.
- Search results now offer “Terbaru ditambahkan” and “Paling banyak dilihat”; feature coverage confirms the popularity ordering and active topic filter.
- Student dashboard now shows three recent saved publications and navigable favorite topics; saved-reading lists paginate while showing the total, with helpful empty states.
- Global IDF and topic-dictionary cache invalidation have focused tests. GitHub-hosted CI, production configuration, migration rollback, legacy public-file inventory, relevance quality, and load performance remain unverified.

## Next audit sequence

1. Confirm public/private PDF mapping and the intended student-registration policy.
2. Verify CSRF and all file role/visibility combinations in browser/session tests.
3. Decide the recommendation methodology with the thesis supervisor and collect relevance labels.
4. Inspect migration rollback behavior using a disposable database copy.
5. Run the new workflow on GitHub and resolve the repository-wide Pint baseline without mass-formatting user changes.
6. Complete frontend accessibility, responsive, dependency, and performance checks.
7. Reconcile historical generated reports and artifacts after confirming retention policy.
