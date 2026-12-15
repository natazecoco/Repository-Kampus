@php
    $currentUser = auth()->user();
    $isWatermarked = $file->visibility !== 'public' && $currentUser;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $file->title }} - {{ $publication->title }} | Arkiva</title>
    <link rel="icon" type="image/png" href="{{ asset('images/gunadarma-logo.png') }}">
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        #pdf-scroll-area::-webkit-scrollbar { width: 8px; height: 8px; }
        #pdf-scroll-area::-webkit-scrollbar-track { background: transparent; }
        #pdf-scroll-area::-webkit-scrollbar-thumb { background: rgba(92, 59, 100, 0.2); border-radius: 4px; }
        #pdf-scroll-area::-webkit-scrollbar-thumb:hover { background: rgba(92, 59, 100, 0.35); }
    </style>
</head>
<body class="bg-gundar-light font-sans text-slate-800 overflow-hidden h-screen flex flex-col selection:bg-gundar-primary/30" oncontextmenu="return false;">
    
    <div id="reading-progress" aria-hidden="true" class="fixed left-0 top-0 z-50 h-1 bg-gradient-to-r from-gundar-primary to-gundar-accent transition-all duration-100" style="width: 0%;"></div>

    <header class="relative z-40 shrink-0 border-b border-white/10 bg-gundar-dark text-white shadow-lg">
        <div class="mx-auto grid max-w-screen-2xl grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2 px-3 py-3 sm:px-6 lg:flex lg:gap-6">
            <a href="{{ route('publications.show', $publication) }}" aria-label="Kembali ke publikasi" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/10 text-white/80 transition hover:bg-white/15 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gundar-accent">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
            </a>

            <div class="min-w-0">
                <h1 class="truncate text-xs font-bold tracking-wide text-white sm:text-sm" title="{{ $file->title }}">{{ $file->title }}</h1>
                <p class="mt-0.5 hidden truncate text-[10px] text-white/55 md:block">{{ $publication->title }}</p>
            </div>

            <button id="outline-toggle" type="button" aria-label="Buka daftar berkas" aria-controls="mobile-outline-layer" aria-expanded="false" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-white/10 bg-white/10 text-white/85 transition hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gundar-accent focus-visible:ring-offset-2 focus-visible:ring-offset-gundar-dark lg:hidden">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.25 6.75h12m-12 5.25h12m-12 5.25h12M3.75 6.75h.008v.008H3.75V6.75zm0 5.25h.008v.008H3.75V12zm0 5.25h.008v.008H3.75v-.008z" /></svg>
            </button>

            <div class="col-span-3 flex items-center justify-between gap-3 border-t border-white/10 pt-2.5 lg:ml-auto lg:flex-none lg:gap-4 lg:border-0 lg:pt-0">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-2 text-[11px] text-white/65">
                    <span class="hidden sm:inline">Dokumen</span>
                    <span id="page-count-label" aria-live="polite" class="font-bold text-white/90">Memuat halaman...</span>
                </div>

                <div class="inline-flex items-center rounded-xl border border-white/10 bg-white/10 p-1">
                    <button id="zoom-out" type="button" aria-label="Perkecil tampilan PDF" class="flex h-9 w-9 items-center justify-center rounded-lg text-white/80 transition hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gundar-accent">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" /></svg>
                    </button>
                    <span id="zoom-label" class="w-12 text-center text-[11px] font-bold text-white">100%</span>
                    <button id="zoom-in" type="button" aria-label="Perbesar tampilan PDF" class="flex h-9 w-9 items-center justify-center rounded-lg text-white/80 transition hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gundar-accent">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <main class="flex min-h-0 flex-1 overflow-hidden">
        <nav aria-label="Daftar berkas publikasi" class="relative z-10 hidden w-72 shrink-0 flex-col border-r border-gundar-primary/10 bg-white shadow-[4px_0_24px_rgba(43,37,45,0.03)] lg:flex">
            <div class="border-b border-slate-100 bg-gundar-light/70 p-5">
                <p class="mb-1 text-[9px] font-black uppercase tracking-[0.2em] text-gundar-primary">Arkiva</p>
                <h2 class="text-sm font-black text-gundar-dark">Daftar berkas</h2>
            </div>
            <div class="flex-1 space-y-1 overflow-y-auto p-3 no-scrollbar">
                @foreach($files as $documentFile)
                    <a href="{{ route('publications.viewer', ['publication' => $publication, 'file' => $documentFile]) }}" 
                       @if($documentFile->is($file)) aria-current="page" @endif
                       class="block rounded-xl border px-3.5 py-3 text-sm font-semibold transition {{ $documentFile->is($file) ? 'border-gundar-primary/15 bg-gundar-primary/5 text-gundar-primary' : 'border-transparent text-slate-600 hover:border-slate-100 hover:bg-gundar-light/70 hover:text-gundar-dark' }}">
                        <div class="flex items-start gap-3">
                            <svg class="h-4 w-4 mt-0.5 shrink-0 {{ $documentFile->is($file) ? 'text-gundar-primary' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span class="leading-snug">{{ $documentFile->title }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </nav>

        <!-- KANVAS RENDER PDF -->
        <div id="pdf-scroll-area" class="relative flex min-w-0 flex-1 flex-col items-center overflow-auto bg-[#f0ece5] p-4 sm:p-8">
            
            <div id="pdf-loader" role="status" class="my-auto flex flex-col items-center justify-center py-12 text-slate-500">
                <div class="mb-3 h-9 w-9 animate-spin rounded-full border-[3px] border-gundar-primary/25 border-t-gundar-primary"></div>
                <p class="text-xs font-bold tracking-wide">Menyiapkan ruang baca...</p>
            </div>

            <div id="pdf-pages-container" class="flex w-full flex-col items-center gap-8 pb-12"></div>
            
        </div>
    </main>

    <div id="mobile-outline-layer" class="fixed inset-0 z-50 hidden lg:hidden" aria-hidden="true">
        <button id="close-mobile-outline-backdrop" type="button" aria-label="Tutup daftar berkas" class="absolute inset-0 bg-gundar-dark/55"></button>
        <aside id="mobile-outline-panel" role="dialog" aria-modal="true" aria-labelledby="mobile-outline-heading" class="relative flex h-full w-80 max-w-[85vw] flex-col border-r border-gundar-primary/10 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 bg-gundar-light/70 p-5">
                <div>
                    <p class="mb-1 text-[9px] font-black uppercase tracking-[0.2em] text-gundar-primary">Arkiva</p>
                    <h2 id="mobile-outline-heading" class="text-sm font-black text-gundar-dark">Daftar berkas</h2>
                </div>
                <button id="close-mobile-outline" type="button" aria-label="Tutup daftar berkas" class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-white hover:text-gundar-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gundar-primary">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <nav aria-label="Daftar berkas publikasi" class="flex-1 space-y-1 overflow-y-auto p-3">
                @foreach($files as $documentFile)
                    <a href="{{ route('publications.viewer', ['publication' => $publication, 'file' => $documentFile]) }}"
                       @if($documentFile->is($file)) aria-current="page" @endif
                       class="block rounded-xl border px-3.5 py-3 text-sm font-semibold transition {{ $documentFile->is($file) ? 'border-gundar-primary/15 bg-gundar-primary/5 text-gundar-primary' : 'border-transparent text-slate-600 hover:border-slate-100 hover:bg-gundar-light/70 hover:text-gundar-dark' }}">
                        <span class="flex items-start gap-3">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 {{ $documentFile->is($file) ? 'text-gundar-primary' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span class="leading-snug">{{ $documentFile->title }}</span>
                        </span>
                    </a>
                @endforeach
            </nav>
        </aside>
    </div>

    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        
        const url = @json(route('document.stream', $file));
        const scrollArea = document.getElementById('pdf-scroll-area');
        const pagesContainer = document.getElementById('pdf-pages-container');
        const loader = document.getElementById('pdf-loader');
        const progressBar = document.getElementById('reading-progress');
        const zoomOutButton = document.getElementById('zoom-out');
        const zoomInButton = document.getElementById('zoom-in');
        const outlineToggle = document.getElementById('outline-toggle');
        const outlineLayer = document.getElementById('mobile-outline-layer');
        const closeOutlineButton = document.getElementById('close-mobile-outline');
        const closeOutlineBackdrop = document.getElementById('close-mobile-outline-backdrop');
        
        let pdfDocument = null;
        let currentScale = 1.0;
        let pageVisibilityObserver = null;
        const pageCountLabel = document.getElementById('page-count-label');
        const isWatermarked = @json($isWatermarked);
        const userName = @json($currentUser->name ?? 'Pengguna');
        const userNpm = @json($currentUser->npm ?? 'NPM');
        const watermarkDate = @json(now()->format('d M Y'));

        function updateZoomLabel() {
            document.getElementById('zoom-label').textContent = Math.round(currentScale * 100) + '%';
            zoomOutButton.disabled = currentScale <= 0.5;
            zoomInButton.disabled = currentScale >= 3.0;
        }

        function setOutlineOpen(open) {
            outlineLayer.classList.toggle('hidden', !open);
            outlineLayer.setAttribute('aria-hidden', String(!open));
            outlineToggle.setAttribute('aria-expanded', String(open));

            if (open) {
                closeOutlineButton.focus();
            } else {
                outlineToggle.focus();
            }
        }

        outlineToggle.addEventListener('click', () => setOutlineOpen(true));
        closeOutlineButton.addEventListener('click', () => setOutlineOpen(false));
        closeOutlineBackdrop.addEventListener('click', () => setOutlineOpen(false));

        // [BARU] Logika untuk mengisi Reading Progress Bar saat digulir
        scrollArea.addEventListener('scroll', () => {
            const scrollTop = scrollArea.scrollTop;
            const scrollHeight = scrollArea.scrollHeight - scrollArea.clientHeight;
            if (scrollHeight > 0) {
                const progress = (scrollTop / scrollHeight) * 100;
                progressBar.style.width = progress + '%';
            }
        });

        async function renderAllPages() {
            if (!pdfDocument) return;
            
            loader.style.display = 'flex';
            pagesContainer.innerHTML = '';
            
            const totalPages = pdfDocument.numPages;
            pageCountLabel.textContent = `Halaman 1 dari ${totalPages}`;

            if (pageVisibilityObserver) {
                pageVisibilityObserver.disconnect();
            }
            const visiblePageRatios = new Map();
            pageVisibilityObserver = new IntersectionObserver((entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        visiblePageRatios.set(entry.target, entry.intersectionRatio);
                    } else {
                        visiblePageRatios.delete(entry.target);
                    }
                }

                let currentPage = null;
                let highestIntersectionRatio = -1;

                for (const [page, intersectionRatio] of visiblePageRatios) {
                    if (intersectionRatio > highestIntersectionRatio) {
                        currentPage = page;
                        highestIntersectionRatio = intersectionRatio;
                    }
                }

                if (currentPage) {
                    pageCountLabel.textContent = `Halaman ${currentPage.dataset.pageNumber} dari ${totalPages}`;
                }
            }, {
                root: scrollArea,
                threshold: [0, 0.1, 0.25, 0.5, 0.75, 1],
            });

            for (let num = 1; num <= totalPages; num++) {
                const page = await pdfDocument.getPage(num);
                const viewport = page.getViewport({ scale: currentScale });

                const pageWrapper = document.createElement('div');
                pageWrapper.className = 'relative flex-shrink-0 bg-white shadow-[0_10px_40px_-10px_rgba(0,0,0,0.15)] ring-1 ring-slate-900/5 overflow-hidden rounded-lg';
                pageWrapper.dataset.pageNumber = String(num);
                pageWrapper.style.width = `${viewport.width}px`;
                pageWrapper.style.height = `${viewport.height}px`;

                const canvas = document.createElement('canvas');
                canvas.className = 'block pointer-events-none';
                canvas.height = viewport.height;
                canvas.width = viewport.width;
                
                const context = canvas.getContext('2d');
                pageWrapper.appendChild(canvas);

                if (isWatermarked) {
                    const watermark = document.createElement('div');
                    watermark.className = 'pointer-events-none absolute inset-0 flex items-center justify-center overflow-hidden z-20';
                    const watermarkContent = document.createElement('div');
                    watermarkContent.className = '-rotate-[35deg] select-none text-center opacity-20 mix-blend-multiply w-full px-10';

                    const watermarkText = document.createElement('p');
                    watermarkText.className = 'text-4xl sm:text-5xl font-black tracking-widest text-slate-600 uppercase leading-tight';
                    watermarkText.textContent = userName;

                    const lineBreak = document.createElement('br');
                    const watermarkDetails = document.createElement('span');
                    watermarkDetails.className = 'text-xl sm:text-2xl text-slate-600 font-bold';
                    watermarkDetails.textContent = `${userNpm} • ${watermarkDate}`;

                    watermarkText.append(lineBreak, watermarkDetails);
                    watermarkContent.appendChild(watermarkText);
                    watermark.appendChild(watermarkContent);
                    pageWrapper.appendChild(watermark);
                }

                pagesContainer.appendChild(pageWrapper);
                pageVisibilityObserver.observe(pageWrapper);
                await page.render({ canvasContext: context, viewport }).promise;
            }

            loader.style.display = 'none';
        }

        zoomInButton.addEventListener('click', () => {
            if (currentScale < 3.0) {
                currentScale = Math.min(3.0, Number((currentScale + 0.25).toFixed(2)));
                updateZoomLabel();
                renderAllPages().then(() => { scrollArea.scrollTop = 0; });
            }
        });

        zoomOutButton.addEventListener('click', () => {
            if (currentScale > 0.5) {
                currentScale = Math.max(0.5, Number((currentScale - 0.25).toFixed(2)));
                updateZoomLabel();
                renderAllPages().then(() => { scrollArea.scrollTop = 0; });
            }
        });

        pdfjsLib.getDocument({ url, disableAutoFetch: true, disableStream: true }).promise
            .then(async (pdf) => {
                pdfDocument = pdf;
                const firstPage = await pdf.getPage(1);
                const styles = getComputedStyle(scrollArea);
                const horizontalPadding = parseFloat(styles.paddingLeft) + parseFloat(styles.paddingRight);
                const availableWidth = scrollArea.clientWidth - horizontalPadding;
                currentScale = Math.min(1.5, Math.max(0.5, availableWidth / firstPage.getViewport({ scale: 1 }).width));
                updateZoomLabel();
                await renderAllPages();
            })
            .catch(() => {
                loader.style.display = 'none';
                alert('Gagal memuat dokumen. Periksa akses atau ketersediaan berkas.');
            });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !outlineLayer.classList.contains('hidden')) {
                setOutlineOpen(false);
                return;
            }

            if ((event.ctrlKey || event.metaKey) && ['s', 'p'].includes(event.key.toLowerCase())) {
                event.preventDefault();
            }
        });
    </script>
</body>
</html>
