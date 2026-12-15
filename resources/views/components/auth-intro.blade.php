<aside aria-label="Tentang Arkiva" class="relative hidden min-h-full flex-col justify-between overflow-hidden bg-gradient-to-br from-gundar-dark via-gundar-primary to-gundar-dark p-10 text-white lg:flex xl:p-12">
    <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-20 h-80 w-80 rounded-full border border-white/10"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-36 -left-20 h-96 w-96 rounded-full bg-gundar-accent/10 blur-3xl"></div>

    <a href="{{ route('home') }}" class="relative z-10 inline-flex items-center gap-3 self-start">
        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white p-2 shadow-lg">
            <img src="{{ asset('images/gunadarma-logo.png') }}" alt="Logo Universitas Gunadarma" class="h-full w-full object-contain">
        </span>
        <span>
            <span class="block text-lg font-black tracking-tight">Arkiva</span>
            <span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-white/65">Repositori Ilmiah</span>
        </span>
    </a>

    <div class="relative z-10 my-14 max-w-lg">
        <p class="mb-4 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.22em] text-white/70">
            <span class="h-1.5 w-1.5 rounded-full bg-gundar-accent"></span>
            Universitas Gunadarma
        </p>
        <h2 class="text-4xl font-black leading-[1.12] tracking-tight xl:text-5xl">
            Temukan inspirasi.<br>
            <span class="text-white/75">Bangun pengetahuan.</span>
        </h2>
        <p class="mt-5 max-w-md text-sm leading-7 text-white/70">
            Satu ruang untuk menelusuri karya ilmiah dan merawat bacaan yang bermakna.
        </p>

        <div class="mt-8 grid grid-cols-3 gap-2.5">
            <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
                <p class="text-xs font-bold">Jelajahi</p>
                <p class="mt-1 text-[10px] text-white/60">Karya ilmiah</p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
                <p class="text-xs font-bold">Simpan</p>
                <p class="mt-1 text-[10px] text-white/60">Bacaan pilihan</p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
                <p class="text-xs font-bold">Temukan</p>
                <p class="mt-1 text-[10px] text-white/60">Topik relevan</p>
            </div>
        </div>
    </div>

    <p class="relative z-10 text-[10px] font-medium tracking-wide text-white/45">
        Pengetahuan tumbuh saat dibagikan.
    </p>
</aside>
