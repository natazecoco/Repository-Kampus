<header class="relative z-50 w-full bg-gundar-light lg:fixed lg:inset-x-0 lg:top-4 lg:bg-transparent lg:px-4">
    <nav class="relative mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 bg-gundar-light px-4 sm:px-6 lg:h-16 lg:rounded-full lg:border lg:border-white/60 lg:bg-white/80 lg:px-6 lg:shadow-[0_8px_30px_rgb(0,0,0,0.04)] lg:backdrop-blur-xl">
        <a href="{{ route('home') }}" aria-label="Beranda Arkiva" class="absolute left-1/2 -translate-x-1/2 text-2xl font-black tracking-tight text-gundar-primary lg:static lg:translate-x-0 lg:text-xl">Arkiva</a>

        @guest
            <a href="{{ route('student.login') }}" aria-label="Masuk ke akun mahasiswa" data-mobile-login-action class="ml-auto inline-flex items-center gap-1.5 rounded-full border border-gundar-primary/15 bg-white/80 px-3 py-2 text-xs font-bold text-gundar-primary shadow-sm transition-colors hover:bg-white lg:hidden">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" /></svg>
                <span>Masuk</span>
            </a>
        @endguest

        <div class="absolute left-1/2 hidden -translate-x-1/2 items-center gap-1 lg:flex">
            <a href="{{ route('home') }}" aria-current="{{ request()->routeIs('home') ? 'page' : 'false' }}" class="rounded-full px-4 py-2 text-sm font-bold transition-colors {{ request()->routeIs('home') ? 'bg-gundar-primary/10 text-gundar-primary' : 'text-slate-500 hover:bg-gundar-primary/5 hover:text-gundar-primary' }}">Beranda</a>
            <a href="{{ route('search') }}" aria-current="{{ request()->routeIs('search', 'topic.show') ? 'page' : 'false' }}" class="rounded-full px-4 py-2 text-sm font-bold transition-colors {{ request()->routeIs('search', 'topic.show') ? 'bg-gundar-primary/10 text-gundar-primary' : 'text-slate-500 hover:bg-gundar-primary/5 hover:text-gundar-primary' }}">Cari publikasi</a>
            <a href="{{ route('bookmarks.index') }}" aria-current="{{ request()->routeIs('bookmarks.index') ? 'page' : 'false' }}" class="rounded-full px-4 py-2 text-sm font-bold transition-colors {{ request()->routeIs('bookmarks.index') ? 'bg-gundar-primary/10 text-gundar-primary' : 'text-slate-500 hover:bg-gundar-primary/5 hover:text-gundar-primary' }}">Bacaan tersimpan</a>
        </div>

        <div class="hidden items-center gap-4 lg:flex">
            @guest
                <a href="{{ route('student.login') }}" class="text-sm font-bold text-slate-600 transition-colors hover:text-gundar-primary">Masuk</a>
                <a href="{{ route('student.register') }}" class="rounded-full bg-slate-900 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-gundar-primary hover:shadow-md">Daftar</a>
            @endguest
            @auth
                <a href="{{ route('student.dashboard') }}" class="flex items-center gap-2 text-sm font-bold text-slate-700 transition-colors hover:text-gundar-primary">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gundar-primary/10 text-xs uppercase text-gundar-primary">{{ substr(Auth::user()->name, 0, 1) }}</span>
                    <span>{{ explode(' ', Auth::user()->name)[0] }}</span>
                </a>
                <form action="{{ route('student.logout') }}" method="POST">
                    @csrf
                    <button type="submit" aria-label="Keluar" class="rounded-full p-2 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-500">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" /></svg>
                    </button>
                </form>
            @endauth
        </div>
    </nav>
</header>

<nav id="mobile-bottom-navigation" aria-label="Navigasi bawah" class="fixed inset-x-3 bottom-4 z-50 mx-auto max-w-md rounded-full border border-slate-200/80 bg-white/95 p-1 shadow-[0_8px_30px_rgb(0,0,0,0.14)] backdrop-blur-xl lg:hidden">
    <div class="grid h-14 grid-cols-4">
        <a href="{{ route('home') }}" aria-label="Beranda" aria-current="{{ request()->routeIs('home') ? 'page' : 'false' }}" class="flex items-center justify-center transition-colors {{ request()->routeIs('home') ? 'text-gundar-primary' : 'text-slate-400 hover:text-gundar-primary' }}">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.125 1.125 0 0 1 1.592 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-5.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h7.5" /></svg>
        </a>
        <a href="{{ route('search') }}" aria-label="Cari publikasi" aria-current="{{ request()->routeIs('search', 'topic.show') ? 'page' : 'false' }}" class="flex items-center justify-center transition-colors {{ request()->routeIs('search', 'topic.show') ? 'text-gundar-primary' : 'text-slate-400 hover:text-gundar-primary' }}">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.75" /><path stroke-linecap="round" d="m15.5 15.5 5 5" /></svg>
        </a>
        <a href="{{ route('bookmarks.index') }}" aria-label="Bacaan tersimpan" aria-current="{{ request()->routeIs('bookmarks.index') ? 'page' : 'false' }}" class="flex items-center justify-center transition-colors {{ request()->routeIs('bookmarks.index') ? 'text-gundar-primary' : 'text-slate-400 hover:text-gundar-primary' }}">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3.75h10.5a1.5 1.5 0 0 1 1.5 1.5V21l-6.75-4.5L5.25 21V5.25a1.5 1.5 0 0 1 1.5-1.5Z" /></svg>
        </a>
        @auth
            <a href="{{ route('student.dashboard') }}" aria-label="Profil mahasiswa" aria-current="{{ request()->routeIs('student.dashboard') ? 'page' : 'false' }}" class="flex items-center justify-center transition-colors {{ request()->routeIs('student.dashboard') ? 'text-gundar-primary' : 'text-slate-400 hover:text-gundar-primary' }}">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="8" r="3.25" /><path stroke-linecap="round" stroke-linejoin="round" d="M5.5 20a6.5 6.5 0 0 1 13 0" /></svg>
            </a>
        @else
            <a href="{{ route('student.login') }}" aria-label="Masuk mahasiswa" aria-current="{{ request()->routeIs('student.login') ? 'page' : 'false' }}" class="flex items-center justify-center text-slate-400 transition-colors hover:text-gundar-primary">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="8" r="3.25" /><path stroke-linecap="round" stroke-linejoin="round" d="M5.5 20a6.5 6.5 0 0 1 13 0" /></svg>
            </a>
        @endauth
    </div>
</nav>