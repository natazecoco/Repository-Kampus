@extends('layouts.app')

@section('title', 'Bacaan tersimpan | Arkiva')

@section('content')
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-2 text-[11px] font-black uppercase tracking-[0.24em] text-gundar-primary">Koleksi pribadi</p>
                <h1 class="text-3xl font-black text-gundar-dark sm:text-4xl">Bacaan tersimpan</h1>
                <p class="mt-3 max-w-xl text-sm font-medium leading-6 text-slate-500 sm:text-base">
                    Publikasi yang Anda simpan agar mudah dibaca kembali.
                </p>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-full border border-gundar-primary/15 bg-white px-4 py-2.5 text-sm font-bold text-gundar-primary shadow-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z" /></svg>
                {{ $totalBookmarks }} publikasi tersimpan
            </div>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_280px]">
            <aside class="order-1 lg:order-2 lg:sticky lg:top-28">
                <section class="rounded-[28px] border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-2 flex items-center gap-2.5">
                        <svg class="h-5 w-5 text-gundar-primary" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z" /></svg>
                        <h2 class="text-sm font-black text-slate-900">Topik favorit</h2>
                    </div>
                    <p class="mb-4 text-xs font-medium leading-5 text-slate-500">Pilih topik untuk menyesuaikan rekomendasi publikasi di beranda.</p>

                    @if($preferredTopics->isEmpty())
                        <p class="text-sm leading-6 text-slate-600">Belum ada topik favorit yang dipilih.</p>
                        <a href="{{ route('search') }}" class="mt-3 inline-flex items-center text-sm font-bold text-gundar-primary hover:underline">
                            Cari publikasi untuk memilih topik
                        </a>
                    @else
                        <div class="flex flex-wrap gap-2">
                            @foreach($preferredTopics as $preference)
                                @if($preference->topic)
                                    <div class="inline-flex items-center gap-2 rounded-full border border-gundar-primary/20 bg-gundar-primary/5 px-3 py-1.5">
                                        <a href="{{ route('search', ['topic' => $preference->topic->slug]) }}" class="text-xs font-bold text-gundar-primary hover:underline">{{ $preference->topic->name }}</a>
                                        <form action="{{ route('topics.preference', $preference->topic) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="text-slate-400 transition hover:text-rose-500" aria-label="Hapus topik favorit {{ $preference->topic->name }}" title="Hapus topik favorit">&times;</button>
                                        </form>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </section>
            </aside>

            <section class="order-2 min-w-0 overflow-hidden rounded-[28px] border border-slate-200/80 bg-white shadow-sm lg:order-1">
                <div class="h-1.5 bg-gradient-to-r from-gundar-primary to-gundar-accent"></div>
                <div class="p-5 sm:p-7">
                    <div class="mb-6 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-lg font-black text-slate-800">Daftar publikasi tersimpan</h2>
                            <p class="mt-1 text-sm text-slate-500">Dokumen yang bisa Anda lanjutkan kapan saja.</p>
                        </div>
                        <span class="w-fit rounded-full bg-gundar-primary/10 px-3.5 py-1 text-xs font-extrabold text-gundar-primary">
                            {{ $totalBookmarks }} publikasi
                        </span>
                    </div>

                    @if($bookmarks->isEmpty())
                        <div class="flex flex-col items-center py-12 text-center sm:py-16">
                            <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 shadow-inner">
                                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0118 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                            </div>
                            <h3 class="text-lg font-black text-gundar-dark">Belum ada bacaan tersimpan</h3>
                            <p class="mt-1 text-sm font-medium text-slate-500">Anda belum menyimpan publikasi ilmiah apa pun.</p>
                            <a href="{{ route('search') }}" class="mt-6 inline-block rounded-full bg-gundar-dark px-8 py-3 text-sm font-bold text-white shadow-md transition hover:bg-gundar-primary hover:shadow-lg">
                                Jelajahi publikasi
                            </a>
                        </div>
                    @else
                        <div class="flex flex-col gap-4">
                            @foreach($bookmarks as $bookmark)
                                @if($publication = $bookmark->publication)
                                    @include('partials.publication-item', ['pub' => $publication, 'isBookmarkPage' => true])
                                @endif
                            @endforeach
                        </div>
                        <div class="mt-8">
                            {{ $bookmarks->links() }}
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </main>
@endsection
