<footer class="mt-8 border-t border-slate-100 bg-gradient-to-b from-white to-gundar-light">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
        <div class="grid gap-8 md:grid-cols-[1.5fr_1fr_1fr] md:gap-12 lg:items-center">
            <div>
                <a href="{{ route('home') }}" aria-label="Beranda Arkiva" class="mb-4 inline-flex items-center gap-3">
                    <img src="{{ asset('images/gunadarma-logo.png') }}" alt="Logo Universitas Gunadarma" class="h-10 w-10 object-contain">
                    <span class="text-xl font-black tracking-tight text-gundar-primary">Arkiva</span>
                </a>
                <p class="mb-2 text-sm font-semibold text-slate-700">Repositori Ilmiah Universitas Gunadarma</p>
                <p class="max-w-sm text-sm leading-relaxed text-slate-500">
                    Temukan publikasi ilmiah, skripsi, dan hasil penelitian dalam satu repositori.
                </p>
            </div>
            <div>
                <h3 class="mb-4 text-xs font-black uppercase tracking-[0.16em] text-slate-900">Jelajahi</h3>
                <ul class="space-y-3 text-sm font-medium text-slate-500">
                    <li><a href="{{ route('home') }}" class="transition-colors hover:text-gundar-primary">Beranda</a></li>
                    <li><a href="{{ route('search') }}" class="transition-colors hover:text-gundar-primary">Cari publikasi</a></li>
                </ul>
            </div>
            <div>
                <h3 class="mb-4 text-xs font-black uppercase tracking-[0.16em] text-slate-900">Akun</h3>
                <ul class="space-y-3 text-sm font-medium text-slate-500">
                    @guest
                        <li><a href="{{ route('student.login') }}" class="transition-colors hover:text-gundar-primary">Masuk mahasiswa</a></li>
                    @endguest
                    @auth
                        <li><a href="{{ route('student.dashboard') }}" class="transition-colors hover:text-gundar-primary">Profil mahasiswa</a></li>
                    @endauth
                    <li><a href="{{ route('bookmarks.index') }}" class="transition-colors hover:text-gundar-primary">Bacaan tersimpan</a></li>
                </ul>
            </div>
        </div>
        <div class="mt-8 border-t border-slate-200/70 pt-5">
            <p class="text-center text-xs font-medium text-slate-400 sm:text-left">
                &copy; {{ date('Y') }} Arkiva - Universitas Gunadarma
            </p>
        </div>
    </div>
</footer>