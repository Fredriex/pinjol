<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SmartScheduling — Portal Jadwal &amp; Peminjaman Aset Kampus</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        };

        // Terapkan tema tersimpan sebelum render agar sinkron dengan halaman login
        (function () {
            const savedTheme = localStorage.getItem('theme') || localStorage.getItem('color-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <style>
        @keyframes floaty {
            0%, 100% { transform: translateY(0px) scale(1); }
            50%      { transform: translateY(-20px) scale(1.05); }
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes shimmer {
            0%   { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }

        .anim-floaty  { animation: floaty 9s ease-in-out infinite; }
        .anim-floaty2 { animation: floaty 12s ease-in-out infinite reverse; }
        .anim-fade-up { animation: fadeUp .55s cubic-bezier(.16, 1, .3, 1) both; }
        .anim-delay-1 { animation-delay: .1s; }
        .anim-delay-2 { animation-delay: .2s; }
        .anim-delay-3 { animation-delay: .3s; }

        .btn-shimmer {
            position: relative;
            overflow: hidden;
        }
        .btn-shimmer::after {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 50%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.24), transparent);
            transform: translateX(-100%);
        }
        .btn-shimmer:hover::after {
            animation: shimmer .8s ease-out;
        }

        .grid-pattern {
            background-image:
                linear-gradient(to right, rgba(79, 70, 229, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(79, 70, 229, 0.06) 1px, transparent 1px);
            background-size: 38px 38px;
        }
        .dark .grid-pattern {
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-floaty, .anim-floaty2, .anim-fade-up {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="min-h-screen antialiased text-slate-800 dark:text-slate-100
             bg-gradient-to-br from-indigo-50 via-blue-50 to-sky-100
             dark:from-slate-950 dark:via-indigo-950 dark:to-blue-950
             transition-colors duration-200 selection:bg-indigo-500 selection:text-white">

    @php
        // Data fallback otomatis jika rute '/' belum mengirim data langsung dari database
        $daftarAset = $asets ?? collect([
            (object)[
                'kode_aset' => 'FAS-401',
                'nama_aset' => 'Ruang Kelas 401 (Kapasitas 45 Kursi)',
                'kategori' => 'Fasilitas',
                'status_jadwal' => 'Tersedia',
                'jadwal_hari_ini' => 'Kosong hingga 13:00 • Terjadwal 13:00–15:00 (+30m Buffer)',
                'kondisi' => 'Baik',
            ],
            (object)[
                'kode_aset' => 'FAS-GOR',
                'nama_aset' => 'GOR Utama Universitas Dinamika',
                'kategori' => 'Fasilitas',
                'status_jadwal' => 'Dipinjam',
                'jadwal_hari_ini' => 'Dipakai 09:00–12:00 • Buffer Inspeksi 12:00–12:30',
                'kondisi' => 'Baik',
            ],
            (object)[
                'kode_aset' => 'BRG-PRJ02',
                'nama_aset' => 'Proyektor Epson EB-X500 + Layar Tripod',
                'kategori' => 'Barang',
                'status_jadwal' => 'Tersedia',
                'jadwal_hari_ini' => 'Siap dipinjam sepanjang hari ini',
                'kondisi' => 'Baik',
            ],
            (object)[
                'kode_aset' => 'BRG-CAM01',
                'nama_aset' => 'Kamera Mirrorless Sony Alpha A7 III',
                'kategori' => 'Barang',
                'status_jadwal' => 'Buffer',
                'jadwal_hari_ini' => 'Inspeksi Gudang s/d 14:30 • Tersedia kembali 14:30',
                'kondisi' => 'Baik',
            ],
            (object)[
                'kode_aset' => 'FAS-LAB02',
                'nama_aset' => 'Laboratorium Komputer Terpadu 02',
                'kategori' => 'Fasilitas',
                'status_jadwal' => 'Tersedia',
                'jadwal_hari_ini' => 'Tersedia mulai pukul 10:30 – 17:00',
                'kondisi' => 'Baik',
            ],
            (object)[
                'kode_aset' => 'BRG-SND04',
                'nama_aset' => 'Paket Sound System Portable & 2 Mic Wireless',
                'kategori' => 'Barang',
                'status_jadwal' => 'Perbaikan',
                'jadwal_hari_ini' => 'Dalam pemeliharaan rutin petugas gudang',
                'kondisi' => 'Rusak Berat',
            ],
        ]);

        $totalAset     = $stats['total'] ?? $daftarAset->count();
        $totalTersedia = $stats['tersedia'] ?? $daftarAset->where('status_jadwal', 'Tersedia')->count();
        $totalDipinjam = $stats['dipinjam'] ?? $daftarAset->whereIn('status_jadwal', ['Dipinjam', 'Buffer'])->count();
    @endphp

    {{-- Dekorasi Latar Belakang Global --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden z-0">
        <div class="absolute inset-0 grid-pattern"></div>
        <div class="anim-floaty absolute -top-28 -left-24 w-[26rem] h-[26rem] rounded-full bg-blue-400/20 dark:bg-blue-500/20 blur-3xl"></div>
        <div class="anim-floaty2 absolute top-1/3 -right-28 w-[28rem] h-[28rem] rounded-full bg-indigo-400/20 dark:bg-indigo-500/25 blur-3xl"></div>
    </div>

    {{-- ================= NAVBAR PUBLIK ================= --}}
    <header class="sticky top-0 z-40 border-b border-indigo-200/60 dark:border-white/10
                   bg-white/75 dark:bg-slate-950/75 backdrop-blur-xl transition-colors duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-18 flex items-center justify-between gap-4">

            {{-- Brand --}}
            <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                <div class="flex items-center justify-center w-10 h-10 rounded-xl
                            bg-gradient-to-tr from-blue-600 to-indigo-600 text-white
                            shadow-md shadow-indigo-600/25 group-hover:scale-105 transition-transform">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="17" rx="3" />
                        <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 15l2 2 4-4" />
                    </svg>
                </div>
                <div>
                    <span class="text-base sm:text-lg font-extrabold tracking-tight block leading-none text-slate-900 dark:text-white">
                        SmartScheduling
                    </span>
                    <span class="text-[11px] text-slate-500 dark:text-blue-200/70 hidden sm:block">
                        Portal Informasi &amp; Ketersediaan Aset
                    </span>
                </div>
            </a>

            {{-- Menu Navigasi Tengah (Desktop) --}}
            <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600 dark:text-slate-300">
                <a href="#ringkasan" class="hover:text-indigo-600 dark:hover:text-sky-300 transition-colors">Ringkasan</a>
                <a href="#katalog-jadwal" class="hover:text-indigo-600 dark:hover:text-sky-300 transition-colors">Cek Ketersediaan</a>
                <a href="#alur-sistem" class="hover:text-indigo-600 dark:hover:text-sky-300 transition-colors">Alur Peminjaman</a>
            </nav>

            {{-- Aksi Kanan: Switch Tema & Tombol Login --}}
            <div class="flex items-center gap-2.5 sm:gap-3">
                <button
                    type="button"
                    id="themeToggleBtn"
                    aria-label="Ganti tema terang atau gelap"
                    class="group inline-flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold
                           bg-white/90 dark:bg-slate-800/90
                           text-slate-700 dark:text-slate-200
                           border border-indigo-200/80 dark:border-white/15
                           shadow-sm hover:scale-105 active:scale-95 transition-all duration-150"
                >
                    <svg class="hidden dark:block w-4 h-4 text-amber-400 group-hover:rotate-45 transition-transform"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="4" />
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                    </svg>
                    <svg class="block dark:hidden w-4 h-4 text-indigo-600 group-hover:-rotate-12 transition-transform"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <span id="themeLabel" class="hidden sm:inline">Mode Gelap</span>
                </button>

                @auth
                    <a href="{{ url('/dashboard') }}"
                       class="btn-shimmer inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white
                              bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700
                              shadow-lg shadow-indigo-600/25 transition-all">
                        <span>Dashboard Saya</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="btn-shimmer inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white
                              bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700
                              shadow-lg shadow-indigo-600/25 active:scale-[.98] transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3" />
                        </svg>
                        <span>Masuk ke Sistem</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- ================= KONTEN UTAMA PUBLIC DASHBOARD ================= --}}
    <main class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-10">

        {{-- 1. HERO & LIVE CLOCK BAR --}}
        <section id="ringkasan" class="anim-fade-up rounded-3xl bg-white/80 dark:bg-slate-900/75 backdrop-blur-xl
                                       border border-indigo-200/70 dark:border-white/10
                                       p-6 sm:p-9 shadow-xl shadow-indigo-950/5 dark:shadow-black/40">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold
                                bg-indigo-50 dark:bg-white/10 text-indigo-700 dark:text-sky-200
                                border border-indigo-200/80 dark:border-white/15 mb-4">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        Informasi Publik Real-Time • Tanpa Perlu Login untuk Melihat Jadwal
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-900 dark:text-white leading-tight">
                        Dashboard Ketersediaan Ruangan &amp;
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-600 via-indigo-600 to-sky-600 dark:from-sky-300 dark:via-blue-200 dark:to-indigo-300">
                            Inventaris Kampus.
                        </span>
                    </h1>

                    <p class="mt-3 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
                        Periksa status ruangan dan perlengkapan sebelum mengajukan peminjaman. Setiap jadwal dilengkapi validasi anti-bentrok dan jeda inspeksi gudang otomatis selama <strong>30 menit</strong>.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ route('login') }}"
                           class="btn-shimmer inline-flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-bold text-white
                                  bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700
                                  shadow-lg shadow-indigo-600/25 transition-all">
                            <span>Ajukan Peminjaman</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>

                        <a href="#katalog-jadwal"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-semibold
                                  bg-white dark:bg-slate-800/90 text-slate-700 dark:text-slate-200
                                  border border-slate-200 dark:border-slate-700
                                  hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors">
                            <span>Lihat Daftar Aset</span>
                        </a>
                    </div>
                </div>

                {{-- Panel Status Waktu & Sistem --}}
                <div class="lg:w-80 shrink-0 rounded-2xl bg-gradient-to-br from-indigo-600 to-blue-700 dark:from-indigo-900/90 dark:to-slate-900
                            text-white p-5 border border-indigo-400/30 shadow-lg">
                    <div class="flex items-center justify-between text-xs text-blue-100/80 pb-3 border-b border-white/15">
                        <span>Waktu Server Kampus</span>
                        <span class="px-2 py-0.5 rounded bg-emerald-400/20 text-emerald-200 font-mono text-[10px]">ONLINE</span>
                    </div>
                    <div class="mt-3">
                        <p id="liveClock" class="text-2xl sm:text-3xl font-mono font-extrabold tracking-tight">--:--:--</p>
                        <p id="liveDate" class="text-xs text-blue-100/80 mt-1">Memuat tanggal...</p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-white/15 flex items-center justify-between text-xs">
                        <span class="text-blue-100/80">Auto-Buffer Inspeksi:</span>
                        <span class="font-bold text-amber-300">+30 Menit / Sesi</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. KARTU RINGKASAN STATISTIK PUBLIK (4 KPI) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 anim-fade-up anim-delay-1">
            <div class="rounded-2xl bg-white/85 dark:bg-slate-900/80 backdrop-blur-xl p-5
                        border border-indigo-200/70 dark:border-white/10 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Aset Terdaftar</span>
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-slate-900 dark:text-white">{{ $totalAset }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Fasilitas ruangan &amp; barang inventaris</p>
            </div>

            <div class="rounded-2xl bg-white/85 dark:bg-slate-900/80 backdrop-blur-xl p-5
                        border border-indigo-200/70 dark:border-white/10 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Siap Dipinjam</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ $totalTersedia }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Kondisi baik &amp; slot kosong saat ini</p>
            </div>

            <div class="rounded-2xl bg-white/85 dark:bg-slate-900/80 backdrop-blur-xl p-5
                        border border-indigo-200/70 dark:border-white/10 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Aktif / Buffer</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-amber-600 dark:text-amber-400">{{ $totalDipinjam }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sedang dipakai atau jeda inspeksi</p>
            </div>

            <div class="rounded-2xl bg-white/85 dark:bg-slate-900/80 backdrop-blur-xl p-5
                        border border-indigo-200/70 dark:border-white/10 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Deteksi Bentrok</span>
                    <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-300 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-indigo-600 dark:text-sky-400">Otomatis</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Validasi jadwal &amp; rekomendasi slot</p>
            </div>
        </section>

        {{-- 3. KATALOG KETERSEDIAAN & JADWAL PUBLIK (INTERAKTIF) --}}
        <section id="katalog-jadwal" class="anim-fade-up anim-delay-2 rounded-3xl bg-white/85 dark:bg-slate-900/80 backdrop-blur-xl
                                            border border-indigo-200/70 dark:border-white/10 shadow-xl shadow-indigo-950/5 dark:shadow-black/40 overflow-hidden">

            {{-- Toolbar Filter & Pencarian --}}
            <div class="p-6 sm:p-7 border-b border-slate-200/80 dark:border-white/10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">
                        Status Ketersediaan Ruangan &amp; Inventaris
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Saring berdasarkan kategori atau cari nama aset untuk melihat jadwal hari ini.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    {{-- Filter Kategori --}}
                    <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-800/90 border border-slate-200/70 dark:border-slate-700">
                        <button type="button" data-filter="all"
                                class="filter-tab px-3 py-1.5 rounded-lg text-xs font-bold transition-all
                                       bg-white dark:bg-slate-700 text-indigo-600 dark:text-white shadow-xs">
                            Semua
                        </button>
                        <button type="button" data-filter="Fasilitas"
                                class="filter-tab px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-indigo-600 transition-all">
                            Fasilitas
                        </button>
                        <button type="button" data-filter="Barang"
                                class="filter-tab px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-indigo-600 transition-all">
                            Barang
                        </button>
                        <button type="button" data-filter="Tersedia"
                                class="filter-tab px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-emerald-600 transition-all">
                            Tersedia
                        </button>
                    </div>

                    {{-- Input Pencarian --}}
                    <div class="relative">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                        </svg>
                        <input type="text" id="publicSearchInput" placeholder="Cari ruang / alat..."
                               class="w-full sm:w-56 pl-9 pr-4 py-2 rounded-xl text-xs sm:text-sm
                                      bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700
                                      text-slate-800 dark:text-slate-100 placeholder-slate-400
                                      focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                    </div>
                </div>
            </div>

            {{-- Grid Kartu Aset --}}
            <div id="assetCardsGrid" class="p-6 sm:p-7 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($daftarAset as $aset)
                    @php
                        $status = $aset->status_jadwal ?? 'Tersedia';
                        $badgeStyle = match ($status) {
                            'Tersedia'  => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-500/30',
                            'Dipinjam'  => 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-500/30',
                            'Buffer'    => 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-500/30',
                            default     => 'bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-500/30',
                        };
                        $dotStyle = match ($status) {
                            'Tersedia'  => 'bg-emerald-500',
                            'Dipinjam'  => 'bg-amber-500',
                            'Buffer'    => 'bg-sky-500',
                            default     => 'bg-rose-500',
                        };
                    @endphp

                    <article
                        data-kategori="{{ $aset->kategori }}"
                        data-status="{{ $status }}"
                        data-search="{{ strtolower($aset->kode_aset . ' ' . $aset->nama_aset . ' ' . $aset->kategori) }}"
                        class="asset-card group rounded-2xl p-5 bg-white dark:bg-slate-800/70
                               border border-slate-200/80 dark:border-slate-700/80
                               hover:border-indigo-400 dark:hover:border-indigo-500/70
                               hover:shadow-lg hover:-translate-y-0.5 transition-all duration-150 flex flex-col justify-between"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-mono font-bold
                                             bg-slate-100 dark:bg-slate-700/80 text-slate-600 dark:text-slate-300">
                                    {{ $aset->kode_aset }}
                                </span>

                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeStyle }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dotStyle }}"></span>
                                    {{ $status === 'Buffer' ? 'Buffer Inspeksi' : $status }}
                                </span>
                            </div>

                            <h3 class="mt-3 text-base font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-sky-300 transition-colors">
                                {{ $aset->nama_aset }}
                            </h3>

                            <p class="mt-1 inline-block text-xs font-medium text-indigo-600 dark:text-indigo-400">
                                Kategori: {{ $aset->kategori }}
                            </p>

                            <div class="mt-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-100 dark:border-slate-800">
                                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Informasi Jadwal</p>
                                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                    {{ $aset->jadwal_hari_ini }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                Kondisi: <strong class="text-slate-700 dark:text-slate-200">{{ $aset->kondisi }}</strong>
                            </span>

                            @if ($status !== 'Perbaikan')
                                <a href="{{ route('login') }}"
                                   class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-sky-400 hover:underline">
                                    <span>Pinjam Sekarang</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            @else
                                <span class="text-xs font-semibold text-rose-500">Tidak Tersedia</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- State Kosong Saat Pencarian Tidak Cocok --}}
            <div id="emptyAssetState" class="hidden px-6 pb-10 text-center">
                <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">
                    Tidak ada ruangan atau inventaris yang cocok dengan pencarian Anda.
                </p>
            </div>
        </section>

        {{-- 4. ALUR PENGGUNAAN SISTEM (3 LANGKAH RINGKAS) --}}
        <section id="alur-sistem" class="anim-fade-up anim-delay-3 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-white/80 dark:bg-slate-900/75 backdrop-blur-xl p-6
                        border border-indigo-200/70 dark:border-white/10">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-600 text-white text-xs font-extrabold">1</span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">Cek Slot &amp; Login Akun</h3>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    Pantau ketersediaan aset melalui dashboard publik ini, lalu masuk menggunakan NIM atau NIP resmi Anda.
                </p>
            </div>

            <div class="rounded-2xl bg-white/80 dark:bg-slate-900/75 backdrop-blur-xl p-6
                        border border-indigo-200/70 dark:border-white/10">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-600 text-white text-xs font-extrabold">2</span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">Validasi Anti-Bentrok</h3>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    Sistem otomatis mengecek jadwal aktif serta menambahkan buffer 30 menit untuk inspeksi dan persiapan aset.
                </p>
            </div>

            <div class="rounded-2xl bg-white/80 dark:bg-slate-900/75 backdrop-blur-xl p-6
                        border border-indigo-200/70 dark:border-white/10">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-600 text-white text-xs font-extrabold">3</span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">Serah Terima &amp; Monitoring</h3>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    Petugas memverifikasi pengambilan dan pengembalian barang secara tercatat hingga status peminjaman selesai.
                </p>
            </div>
        </section>

    </main>

    {{-- ================= FOOTER ================= --}}
    <footer class="relative z-10 border-t border-indigo-200/60 dark:border-white/10
                   bg-white/60 dark:bg-slate-950/60 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400">
            <p>&copy; {{ date('Y') }} <strong>SmartScheduling</strong> — Sistem Informasi Peminjaman Aset &amp; Fasilitas Kampus.</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 dark:text-sky-400 hover:underline">Portal Login</a>
                <span>•</span>
                <span>Layanan Operasional: 07:30 – 17:00 WIB</span>
            </div>
        </div>
    </footer>

    {{-- JavaScript: Jam Live, Switch Tema, Filter Kategori & Pencarian Publik --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Jam & Tanggal Real-Time
            const clockEl = document.getElementById('liveClock');
            const dateEl  = document.getElementById('liveDate');

            function updateDateTime() {
                const now = new Date();
                if (clockEl) {
                    clockEl.textContent = now.toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    }).replace(/\./g, ':');
                }
                if (dateEl) {
                    dateEl.textContent = now.toLocaleDateString('id-ID', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                }
            }
            updateDateTime();
            setInterval(updateDateTime, 1000);

            // 2. Sinkronisasi Tema Terang / Gelap dengan Login
            const htmlEl     = document.documentElement;
            const themeBtn   = document.getElementById('themeToggleBtn');
            const themeLabel = document.getElementById('themeLabel');

            function syncThemeLabel() {
                if (!themeLabel) return;
                themeLabel.textContent = htmlEl.classList.contains('dark') ? 'Mode Terang' : 'Mode Gelap';
            }
            syncThemeLabel();

            if (themeBtn) {
                themeBtn.addEventListener('click', function () {
                    const isDark = htmlEl.classList.toggle('dark');
                    const value  = isDark ? 'dark' : 'light';
                    localStorage.setItem('theme', value);
                    localStorage.setItem('color-theme', value);
                    syncThemeLabel();
                });
            }

            // 3. Filter Kategori & Pencarian Real-Time Kartu Aset
            const filterTabs  = document.querySelectorAll('.filter-tab');
            const searchInput = document.getElementById('publicSearchInput');
            const assetCards  = document.querySelectorAll('.asset-card');
            const emptyState  = document.getElementById('emptyAssetState');

            let activeFilter = 'all';

            function applyAssetFilters() {
                const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
                let visibleCount = 0;

                assetCards.forEach((card) => {
                    const kategori = card.dataset.kategori || '';
                    const status   = card.dataset.status || '';
                    const text     = card.dataset.search || '';

                    const matchCategory =
                        activeFilter === 'all' ||
                        (activeFilter === 'Tersedia' ? status === 'Tersedia' : kategori === activeFilter);

                    const matchKeyword = keyword === '' || text.includes(keyword);

                    if (matchCategory && matchKeyword) {
                        card.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        card.classList.add('hidden');
                    }
                });

                if (emptyState) {
                    emptyState.classList.toggle('hidden', visibleCount > 0);
                }
            }

            filterTabs.forEach((tab) => {
                tab.addEventListener('click', function () {
                    activeFilter = this.dataset.filter || 'all';

                    filterTabs.forEach((t) => {
                        t.className = 'filter-tab px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-indigo-600 transition-all';
                    });
                    this.className = 'filter-tab px-3 py-1.5 rounded-lg text-xs font-bold transition-all bg-white dark:bg-slate-700 text-indigo-600 dark:text-white shadow-xs';

                    applyAssetFilters();
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', applyAssetFilters);
            }
        });
    </script>
</body>
</html>
