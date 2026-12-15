<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ trim($__env->yieldContent('title', 'Arkiva - Repositori Ilmiah Universitas Gunadarma')) }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/gunadarma-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- [BARU] Google Fonts: Plus Jakarta Sans untuk kesan modern dan elegan -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* Mencegah kedipan UI Alpine.js saat halaman dimuat */
        [x-cloak] { display: none !important; }

        /* [BARU] Custom Scrollbar Premium */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #fbf8f2;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-gundar-light pb-32 font-sans text-slate-800 relative selection:bg-gundar-primary selection:text-white overflow-x-hidden lg:pb-0">

    <!-- [BARU] Ambient Glow Background -->
    <!-- Elemen ini diam di tempat dan memberikan pancaran warna ungu sangat halus dari sudut kanan atas -->
    <div class="fixed inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-gundar-primary/10 via-transparent to-transparent pointer-events-none"></div>

    <!-- PANGGIL NAVBAR (PARTIALS) -->
    @include('partials.navbar')

    <!-- MAIN WRAPPER -->
    <!-- Menambahkan z-10 agar konten selalu di atas background ambient -->
    <div class="pb-8 relative z-10 lg:pt-28">
        @if(session('message'))
            <div class="mx-auto mb-6 max-w-5xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 shadow-sm">
                    {{ session('message') }}
                </div>
            </div>
        @endif
        @yield('content')
    </div>

    <!-- PANGGIL FOOTER (PARTIALS) -->
    @include('partials.footer')

</body>
</html>
