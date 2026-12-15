@extends('layouts.app')

@section('title', 'Pencarian Publikasi | Arkiva')

@section('content')
<div x-data="{ filterOpen: false }" x-init="$watch('filterOpen', value => document.documentElement.classList.toggle('overflow-hidden', value))" @keydown.escape.window="filterOpen = false" class="mx-auto max-w-6xl px-4 pt-4 sm:px-6 lg:px-8">
    @php
        $methodFilterOptions = collect(['' => 'Semua metode'])->union(
            $methodOptions->mapWithKeys(fn ($method) => [$method => $method])
        );
    @endphp
    
    <!-- SEARCH HEADER BAR -->
    <section class="relative z-10 mb-8 overflow-hidden rounded-[28px] border border-slate-200/80 bg-white/80 p-6 shadow-[0_8px_30px_rgb(0,0,0,0.03)] backdrop-blur-xl sm:p-8">
        <div class="pointer-events-none absolute -right-16 -top-24 h-56 w-56 rounded-full bg-gundar-primary/10 blur-3xl"></div>
        
        <div class="relative">
            <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-[0.2em] text-gundar-primary mb-3">
                <span class="h-1.5 w-1.5 rounded-full bg-gundar-accent"></span>
                Cari publikasi
            </div>

            <!-- SEARCH INPUT -->
            <div class="mt-2">
                <form action="{{ route('search') }}" method="GET" class="">
                    @if(request('topic')) <input type="hidden" name="topic" value="{{ request('topic') }}"> @endif
                    @if(request('type')) <input type="hidden" name="type" value="{{ request('type') }}"> @endif
                    @if($methodFilter) <input type="hidden" name="method" value="{{ $methodFilter }}"> @endif
                    @if(request('year_from')) <input type="hidden" name="year_from" value="{{ request('year_from') }}"> @endif
                    @if(request('year_to')) <input type="hidden" name="year_to" value="{{ request('year_to') }}"> @endif
                    @if(request('sort')) <input type="hidden" name="sort" value="{{ $sort }}"> @endif

                    <div class="flex items-center rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm transition focus-within:border-gundar-primary focus-within:ring-4 focus-within:ring-gundar-primary/10">
                        <svg class="ml-3 hidden h-5 w-5 shrink-0 text-slate-400 sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input type="search" name="search" value="{{ $search }}" aria-label="Cari publikasi" placeholder="Cari judul, penulis, abstrak, kata kunci, atau DOI..." class="min-w-0 flex-1 bg-transparent px-3 py-2.5 text-sm sm:text-base font-semibold text-slate-800 outline-none placeholder:text-slate-400 placeholder:font-normal">
                        <button type="submit" class="rounded-xl bg-gundar-dark px-5 py-2.5 text-xs sm:text-sm font-bold text-white transition hover:bg-gundar-primary sm:px-7">
                            Cari
                        </button>

                    </div>
                </form>

                <!-- Mobile slide-over filter (moved to page root for correct positioning) -->
            </div>
        </div>
    </section>

    <!-- CHIP FILTER AKTIF -->
    @php
        $hasActiveFilter = $search || $topicSlug || $typeFilter || $methodFilter || request('year_from') || request('year_to');
        $hasSelectedFilters = $topicSlug || $typeFilter || $methodFilter || request('year_from') || request('year_to');
    @endphp

    @if($hasActiveFilter)
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mr-1">Pilihan aktif:</span>

            @if($search)
                <a href="{{ route('search', array_filter(['topic' => $topicSlug ?: null, 'type' => $typeFilter ?: null, 'method' => $methodFilter ?: null, 'year_from' => request('year_from') ?: null, 'year_to' => request('year_to') ?: null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 rounded-full border border-gundar-primary/20 bg-gundar-primary/5 px-3 py-1 text-xs font-semibold text-gundar-primary transition hover:bg-gundar-primary/10 hover:text-gundar-dark hover:border-gundar-primary/30">
                    <span>Kata kunci: "{{ $search }}"</span>
                    <span class="font-bold">&times;</span>
                </a>
            @endif

            @if($topicSlug)
                <a href="{{ route('search', array_filter(['search' => $search ?: null, 'type' => $typeFilter ?: null, 'method' => $methodFilter ?: null, 'year_from' => request('year_from') ?: null, 'year_to' => request('year_to') ?: null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 rounded-full border border-gundar-primary/20 bg-gundar-primary/5 px-3 py-1 text-xs font-semibold text-gundar-primary transition hover:bg-gundar-primary/10 hover:text-gundar-dark hover:border-gundar-primary/30">
                    <span>Topik: {{ $topicSlug }}</span>
                    <span class="font-bold">&times;</span>
                </a>
            @endif

            @if($typeFilter)
                <a href="{{ route('search', array_filter(['search' => $search ?: null, 'topic' => $topicSlug ?: null, 'method' => $methodFilter ?: null, 'year_from' => request('year_from') ?: null, 'year_to' => request('year_to') ?: null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-gundar-primary/5 hover:text-gundar-primary hover:border-gundar-primary/30">
                    <span>Kategori: {{ $typeOptions[$typeFilter] ?? $typeFilter }}</span>
                    <span class="font-bold">&times;</span>
                </a>
            @endif

            @if($methodFilter)
                <a href="{{ route('search', array_filter(['search' => $search ?: null, 'topic' => $topicSlug ?: null, 'type' => $typeFilter ?: null, 'year_from' => request('year_from') ?: null, 'year_to' => request('year_to') ?: null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-gundar-primary/5 hover:text-gundar-primary hover:border-gundar-primary/30">
                    <span>Metode: {{ $methodFilter }}</span>
                    <span class="font-bold">&times;</span>
                </a>
            @endif

            @if(request('year_from') || request('year_to'))
                <a href="{{ route('search', array_filter(['search' => $search ?: null, 'topic' => $topicSlug ?: null, 'type' => $typeFilter ?: null, 'method' => $methodFilter ?: null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-gundar-primary/5 hover:text-gundar-primary hover:border-gundar-primary/30">
                    <span>Tahun: {{ request('year_from') ?: '...' }} - {{ request('year_to') ?: '...' }}</span>
                    <span class="font-bold">&times;</span>
                </a>
            @endif

            <a href="{{ route('search') }}" class="text-[11px] font-bold text-gundar-accent hover:underline ml-2">
                Hapus semua pilihan
            </a>
        </div>
    @endif

    <!-- MAIN SEARCH LAYOUT (SIDEBAR FILTER TERKUNCI RAPI DI KIRI) -->
    <div class="grid gap-8 pb-8 lg:grid-cols-[240px_minmax(0,1fr)]">
        
        <!-- ASIDE: FILTER PANEL (DESKTOP) -->
        <aside class="hidden lg:block">
            <div class="sticky top-28 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-800">Filter pencarian</h3>
                </div>

                <form action="{{ route('search') }}" method="GET" class="space-y-4">
                    @if($search) <input type="hidden" name="search" value="{{ $search }}"> @endif
                    @if($topicSlug) <input type="hidden" name="topic" value="{{ $topicSlug }}"> @endif
                    <input type="hidden" name="sort" value="{{ $sort }}">

                    <!-- Jenis Publikasi -->
                    <div>
                        <span id="desktop-type-filter-label" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-400">Jenis publikasi</span>
                        <x-select-menu
                            id="desktop-type-filter"
                            name="type"
                            label="Jenis publikasi"
                            labelledby="desktop-type-filter-label"
                            :options="$typeOptions"
                            :selected="$typeFilter"
                            full-width
                            auto-submit
                        />
                    </div>

                    <div>
                        <span id="desktop-method-filter-label" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-400">Metode penelitian</span>
                        <x-select-menu
                            id="desktop-method-filter"
                            name="method"
                            label="Metode penelitian"
                            labelledby="desktop-method-filter-label"
                            :options="$methodFilterOptions"
                            :selected="$methodFilter"
                            full-width
                            auto-submit
                        />
                    </div>

                    <!-- Tahun Range -->
                    @if(isset($availableYears) && $availableYears->isNotEmpty())
                        <div x-data="{
                                minYear: {{ $availableYears->min() ?? 1900 }},
                                maxYear: {{ $availableYears->max() ?? now()->year }},
                                yearFrom: {{ request('year_from', $availableYears->min() ?? 1900) }},
                                yearTo: {{ request('year_to', $availableYears->max() ?? now()->year) }}
                            }"
                            x-init="
                                yearFrom = Number(yearFrom);
                                yearTo = Number(yearTo);
                                if (yearFrom < minYear) yearFrom = minYear;
                                if (yearTo > maxYear) yearTo = maxYear;
                                if (yearFrom > yearTo) yearFrom = yearTo;
                            "
                            class="space-y-4"
                        >
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Rentang tahun</label>

                            <div class="grid gap-3 rounded-3xl border border-slate-200 bg-slate-50 p-4">
                                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                                    <span>Dari</span>
                                    <span x-text="yearFrom"></span>
                                </div>

                                <input
                                    type="range"
                                    name="year_from"
                                    x-model.number="yearFrom"
                                    :min="minYear"
                                    :max="maxYear"
                                    @input="if (yearFrom > yearTo) yearTo = yearFrom"
                                    @change="$event.target.form.submit()"
                                    class="w-full accent-gundar-primary"
                                />

                                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                                    <span>Sampai</span>
                                    <span x-text="yearTo"></span>
                                </div>

                                <input
                                    type="range"
                                    name="year_to"
                                    x-model.number="yearTo"
                                    :min="minYear"
                                    :max="maxYear"
                                    @input="if (yearTo < yearFrom) yearFrom = yearTo"
                                    @change="$event.target.form.submit()"
                                    class="w-full accent-gundar-primary"
                                />

                                <div class="rounded-2xl bg-white/80 px-3 py-2 text-xs text-slate-600 shadow-sm">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold text-slate-800">Rentang yang dipilih</span>
                                        <span class="text-slate-500">{{ $availableYears->min() }} - {{ $availableYears->max() }}</span>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-500">Pilih tahun awal dan akhir publikasi.</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($hasActiveFilter)
                        <div class="pt-2 border-t border-slate-100">
                            <a href="{{ route('search') }}" class="block text-center text-xs font-bold text-slate-400 hover:text-gundar-primary transition">
                                Bersihkan filter
                            </a>
                        </div>
                    @endif
                </form>
            </div>
        </aside>

        <!-- MAIN COLUMN: HASIL DOKUMEN -->
        <main class="min-w-0">
            
            <!-- HEADER HASIL PENCARIAN -->
            <div class="mb-6 flex flex-col gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h2 class="break-words text-xl font-black text-gundar-dark">
                        @if($search)
                            Hasil: "{{ $search }}"
                        @elseif($topicSlug)
                            Topik: {{ $topicSlug }}
                        @else
                            Semua publikasi
                        @endif
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                        Ada <span class="font-bold text-slate-800">{{ number_format($publications->total()) }}</span> publikasi yang sesuai.
                    </p>
                </div>
                <div class="flex items-center gap-2 sm:shrink-0">
                    <button type="button" @click.prevent="filterOpen = true" :aria-expanded="filterOpen.toString()" aria-controls="mobile-search-filters" aria-label="Buka filter pencarian" class="inline-flex shrink-0 items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition lg:hidden {{ $hasSelectedFilters ? 'border-gundar-primary/30 bg-gundar-primary/5 text-gundar-primary' : 'border-slate-200 bg-white text-slate-700' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L15 12.414V19a1 1 0 01-1.447.894L9 17l-4.553 2.894A1 1 0 013 19V4z"/></svg>
                        Filter
                    </button>
                    <form action="{{ route('search') }}" method="GET" class="min-w-0">
                        @if($search) <input type="hidden" name="search" value="{{ $search }}"> @endif
                        @if($topicSlug) <input type="hidden" name="topic" value="{{ $topicSlug }}"> @endif
                        @if($typeFilter) <input type="hidden" name="type" value="{{ $typeFilter }}"> @endif
                        @if($methodFilter) <input type="hidden" name="method" value="{{ $methodFilter }}"> @endif
                        @if(request('year_from')) <input type="hidden" name="year_from" value="{{ request('year_from') }}"> @endif
                        @if(request('year_to')) <input type="hidden" name="year_to" value="{{ request('year_to') }}"> @endif
                        <x-select-menu
                            id="publication-sort"
                            name="sort"
                            label="Urutkan publikasi"
                            :options="['recent' => 'Terbaru ditambahkan', 'popular' => 'Paling banyak dilihat']"
                            :selected="$sort"
                            auto-submit
                        />
                    </form>
                </div>
            </div>

            <!-- INFORMASI ISTILAH TERKAIT -->
            @if($search && !empty($semanticTerms))
                <div class="mb-6 rounded-2xl border border-gundar-primary/15 bg-gundar-primary/5 p-4 text-xs text-gundar-dark sm:text-sm flex items-start gap-3">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-gundar-primary/10 text-gundar-primary font-bold">i</span>
                    <p class="leading-relaxed">
                        <span class="font-bold">Istilah terkait:</span> Pencarian juga mencakup istilah berikut:
                        <span class="font-semibold text-gundar-primary">{{ implode(', ', $semanticTerms) }}</span>.
                    </p>
                </div>
            @endif

            <!-- EMPTY STATE -->
            @if($publications->isEmpty())
                <div class="rounded-3xl border border-slate-200/80 bg-white px-6 py-16 text-center shadow-sm">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-4">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-black text-gundar-dark">Publikasi tidak ditemukan</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                        Coba gunakan kata kunci yang lebih umum atau kurangi filter pencarian yang Anda pilih.
                    </p>
                    <a href="{{ route('search') }}" class="mt-5 inline-block rounded-full bg-gundar-dark px-6 py-2.5 text-xs font-bold text-white transition hover:bg-gundar-primary">
                        Lihat semua publikasi
                    </a>
                </div>
            @else
                <!-- DAFTAR KARTU PUBLIKASI -->
                <div class="space-y-4">
                    @foreach($publications as $pub)
                        @include('partials.publication-item', ['pub' => $pub, 'highlightAbstract' => filled($search)])
                    @endforeach
                </div>

                <!-- PAGINATION -->
                <div class="mt-10">
                    {{ $publications->links() }}
                </div>
            @endif

        </main>

    </div>

    <!-- Mobile and tablet slide-over filter -->
    <template x-teleport="body">
        <div x-show="filterOpen" x-cloak class="fixed inset-0 z-[60] flex">
            <div class="fixed inset-0 bg-black/40 z-40" @click="filterOpen = false"></div>

            <aside id="mobile-search-filters" aria-label="Filter pencarian" @click.stop x-show="filterOpen" x-transition:enter="transform transition ease-in-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transform transition ease-in-out duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full" class="fixed inset-y-0 right-0 max-w-xs w-full sm:w-80 bg-white shadow-xl p-5 overflow-auto z-50">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-black text-slate-800">Filter pencarian</h3>
                <button type="button" @click="filterOpen = false" aria-label="Tutup filter pencarian" class="text-slate-500">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('search') }}" method="GET" class="space-y-4">
                @if($search) <input type="hidden" name="search" value="{{ $search }}"> @endif
                @if($topicSlug) <input type="hidden" name="topic" value="{{ $topicSlug }}"> @endif
                <input type="hidden" name="sort" value="{{ $sort }}">

                <div>
                    <span id="mobile-type-filter-label" class="mb-2 block text-xs font-bold text-slate-500">Jenis publikasi</span>
                    <x-select-menu
                        id="mobile-type-filter"
                        name="type"
                        label="Jenis publikasi"
                        labelledby="mobile-type-filter-label"
                        :options="$typeOptions"
                        :selected="$typeFilter"
                        full-width
                    />
                </div>

                <div>
                    <span id="mobile-method-filter-label" class="mb-2 block text-xs font-bold text-slate-500">Metode penelitian</span>
                    <x-select-menu
                        id="mobile-method-filter"
                        name="method"
                        label="Metode penelitian"
                        labelledby="mobile-method-filter-label"
                        :options="$methodFilterOptions"
                        :selected="$methodFilter"
                        full-width
                    />
                </div>

                <!-- Slider pair inside modal -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-2">Rentang tahun</label>
                    <div x-data="{ min: {{ $availableYears->min() ?? 1900 }}, max: {{ $availableYears->max() ?? now()->year }}, from: {{ request('year_from', $availableYears->min() ?? 1900) }}, to: {{ request('year_to', $availableYears->max() ?? now()->year) }} }">
                        <div class="flex items-center justify-between text-xs text-slate-600 mb-2">
                            <span>Dari</span>
                            <span x-text="from"></span>
                        </div>
                        <input type="range" :min="min" :max="max" x-model.number="from" name="year_from" class="w-full mb-2 accent-gundar-primary">
                        <div class="flex items-center justify-between text-xs text-slate-600 mb-2">
                            <span>Sampai</span>
                            <span x-text="to"></span>
                        </div>
                        <input type="range" :min="min" :max="max" x-model.number="to" name="year_to" class="w-full accent-gundar-primary">
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 rounded-full bg-gundar-dark text-white px-4 py-2 text-sm font-bold">Terapkan</button>
                    <a href="{{ route('search') }}" class="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Hapus filter</a>
                </div>
            </form>
        </aside>
    </template>
</div>
@endsection
