<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Models\PublicationFile;
use App\Models\Recommendation;
use App\Models\Topic;
use App\Models\TopicDictionary;
use App\Models\User;
use App\Services\RecommendationScorer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PublicationController extends Controller
{
    /**
     * Halaman khusus hasil pencarian, filter, dan eksplorasi dokumen.
     */
    public function search(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $topicSlug = trim((string) ($request->input('topic') ?? $request->route('slug') ?? ''));
        $typeFilter = trim((string) $request->input('type', ''));
        $methodFilter = trim((string) $request->input('method', ''));
        $yearFilter = trim((string) $request->input('year', ''));
        $yearFromFilter = trim((string) $request->input('year_from', ''));
        $yearToFilter = trim((string) $request->input('year_to', ''));
        $sort = $request->input('sort') === 'popular' ? 'popular' : 'recent';

        $query = Publication::with(['container', 'files', 'topics']);
        $semanticTerms = [];

        if ($search !== '') {
            $semanticTerms = $this->expandSearchTerms($search);
            $query->search($search, $semanticTerms);
        }

        if ($topicSlug !== '') {
            $query->whereHas('topics', function ($topicQuery) use ($topicSlug): void {
                $topicQuery->where('slug', $topicSlug)->orWhere('name', $topicSlug);
            });
        }

        if ($typeFilter !== '') {
            $query->where('type', $typeFilter);
        }

        if ($methodFilter !== '') {
            $query->where('research_method', $methodFilter);
        }

        if ($yearFromFilter !== '' || $yearToFilter !== '') {
            if ($yearFromFilter !== '' && $yearToFilter !== '') {
                $query->whereBetween('year', [$yearFromFilter, $yearToFilter]);
            } elseif ($yearFromFilter !== '') {
                $query->where('year', '>=', $yearFromFilter);
            } elseif ($yearToFilter !== '') {
                $query->where('year', '<=', $yearToFilter);
            }
        } elseif ($yearFilter !== '') {
            $query->where('year', $yearFilter);
        }

        if ($sort === 'popular') {
            $query->orderByDesc('views_count')->latest();
        } else {
            $query->latest();
        }

        $publications = $query->paginate(12)->appends($request->query());

        foreach ($publications as $pub) {
            $pub->abstract_preview = Str::limit(strip_tags($pub->abstract ?? ''), 160);
            $pub->highlighted_abstract_preview = $this->highlightKeyword($pub->abstract_preview, $search);
        }

        $availableYears = Publication::whereNotNull('year')
            ->where('year', '!=', '')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $typeOptions = Publication::typeFilterOptions();
        $methodOptions = Publication::query()
            ->whereNotNull('research_method')
            ->where('research_method', '!=', '')
            ->distinct()
            ->orderBy('research_method')
            ->pluck('research_method');

        return view('search', compact(
            'publications',
            'search',
            'topicSlug',
            'semanticTerms',
            'typeFilter',
            'methodFilter',
            'yearFilter',
            'sort',
            'availableYears',
            'typeOptions',
            'methodOptions'
        ));
    }

    /**
     * Halaman Beranda (Discovery & Showcase Repository).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $preferredTopicIds = $user ? $user->topicPreferences()->pluck('topic_id') : collect();
        $hasPreferredTopics = $preferredTopicIds->isNotEmpty();
        $bookmarkedPublicationIds = $user ? $user->bookmarks()->pluck('publication_id') : collect();

        // 1. Rekomendasi Personal (Untuk User yang Login)
        $personalizedRecommendations = collect();
        if ($user && $preferredTopicIds->isNotEmpty()) {
            $personalizedRecommendations = Publication::with(['container', 'topics', 'files'])
                ->whereNotIn('id', $bookmarkedPublicationIds)
                ->whereHas('topics', fn ($q) => $q->whereIn('topics.id', $preferredTopicIds))
                ->latest()
                ->limit(4)
                ->get()
                ->map(function (Publication $publication) use ($user, $preferredTopicIds) {
                    $publication->recommendation_reasons = $this->buildRecommendationReasons($publication, null, $user, $preferredTopicIds);

                    return $publication;
                });
        }

        // 2. Publikasi Populer (Berdasarkan Views)
        $popularPublications = Publication::with(['container', 'topics', 'files'])
            ->where('views_count', '>', 0)
            ->orderByDesc('views_count')
            ->limit(4)
            ->get();

        // 3. Publikasi Terbaru Murni (Berdasarkan created_at)
        $latestPublications = Publication::with(['container', 'topics', 'files'])
            ->latest()
            ->limit(6)
            ->get();

        // 4. Data Taksonomi & Topik Populer
        $topics = Topic::withCount('publications')->active()->get();
        $popularTopics = $topics->sortByDesc('publications_count')->take(6)->values();
        $taxonomyTopics = Topic::whereNull('parent_id')->with('children')->active()->get();
        $totalPublicationsCount = Publication::count();

        return view('index', compact(
            'personalizedRecommendations',
            'hasPreferredTopics',
            'popularPublications',
            'latestPublications',
            'popularTopics',
            'taxonomyTopics',
            'totalPublicationsCount'
        ));
    }

    /**
     * Halaman Detail Publikasi & Rekomendasi Terkait.
     */
    public function show(Publication $publication)
    {
        $viewKey = 'publication_viewed_'.$publication->id;
        if (! session()->has($viewKey)) {
            $publication->increment('views_count');
            session()->put($viewKey, true);
        }

        $publication->load(['container', 'files', 'topics']);

        $recommendations = Recommendation::where('publication_id', $publication->id)
            ->with(['recommendedPublication.topics', 'recommendedPublication.container'])
            ->orderByDesc('similarity_score')
            ->get()
            ->map(function (Recommendation $recommendation) use ($publication) {
                $recommendedPublication = $recommendation->recommendedPublication;

                if (! $recommendedPublication) {
                    return null;
                }

                $knowledgeOverlap = $recommendation->knowledge_overlap
                    ?? $recommendedPublication->topics->pluck('id')->intersect($publication->topics->pluck('id'))->count();

                $recommendedPublication->recommendation_reasons = $this->buildRecommendationReasons(
                    $recommendedPublication,
                    $publication,
                    knowledgeOverlap: $knowledgeOverlap
                );

                return (object) [
                    'recommendedPublication' => $recommendedPublication,
                    'similarity_score' => (float) $recommendation->similarity_score,
                    'knowledge_overlap' => $knowledgeOverlap,
                ];
            })
            ->filter()
            ->values();

        if ($recommendations->isEmpty()) {
            $candidatePublications = Publication::query()
                ->select(['id', 'title', 'keywords', 'abstract'])
                ->where('id', '!=', $publication->id)
                ->lazyById(200);

            $scorer = app(RecommendationScorer::class);

            $scoredCandidates = $scorer->scoreCandidates(
                $publication,
                $candidatePublications,
                limit: 12
            );

            $positiveCandidates = collect($scoredCandidates)
                ->filter(fn ($entry) => $entry['score'] > 0)
                ->take(10)
                ->values();
            $candidateDetails = Publication::query()
                ->with(['topics', 'container'])
                ->whereIn('id', $positiveCandidates->pluck('publication.id'))
                ->get()
                ->keyBy('id');

            $recommendations = $positiveCandidates
                ->map(function (array $entry) use ($publication, $candidateDetails) {
                    $candidate = $candidateDetails->get($entry['publication']->id);
                    if (! $candidate) {
                        return null;
                    }

                    $knowledgeOverlap = (int) $entry['knowledge_overlap'];

                    $candidate->recommendation_reasons = $this->buildRecommendationReasons(
                        $candidate,
                        $publication,
                        knowledgeOverlap: $knowledgeOverlap
                    );

                    return (object) [
                        'recommendedPublication' => $candidate,
                        'similarity_score' => (float) $entry['score'],
                        'knowledge_overlap' => $knowledgeOverlap,
                    ];
                })
                ->filter()
                ->values();
        }

        $similarRecommendations = $recommendations->sortByDesc('similarity_score')->take(3)->values();

        $shownPublicationIds = $similarRecommendations
            ->pluck('recommendedPublication.id')
            ->filter()
            ->unique()
            ->values();

        $complementaryRecommendations = $recommendations
            ->filter(function ($item) {
                return $item->knowledge_overlap > 0;
            })
            ->reject(function ($item) use ($shownPublicationIds) {
                return $shownPublicationIds->contains($item->recommendedPublication->id);
            })
            ->take(3)
            ->values();

        $shownPublicationIds = $shownPublicationIds
            ->merge($complementaryRecommendations->pluck('recommendedPublication.id'))
            ->filter()
            ->unique()
            ->values();

        $parentTopicIds = $publication->topics->pluck('parent_id')->filter()->unique();
        $allRelevantTopicIds = $publication->topics->pluck('id')->merge($parentTopicIds)->unique();

        // KHUSUS BUKU: Cari buku yang memiliki irisan dengan topik saat ini atau topik induknya
        $bookReferences = Publication::where('id', '!=', $publication->id)
            ->whereNotIn('id', $shownPublicationIds)
            ->where('type', 'book')
            ->whereHas('topics', function ($q) use ($allRelevantTopicIds) {
                $q->whereIn('topics.id', $allRelevantTopicIds);
            })
            ->with('topics')
            ->latest()
            ->limit(3)
            ->get();

        $shownPublicationIds = $shownPublicationIds
            ->merge($bookReferences->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        $similarMethods = Publication::where('id', '!=', $publication->id)
            ->whereNotIn('id', $shownPublicationIds)
            ->where(function ($q) use ($publication) {
                if (! empty($publication->research_method)) {
                    $q->where('research_method', $publication->research_method);
                } else {
                    $q->where('type', $publication->type);
                }
            })
            ->with('topics')
            ->limit(3)
            ->get();

        $shownPublicationIds = $shownPublicationIds
            ->merge($similarMethods->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        $publicationTopicIds = $publication->topics->pluck('id');
        $childTopicIds = Topic::whereIn('parent_id', $publicationTopicIds)->pluck('id');
        $advancedReadings = Publication::where('id', '!=', $publication->id)
            ->whereNotIn('id', $shownPublicationIds)
            ->whereHas('topics', function ($q) use ($childTopicIds) {
                $q->whereIn('id', $childTopicIds);
            })
            ->with('topics')
            ->limit(3)
            ->get();

        return view('show', compact(
            'publication',
            'recommendations',
            'similarRecommendations',
            'complementaryRecommendations',
            'bookReferences',
            'similarMethods',
            'advancedReadings'
        ));
    }

    private function buildRecommendationReasons(
        Publication $publication,
        ?Publication $context = null,
        ?User $user = null,
        $preferredTopicIds = null,
        ?int $knowledgeOverlap = null
    ): array {
        $reasons = [];

        if ($context) {
            $hasDirectTopicOverlap = $publication->topics
                ->pluck('id')
                ->intersect($context->topics->pluck('id'))
                ->isNotEmpty();
            $hasTopicContextOverlap = ($knowledgeOverlap ?? (int) $hasDirectTopicOverlap) > 0;

            if ($hasTopicContextOverlap) {
                $reasons[] = $hasDirectTopicOverlap ? 'Topik serupa' : 'Rumpun topik terkait';
            }

            if ($context->research_method && $publication->research_method && $context->research_method === $publication->research_method) {
                $reasons[] = 'Metode sama';
            }

            if ($context->type && $publication->type && $context->type === $publication->type) {
                $reasons[] = 'Jenis publikasi serupa';
            }
        }

        if ($user && $preferredTopicIds && $preferredTopicIds->isNotEmpty()) {
            $sharedPreferredTopics = $publication->topics->pluck('id')->intersect($preferredTopicIds)->count();
            if ($sharedPreferredTopics > 0) {
                $reasons[] = 'Sesuai topik favorit Anda';
            }
        }

        return array_slice(array_unique($reasons), 0, 2);
    }

    public function downloadFile(Request $request, Publication $publication, PublicationFile $file)
    {
        if ($file->publication_id !== $publication->id) {
            abort(404, 'Berkas tidak ditemukan pada publikasi ini.');
        }

        if (method_exists($file, 'canBeDownloadedBy') && ! $file->canBeDownloadedBy($request->user())) {
            abort(403, 'Anda tidak memiliki izin untuk mengunduh berkas ini.');
        }

        $storedPath = str_replace('\\', '/', (string) $file->file_path);

        if (
            $storedPath === ''
            || str_starts_with($storedPath, '/')
            || str_contains($storedPath, "\0")
            || preg_match('#(^|/)\.{1,2}(/|$)#', $storedPath)
        ) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        $path = ltrim($storedPath, '/');
        $fileName = $file->original_name ?? basename($path);

        $privatePath = $file->privateStoragePath();
        if ($privatePath) {
            $file->increment('downloads_count');

            return response()->download($privatePath, $fileName);
        }

        abort(404, 'Berkas tidak ditemukan di penyimpanan privat.');
    }

    private function resolveFileUnder(string $root, string $relativePath): ?string
    {
        $rootPath = realpath($root);
        if (! $rootPath) {
            return null;
        }

        $filePath = realpath($rootPath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        if (! $filePath || ! is_file($filePath)) {
            return null;
        }

        $rootPrefix = rtrim($rootPath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        return strncasecmp($filePath, $rootPrefix, strlen($rootPrefix)) === 0
            ? $filePath
            : null;
    }

    private function expandSearchTerms(string $search): array
    {
        $terms = preg_split('/\s+/', strtolower(trim($search))) ?: [];
        $terms = array_values(array_filter($terms));
        $expanded = [];

        $synonyms = Cache::remember('topic_dictionary_mappings', 86400, function () {
            return TopicDictionary::all()
                ->groupBy('target_topic')
                ->map(fn ($items) => $items->pluck('keyword')->toArray())
                ->toArray();
        });

        foreach ($terms as $term) {
            $expanded[] = $term;
            $expanded = array_merge($expanded, $synonyms[$term] ?? []);

            $topicMatches = Topic::with('children')->active()->where(function ($query) use ($term): void {
                $query->where('name', 'like', '%'.$term.'%')
                    ->orWhere('slug', 'like', '%'.$term.'%');
            })->get();

            foreach ($topicMatches as $topic) {
                $expanded = array_merge($expanded, $topic->getSemanticKeywords());
            }
        }

        return array_values(array_unique(array_filter($expanded)));
    }

    private function highlightKeyword(?string $text, string $keyword): string
    {
        if (blank($keyword) || blank($text)) {
            return e($text ?? '');
        }

        $terms = preg_split('/\s+/u', trim($keyword), 9, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = array_values(array_filter(
            array_unique($terms),
            fn (string $term): bool => mb_strlen($term) >= 2
        ));

        if ($terms === []) {
            return e($text);
        }

        usort($terms, fn (string $left, string $right): int => mb_strlen($right) <=> mb_strlen($left));

        $escapedTerms = array_map(fn (string $term): string => preg_quote($term, '/'), $terms);
        $pattern = '/('.implode('|', $escapedTerms).')/iu';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return e($text);
        }

        $highlighted = '';

        foreach ($parts as $index => $part) {
            $escapedPart = e($part);
            $highlighted .= $index % 2 === 1
                ? '<mark class="rounded-sm bg-yellow-100/80 px-1 font-medium text-yellow-900">'.$escapedPart.'</mark>'
                : $escapedPart;
        }

        return $highlighted;
    }
}
