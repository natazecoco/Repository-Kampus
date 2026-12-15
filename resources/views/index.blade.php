@extends('layouts.app')

@section('title', 'Beranda | Arkiva')

@section('content')

    <!-- HERO SECTION ELEGAN & SOLID -->
    <section class="relative z-10 mx-auto max-w-5xl px-4 pt-10 pb-12 text-center sm:px-6 lg:px-8">
        
        <!-- Ambient Glow Lembut -->
        <div class="pointer-events-none absolute left-1/2 top-0 -translate-x-1/2 w-[350px] max-w-[calc(100vw-2rem)] sm:w-[550px] h-[280px] bg-gundar-primary/10 rounded-full blur-[100px] -z-10"></div>

        <div class="inline-flex items-center gap-2 rounded-full border border-gundar-primary/20 bg-white px-3.5 py-1 text-[11px] font-bold uppercase tracking-widest text-gundar-primary shadow-sm mb-5">
            <span class="h-1.5 w-1.5 rounded-full bg-gundar-accent"></span>
            Universitas Gunadarma
            <span class="h-1.5 w-1.5 rounded-full bg-gundar-accent"></span>
        </div>
        
        <!-- JUDUL SOLID TEGAS (TANPA GRADASI) -->
        <h1 class="text-4xl font-black tracking-tight text-gundar-dark sm:text-6xl lg:text-7xl leading-[1.15]">
            Katalog Pengetahuan <br>
            <span class="text-gundar-dark">& Karya Ilmiah.</span>
        </h1>
        
        <p class="mx-auto mt-5 max-w-2xl text-base sm:text-lg text-slate-500 font-medium leading-relaxed">
            Cari publikasi berdasarkan judul, penulis, abstrak, kata kunci, atau DOI.
        </p>

        <!-- SEARCH BAR LANGSUNG MENGARAH KE /SEARCH -->
        <form action="{{ route('search') }}" method="GET" class="mx-auto mt-8 max-w-2xl">
            <div class="group flex items-center rounded-2xl border border-slate-200/90 bg-white p-2 shadow-[0_8px_30px_rgb(0,0,0,0.06)] transition-all duration-300 focus-within:border-gundar-primary focus-within:ring-4 focus-within:ring-gundar-primary/10 hover:shadow-lg">
                <div class="pl-3 pr-2 text-slate-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </div>
                <input type="search" name="search" aria-label="Cari publikasi" placeholder="Cari judul, penulis, abstrak, kata kunci, atau DOI..." class="w-full bg-transparent px-2 py-2 text-sm sm:text-base font-semibold text-slate-800 outline-none placeholder:text-slate-400 placeholder:font-normal">
                <button type="submit" class="shrink-0 rounded-xl bg-gundar-dark px-6 py-2.5 text-xs sm:text-sm font-bold text-white shadow transition-all hover:bg-gundar-primary hover:scale-[1.02]">
                    Cari Publikasi
                </button>
            </div>
        </form>

        <p class="mt-4 text-xs font-medium text-slate-500">
            <span class="font-bold text-gundar-dark">{{ number_format($totalPublicationsCount ?? 0) }}</span>
            publikasi tersedia untuk dijelajahi
        </p>

        <!-- TOPIK POPULER -->
        @if(isset($popularTopics) && $popularTopics->isNotEmpty())
            <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                <span class="text-[11px] font-black uppercase tracking-widest text-slate-400 mr-1">Topik Populer:</span>
                @foreach($popularTopics as $topic)
                    <a href="{{ route('search', ['topic' => $topic->slug]) }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-gundar-primary/40 hover:bg-gundar-primary/5 hover:text-gundar-primary hover:-translate-y-0.5">
                        <span>{{ $topic->name }}</span>
                        <span class="rounded-full bg-slate-100 px-1.5 py-0.2 text-[9px] font-bold text-slate-400">{{ $topic->publications_count }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <!-- SECTION CONTENT BERANDA (CLEAN & LEGA) -->
    <main class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-16 pb-8">

        <!-- 1. REKOMENDASI UNTUK MAHASISWA (JIKA LOGIN) -->
        @auth
            @if($hasPreferredTopics ?? false)
                <section>
                    <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="text-xl font-black text-gundar-dark flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-gundar-accent/15 text-gundar-accent">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401z" clip-rule="evenodd" /></svg>
                                </span>
                                Rekomendasi untuk Anda
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">Berdasarkan topik favorit Anda. Publikasi yang sudah Anda simpan tidak ditampilkan.</p>
                        </div>
                    </div>

                    @if(isset($personalizedRecommendations) && $personalizedRecommendations->isNotEmpty())
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach($personalizedRecommendations as $item)
                                <a href="{{ route('publications.show', $item) }}" class="group flex flex-col justify-between rounded-2xl border border-slate-200/70 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-gundar-primary/40 hover:shadow-md">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-2">
                                            <span class="text-[9px] font-black uppercase tracking-widest text-gundar-primary">{{ $item->type_label }}</span>
                                            <span class="text-[10px] font-bold text-slate-400">{{ $item->year }}</span>
                                        </div>
                                        <h3 class="text-sm font-bold leading-snug text-slate-800 group-hover:text-gundar-primary line-clamp-2 transition-colors">
                                            {{ $item->title }}
                                        </h3>
                                        <p class="mt-2 text-xs text-slate-500 truncate">{{ $item->author }}</p>
                                        @if(!empty($item->recommendation_reasons))
                                            <div class="mt-3 flex flex-wrap gap-1.5" aria-label="Alasan rekomendasi">
                                                @foreach($item->recommendation_reasons as $reason)
                                                    <span class="rounded-full bg-gundar-accent/10 px-2.5 py-1 text-[10px] font-semibold text-gundar-accent">{{ $reason }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-400">
                                        <span>{{ $item->research_method ?: 'Metode penelitian belum dicatat' }}</span>
                                        <span class="text-gundar-primary group-hover:translate-x-0.5 transition-transform">Baca</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-6 sm:flex sm:items-center sm:justify-between" role="status">
                            <p class="text-sm text-slate-600">Belum ada rekomendasi baru untuk topik favorit Anda.</p>
                            <div class="mt-4 flex flex-wrap gap-3 sm:mt-0">
                                <a href="{{ route('search') }}" class="inline-flex items-center rounded-lg bg-gundar-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-gundar-primary/90">
                                    Jelajahi publikasi
                                </a>
                                <a href="{{ route('bookmarks.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-gundar-primary hover:text-gundar-primary">
                                    Kelola topik favorit
                                </a>
                            </div>
                        </div>
                    @endif
                </section>
            @endif
        @endauth

        <!-- 2. JELAJAHI RUMPUN & BIDANG ILMU -->
        @if(isset($taxonomyTopics) && $taxonomyTopics->isNotEmpty())
            <section>
                <div class="mb-6">
                    <h2 class="text-xl font-black text-gundar-dark">Direktori Bidang Ilmu</h2>
                    <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">Pilih bidang ilmu untuk menyaring publikasi.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($taxonomyTopics as $parentTopic)
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-3">
                                <a href="{{ route('search', ['topic' => $parentTopic->slug]) }}" class="text-sm font-bold text-gundar-dark hover:text-gundar-primary transition-colors flex items-center gap-2">
                                    <span class="h-2 w-2 rounded-full bg-gundar-primary"></span>
                                    {{ $parentTopic->name }}
                                </a>
                                <span class="text-[10px] font-bold text-slate-400">{{ $parentTopic->publications_count ?? 0 }} karya</span>
                            </div>
                            
                            @if($parentTopic->children->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($parentTopic->children->take(6) as $childTopic)
                                        <a href="{{ route('search', ['topic' => $childTopic->slug]) }}" class="rounded-lg bg-slate-50 border border-slate-200/60 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-gundar-primary/5 hover:border-gundar-primary/30 hover:text-gundar-primary transition-colors">
                                            {{ $childTopic->name }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Publikasi yang banyak dibaca -->
        @if(isset($popularPublications) && $popularPublications->isNotEmpty())
            <section aria-labelledby="popular-publications-heading">
                <div class="mb-6 flex items-end justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 id="popular-publications-heading" class="text-xl font-black text-gundar-dark">Publikasi Populer</h2>
                        <p class="mt-0.5 text-xs font-medium text-slate-500 sm:text-sm">Karya yang paling banyak dibaca di repositori.</p>
                    </div>
                    <a href="{{ route('search') }}" class="shrink-0 text-xs font-bold uppercase tracking-wider text-gundar-primary transition hover:text-gundar-accent">
                        Lihat semua publikasi
                    </a>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($popularPublications as $pub)
                        <article class="group rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-gundar-primary/30 hover:shadow-md">
                            <div class="mb-3 flex items-center justify-between gap-3">
                                <span class="text-[10px] font-black uppercase tracking-wider text-gundar-primary">{{ $pub->type_label }} · {{ $pub->year }}</span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gundar-accent/10 px-2.5 py-1 text-[10px] font-bold text-gundar-accent">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    {{ number_format($pub->views_count) }} kali dilihat
                                </span>
                            </div>
                            <h3 class="text-base font-bold leading-snug text-slate-800 transition group-hover:text-gundar-primary">
                                <a href="{{ route('publications.show', $pub) }}">{{ $pub->title }}</a>
                            </h3>
                            <p class="mt-2 text-xs text-slate-500">{{ $pub->author }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- PUBLIKASI TERBARU (Murni Terkini) -->
        <section>
            <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-xl font-black text-gundar-dark">Publikasi Terbaru</h2>
                    <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">Dokumen ilmiah yang baru saja ditambahkan ke repositori.</p>
                </div>
                <a href="{{ route('search') }}" class="text-xs font-bold uppercase tracking-wider text-gundar-primary hover:text-gundar-accent transition">
                    Lihat semua
                </a>
            </div>

            <div class="grid gap-4">
                @foreach($latestPublications as $pub)
                    @include('partials.publication-item', ['pub' => $pub])
                @endforeach
            </div>
            
            <div class="mt-8 text-center">
                <a href="{{ route('search') }}" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-8 py-3 text-xs font-bold text-slate-700 shadow-sm transition hover:border-gundar-primary hover:text-gundar-primary hover:shadow-md">
                    Lihat semua {{ number_format($totalPublicationsCount ?? 0) }} publikasi
                </a>
            </div>
        </section>

    </main>

@endsection