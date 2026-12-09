<x-guest-layout>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        };

        // Terapkan tema tersimpan sebelum render agar tidak berkedip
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
        @keyframes cardFloat {
            0%, 100% { transform: translateY(0px); }
            50%      { transform: translateY(-7px); }
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes shimmer {
            0%   { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }

        .anim-floaty     { animation: floaty 9s ease-in-out infinite; }
        .anim-floaty2    { animation: floaty 12s ease-in-out infinite reverse; }
        .anim-card-float { animation: cardFloat 5.5s ease-in-out infinite; }
        .anim-fade-up    { animation: fadeUp .65s cubic-bezier(.16, 1, .3, 1) both; }
        .anim-delay-1    { animation-delay: .12s; }
        .anim-delay-2    { animation-delay: .24s; }
        .anim-delay-3    { animation-delay: .36s; }

        .btn-shimmer {
            position: relative;
            overflow: hidden;
        }
        .btn-shimmer::after {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 50%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.22), transparent);
            transform: translateX(-100%);
        }
        .btn-shimmer:hover::after {
            animation: shimmer .85s ease-out;
        }

        /* Pola grid seragam untuk Mode Terang & Mode Gelap */
        .grid-pattern {
            background-image:
                linear-gradient(to right, rgba(79, 70, 229, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(79, 70, 229, 0.06) 1px, transparent 1px);
            background-size: 38px 38px;
        }
        .dark .grid-pattern {
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.06) 1px, transparent 1px);
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-floaty, .anim-floaty2, .anim-card-float, .anim-fade-up {
                animation: none !important;
            }
        }
    </style>

    {{-- Wrapper Full Layar dengan Latar Belakang Seragam Kiri & Kanan --}}
    <div class="fixed inset-0 z-50 overflow-y-auto
                bg-gradient-to-br from-indigo-50 via-blue-50 to-sky-100
                dark:from-slate-950 dark:via-indigo-950 dark:to-blue-900
                transition-colors duration-200">

        {{-- Dekorasi Latar Belakang Global (Pola Grid & Ambient Glow Kiri-Kanan) --}}
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div class="absolute inset-0 grid-pattern"></div>
            <div class="anim-floaty absolute -top-24 -left-24 w-96 h-96
                        rounded-full bg-blue-400/20 dark:bg-blue-500/25 blur-3xl"></div>
            <div class="anim-floaty2 absolute -bottom-32 -right-24 w-[28rem] h-[28rem]
                        rounded-full bg-indigo-400/20 dark:bg-indigo-500/30 blur-3xl"></div>
        </div>

        {{-- ================= TOMBOL GANTI TEMA (TERANG / GELAP) ================= --}}
        <button
            type="button"
            id="themeToggleBtn"
            aria-label="Ganti tema terang atau gelap"
            class="fixed top-4 right-4 sm:top-6 sm:right-6 z-50 group inline-flex items-center gap-2
                   px-3.5 py-2 rounded-full text-xs font-semibold
                   bg-white/85 dark:bg-slate-800/85
                   text-slate-700 dark:text-slate-200
                   border border-indigo-200/80 dark:border-white/15
                   shadow-lg shadow-indigo-950/5 dark:shadow-black/30 backdrop-blur-md
                   hover:scale-105 active:scale-95 transition-all duration-200"
        >
            {{-- Ikon Matahari (Mode Gelap aktif -> klik ke Terang) --}}
            <svg id="iconSun" class="hidden dark:block w-4 h-4 text-amber-400 transition-transform duration-200 group-hover:rotate-45"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="4" />
                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
            </svg>

            {{-- Ikon Bulan (Mode Terang aktif -> klik ke Gelap) --}}
            <svg id="iconMoon" class="block dark:hidden w-4 h-4 text-indigo-600 transition-transform duration-200 group-hover:-rotate-12"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
            </svg>

            <span id="themeLabel" class="hidden sm:inline">Mode Gelap</span>
        </button>

        <div class="relative min-h-full grid lg:grid-cols-2">

            {{-- ================= PANEL KIRI (Branding & Simulasi SmartScheduling) ================= --}}
            <aside class="relative hidden lg:flex flex-col justify-between
                          p-10 xl:p-14
                          text-slate-900 dark:text-white
                          border-r border-indigo-200/50 dark:border-white/10
                          transition-colors duration-200">

                {{-- Brand Logo --}}
                <div class="relative flex items-center gap-3 anim-fade-up">
                    <div class="flex items-center justify-center w-11 h-11 rounded-xl
                                bg-white/85 dark:bg-white/10
                                border border-indigo-200/80 dark:border-white/20
                                backdrop-blur-md shadow-md dark:shadow-lg transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-indigo-600 dark:text-blue-200"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="17" rx="3" />
                            <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15l2 2 4-4" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-lg font-bold tracking-tight block leading-none text-slate-900 dark:text-white">
                            SmartScheduling
                        </span>
                        <span class="text-[11px] text-slate-500 dark:text-blue-200/70 tracking-wide">
                            Campus Asset & Facility System
                        </span>
                    </div>
                </div>

                {{-- Hero Copy & Animated Timeline Card --}}
                <div class="relative max-w-lg space-y-6 my-auto py-6">
                    <div class="anim-fade-up anim-delay-1">
                        <span class="inline-flex items-center gap-2 px-3 py-1 mb-4 text-xs font-semibold
                                     rounded-full bg-white/80 dark:bg-white/10
                                     border border-indigo-200/80 dark:border-white/15
                                     text-indigo-700 dark:text-blue-100 backdrop-blur-sm shadow-2xs">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500 dark:bg-emerald-400"></span>
                            </span>
                            Penjadwalan Cerdas & Anti-Bentrok
                        </span>

                        <h2 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight text-slate-900 dark:text-white">
                            Kelola peminjaman aset kampus
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-600 via-indigo-600 to-sky-600 dark:from-sky-300 dark:via-blue-200 dark:to-indigo-300">
                                otomatis & presisi.
                            </span>
                        </h2>

                        <p class="mt-3 text-sm xl:text-base leading-relaxed text-slate-600 dark:text-blue-100/75">
                            Cek ketersediaan ruangan dan inventaris secara real-time dengan deteksi tabrakan jadwal serta jeda inspeksi otomatis.
                        </p>
                    </div>

                    {{-- Kartu Simulasi Animasi Otomatis Smart Scheduling --}}
                    <div class="anim-fade-up anim-delay-2">
                        <div id="smartPreviewCard"
                             class="anim-card-float rounded-2xl
                                    bg-white/85 dark:bg-white/[0.08]
                                    border border-indigo-200/70 dark:border-white/15
                                    backdrop-blur-xl p-4 shadow-xl shadow-indigo-950/5 dark:shadow-2xl transition-colors">

                            {{-- Header Kartu + Indikator Slide --}}
                            <div class="flex items-center justify-between text-xs pb-3 border-b border-slate-200/80 dark:border-white/10">
                                <div class="flex items-center gap-2">
                                    <span id="previewDot" class="w-2.5 h-2.5 rounded-full bg-emerald-500 dark:bg-emerald-400 transition-colors duration-200"></span>
                                    <span class="font-bold text-slate-800 dark:text-white">Smart Conflict Resolver</span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span id="previewBadge"
                                          class="px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold transition-all duration-200
                                                 bg-emerald-50 dark:bg-emerald-400/20
                                                 text-emerald-700 dark:text-emerald-200
                                                 border border-emerald-200 dark:border-emerald-400/30">
                                        Slot Tersedia
                                    </span>
                                </div>
                            </div>

                            {{-- Konten Slide yang Berubah Otomatis --}}
                            <div id="previewSlideBody" class="mt-3 space-y-2.5 transition-all duration-200 ease-out opacity-100 translate-y-0">
                                <div class="flex items-center justify-between text-[11px] text-slate-700 dark:text-blue-100/80">
                                    <span id="previewAsset" class="font-medium truncate pr-2">Ruang Kelas 401 & Proyektor Epson</span>
                                    <span id="previewTime" class="font-mono font-semibold text-indigo-600 dark:text-sky-300 shrink-0">09:00 – 11:30</span>
                                </div>

                                {{-- Animated Timeline Bar --}}
                                <div class="w-full h-2 rounded-full bg-slate-200/80 dark:bg-white/10 overflow-hidden">
                                    <div id="previewBar"
                                         style="width: 68%;"
                                         class="h-full rounded-full transition-all duration-500 ease-out bg-gradient-to-r from-blue-600 via-indigo-500 to-sky-500 dark:from-sky-400 dark:via-blue-400 dark:to-indigo-400"></div>
                                </div>

                                <div class="flex items-center justify-between text-[10px] text-slate-500 dark:text-blue-200/70 pt-0.5">
                                    <span id="previewNote">Buffer Inspeksi Gudang: +30 Menit</span>
                                    <span id="previewStatus" class="text-emerald-600 dark:text-emerald-300 font-semibold transition-colors duration-200">Terverifikasi Otomatis</span>
                                </div>
                            </div>

                            {{-- Dot Pagination Interaktif --}}
                            <div class="mt-3 pt-2.5 border-t border-slate-200/60 dark:border-white/10 flex items-center justify-between">
                                <span id="previewStepLabel" class="text-[10px] font-mono text-slate-400 dark:text-blue-200/50">
                                    01 / 03 • Live Simulasi
                                </span>
                                <div class="flex items-center gap-1.5" id="previewDotsContainer">
                                    <button type="button" data-slide="0" aria-label="Slide 1"
                                            class="preview-dot h-1.5 w-5 rounded-full bg-indigo-600 dark:bg-sky-400 transition-all duration-200"></button>
                                    <button type="button" data-slide="1" aria-label="Slide 2"
                                            class="preview-dot h-1.5 w-1.5 rounded-full bg-slate-300 dark:bg-white/25 hover:bg-indigo-400 transition-all duration-200"></button>
                                    <button type="button" data-slide="2" aria-label="Slide 3"
                                            class="preview-dot h-1.5 w-1.5 rounded-full bg-slate-300 dark:bg-white/25 hover:bg-indigo-400 transition-all duration-200"></button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Keunggulan Singkat --}}
                    <div class="grid grid-cols-3 gap-3 pt-1 anim-fade-up anim-delay-3">
                        <div class="rounded-xl bg-white/75 dark:bg-white/[0.06] border border-indigo-200/60 dark:border-white/10 p-3 shadow-2xs transition-colors">
                            <p class="text-xs font-bold text-slate-800 dark:text-white">Real-Time</p>
                            <p class="text-[11px] text-slate-500 dark:text-blue-100/70 mt-0.5">Cek slot kosong instan</p>
                        </div>
                        <div class="rounded-xl bg-white/75 dark:bg-white/[0.06] border border-indigo-200/60 dark:border-white/10 p-3 shadow-2xs transition-colors">
                            <p class="text-xs font-bold text-slate-800 dark:text-white">Auto-Buffer</p>
                            <p class="text-[11px] text-slate-500 dark:text-blue-100/70 mt-0.5">Jeda persiapan aman</p>
                        </div>
                        <div class="rounded-xl bg-white/75 dark:bg-white/[0.06] border border-indigo-200/60 dark:border-white/10 p-3 shadow-2xs transition-colors">
                            <p class="text-xs font-bold text-slate-800 dark:text-white">Terintegrasi</p>
                            <p class="text-[11px] text-slate-500 dark:text-blue-100/70 mt-0.5">Admin, Petugas & User</p>
                        </div>
                    </div>
                </div>

                <p class="relative text-xs text-slate-500 dark:text-blue-100/50">
                    © {{ date('Y') }} SmartScheduling — Sistem Informasi Peminjaman Aset Kampus.
                </p>
            </aside>


            {{-- ================= PANEL KANAN (BG Identik dengan Kiri) ================= --}}
            <main class="relative flex items-center justify-center px-4 py-12 sm:px-8">

                <div class="relative w-full max-w-md anim-fade-up">

                    {{-- Header Mobile/Tablet --}}
                    <div class="lg:hidden text-center mb-7">
                        <div class="inline-flex items-center justify-center w-16 h-16
                                    rounded-2xl bg-white/85 dark:bg-white/10
                                    border border-indigo-200/80 dark:border-white/20
                                    shadow-lg backdrop-blur-md mb-4 anim-card-float">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-indigo-600 dark:text-sky-300"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <rect x="3" y="4" width="18" height="17" rx="3" />
                                <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15l2 2 4-4" />
                            </svg>
                        </div>
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">SmartScheduling</h1>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-600 dark:text-blue-100/80">
                            Masuk menggunakan akun resmi Anda untuk mengelola jadwal peminjaman.
                        </p>
                    </div>

                    {{-- Login Card --}}
                    <div class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl rounded-3xl
                                shadow-2xl shadow-indigo-950/10 dark:shadow-black/50
                                ring-1 ring-indigo-200/70 dark:ring-white/10 overflow-hidden transition-colors duration-200">

                        {{-- Garis Aksen Atas --}}
                        <div class="h-1.5 w-full bg-gradient-to-r from-blue-600 via-indigo-500 to-sky-400"></div>

                        <div class="p-6 sm:p-9">

                            <div class="mb-7">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold uppercase tracking-wider
                                             bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400 mb-3">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-pulse"></span>
                                    Portal Autentikasi
                                </span>
                                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800 dark:text-white">
                                    Selamat Datang
                                </h2>
                            </div>

                            {{-- Session Status --}}
                            <x-auth-session-status class="mb-4" :status="session('status')" />

                            {{-- Login Form --}}
                            <form method="POST" action="{{ route('login') }}" id="loginForm">
                                @csrf

                                {{-- Identitas --}}
                                <div>
                                    <x-input-label
                                        for="identitas"
                                        :value="__('Identitas (NIM / NIP)')"
                                        class="!text-xs !font-bold !uppercase !tracking-wider !text-slate-600 dark:!text-slate-300"
                                    />

                                    <div class="relative mt-2 group">
                                        <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                 class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-colors"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M4 21v-2a8 8 0 0116 0v2" />
                                            </svg>
                                        </div>

                                        <x-text-input
                                            id="identitas"
                                            class="block w-full !pl-12 !pr-4 !py-3.5
                                                   !rounded-xl !border-slate-200 dark:!border-slate-700/80
                                                   !bg-slate-50 dark:!bg-slate-800/80
                                                   !text-slate-800 dark:!text-slate-100 !text-base sm:!text-sm
                                                   placeholder:!text-slate-400 dark:placeholder:!text-slate-500
                                                   focus:!border-indigo-500 dark:focus:!border-indigo-400
                                                   focus:!bg-white dark:focus:!bg-slate-800
                                                   focus:!ring-4 focus:!ring-indigo-500/15
                                                   transition duration-200"
                                            type="text"
                                            name="identitas"
                                            :value="old('identitas')"
                                            placeholder="Masukkan NIM atau NIP"
                                            required
                                            autofocus
                                            autocomplete="username"
                                        />
                                    </div>

                                    <x-input-error :messages="$errors->get('identitas')" class="mt-2" />
                                </div>

                                {{-- Password --}}
                                <div class="mt-5">
                                    <x-input-label
                                        for="password"
                                        :value="__('Password')"
                                        class="!text-xs !font-bold !uppercase !tracking-wider !text-slate-600 dark:!text-slate-300"
                                    />

                                    <div class="relative mt-2 group">
                                        <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                 class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-colors"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                                <rect x="5" y="10" width="14" height="11" rx="2" />
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M8 10V7a4 4 0 118 0v3" />
                                            </svg>
                                        </div>

                                        <x-text-input
                                            id="password"
                                            class="block w-full !pl-12 !pr-12 !py-3.5
                                                   !rounded-xl !border-slate-200 dark:!border-slate-700/80
                                                   !bg-slate-50 dark:!bg-slate-800/80
                                                   !text-slate-800 dark:!text-slate-100 !text-base sm:!text-sm
                                                   placeholder:!text-slate-400 dark:placeholder:!text-slate-500
                                                   focus:!border-indigo-500 dark:focus:!border-indigo-400
                                                   focus:!bg-white dark:focus:!bg-slate-800
                                                   focus:!ring-4 focus:!ring-indigo-500/15
                                                   transition duration-200"
                                            type="password"
                                            name="password"
                                            placeholder="Masukkan password"
                                            required
                                            autocomplete="current-password"
                                        />

                                        {{-- Toggle Password --}}
                                        <button
                                            type="button"
                                            id="togglePassword"
                                            class="absolute inset-y-0 right-0 flex items-center px-4
                                                   text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition"
                                            aria-label="Tampilkan password"
                                            aria-pressed="false"
                                        >
                                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                        </button>
                                    </div>

                                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                                </div>

                                {{-- Remember Me & Forgot Password --}}
                                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 mt-5">
                                    <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none">
                                        <input
                                            id="remember_me"
                                            type="checkbox"
                                            name="remember"
                                            class="w-4 h-4 rounded border-slate-300 dark:border-slate-600
                                                   dark:bg-slate-800 text-indigo-600
                                                   shadow-sm focus:ring-indigo-500"
                                        >
                                        <span class="text-sm text-slate-600 dark:text-slate-400">Ingat saya</span>
                                    </label>

                                    @if (Route::has('password.request'))
                                        <a
                                            class="text-sm font-semibold text-indigo-600 dark:text-indigo-400
                                                   hover:text-indigo-800 dark:hover:text-indigo-300 hover:underline transition"
                                            href="{{ route('password.request') }}"
                                        >
                                            Lupa password?
                                        </a>
                                    @endif
                                </div>

                                {{-- Tombol Login --}}
                                <div class="mt-7">
                                    <x-primary-button
                                        id="submitLoginBtn"
                                        class="btn-shimmer w-full !justify-center !py-3.5 !rounded-xl
                                               !bg-gradient-to-r !from-blue-600 !to-indigo-600
                                               hover:!from-blue-700 hover:!to-indigo-700
                                               active:scale-[.99]
                                               focus:!ring-4 focus:!ring-indigo-500/30
                                               transition-all duration-200
                                               shadow-lg shadow-indigo-600/25"
                                    >
                                        <span id="loginBtnContent" class="flex items-center justify-center gap-2 text-sm font-bold tracking-wide">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3" />
                                            </svg>
                                            <span>{{ __('Masuk ke Sistem') }}</span>
                                        </span>
                                    </x-primary-button>
                                </div>

                            </form>
                        </div>

                        {{-- Footer Card --}}
                        <div class="px-6 sm:px-9 py-4 bg-slate-50/80 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 transition-colors">
                            <p class="flex items-center justify-center gap-1.5 text-center text-xs text-slate-500 dark:text-slate-400">
                                <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24"
                                     stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                Koneksi terenkripsi • Gunakan akun resmi kampus.
                            </p>
                        </div>
                    </div>

                    {{-- Footer Halaman Mobile/Tablet --}}
                    <div class="lg:hidden mt-6 text-center">
                        <p class="text-xs text-slate-500 dark:text-blue-100/60">
                            © {{ date('Y') }} SmartScheduling. All rights reserved.
                        </p>
                    </div>

                </div>
            </main>

        </div>
    </div>

    {{-- JavaScript: Simulasi Kartu Otomatis, Tema Terang/Gelap, Toggle Password & Loading Submit --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Animasi Rotasi Otomatis Kartu Smart Conflict Resolver (Jeda 2,6 Detik)
            const previewSlides = [
                {
                    badge: 'Slot Tersedia',
                    badgeClass: 'bg-emerald-50 dark:bg-emerald-400/20 text-emerald-700 dark:text-emerald-200 border-emerald-200 dark:border-emerald-400/30',
                    dotClass: 'bg-emerald-500 dark:bg-emerald-400',
                    asset: 'Ruang Kelas 401 & Proyektor Epson',
                    time: '09:00 – 11:30',
                    barWidth: '68%',
                    barClass: 'from-blue-600 via-indigo-500 to-sky-500 dark:from-sky-400 dark:via-blue-400 dark:to-indigo-400',
                    note: 'Buffer Inspeksi Gudang: +30 Menit',
                    status: 'Terverifikasi Otomatis',
                    statusClass: 'text-emerald-600 dark:text-emerald-300',
                    step: '01 / 03 • Deteksi Real-Time'
                },
                {
                    badge: 'Alternatif Ditemukan',
                    badgeClass: 'bg-amber-50 dark:bg-amber-400/20 text-amber-700 dark:text-amber-200 border-amber-200 dark:border-amber-400/30',
                    dotClass: 'bg-amber-500 dark:bg-amber-400',
                    asset: 'Kamera Sony Alpha A7 III',
                    time: '13:00 – 15:00',
                    barWidth: '86%',
                    barClass: 'from-amber-500 via-orange-500 to-yellow-500 dark:from-amber-400 dark:via-orange-400 dark:to-yellow-300',
                    note: 'Bentrok 12:30 • Dialihkan ke Slot Kosong',
                    status: 'Auto-Reschedule Siap',
                    statusClass: 'text-amber-600 dark:text-amber-300',
                    step: '02 / 03 • Anti-Bentrok'
                },
                {
                    badge: 'Buffer Gudang Aktif',
                    badgeClass: 'bg-sky-50 dark:bg-sky-400/20 text-sky-700 dark:text-sky-200 border-sky-200 dark:border-sky-400/30',
                    dotClass: 'bg-sky-500 dark:bg-sky-400',
                    asset: 'GOR Utama Universitas Dinamika',
                    time: '10:00 – 12:00',
                    barWidth: '54%',
                    barClass: 'from-indigo-600 via-blue-500 to-cyan-500 dark:from-indigo-400 dark:via-sky-400 dark:to-cyan-300',
                    note: 'Jeda Persiapan & Cek Fisik: 30 Menit',
                    status: 'Jadwal Terkunci Aman',
                    statusClass: 'text-sky-600 dark:text-sky-300',
                    step: '03 / 03 • Jeda Operasional'
                }
            ];

            const previewCard  = document.getElementById('smartPreviewCard');
            const slideBody    = document.getElementById('previewSlideBody');
            const elDot        = document.getElementById('previewDot');
            const elBadge      = document.getElementById('previewBadge');
            const elAsset      = document.getElementById('previewAsset');
            const elTime       = document.getElementById('previewTime');
            const elBar        = document.getElementById('previewBar');
            const elNote       = document.getElementById('previewNote');
            const elStatus     = document.getElementById('previewStatus');
            const elStepLabel  = document.getElementById('previewStepLabel');
            const dotButtons   = document.querySelectorAll('.preview-dot');

            let currentSlide = 0;
            let slideTimer   = null;

            function renderPreviewSlide(index) {
                const item = previewSlides[index];
                if (!item || !slideBody) return;

                slideBody.classList.add('opacity-0', 'translate-y-1');

                setTimeout(() => {
                    elDot.className = `w-2.5 h-2.5 rounded-full transition-colors duration-200 ${item.dotClass}`;
                    elBadge.className = `px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold border transition-all duration-200 ${item.badgeClass}`;
                    elBadge.textContent = item.badge;
                    elAsset.textContent = item.asset;
                    elTime.textContent = item.time;
                    elBar.style.width = item.barWidth;
                    elBar.className = `h-full rounded-full transition-all duration-500 ease-out bg-gradient-to-r ${item.barClass}`;
                    elNote.textContent = item.note;
                    elStatus.className = `font-semibold transition-colors duration-200 ${item.statusClass}`;
                    elStatus.textContent = item.status;
                    elStepLabel.textContent = item.step;

                    dotButtons.forEach((btn, i) => {
                        if (i === index) {
                            btn.className = 'preview-dot h-1.5 w-5 rounded-full bg-indigo-600 dark:bg-sky-400 transition-all duration-200';
                        } else {
                            btn.className = 'preview-dot h-1.5 w-1.5 rounded-full bg-slate-300 dark:bg-white/25 hover:bg-indigo-400 transition-all duration-200';
                        }
                    });

                    slideBody.classList.remove('opacity-0', 'translate-y-1');
                }, 170);
            }

            function startSlideInterval() {
                stopSlideInterval();
                slideTimer = setInterval(() => {
                    currentSlide = (currentSlide + 1) % previewSlides.length;
                    renderPreviewSlide(currentSlide);
                }, 2600);
            }

            function stopSlideInterval() {
                if (slideTimer) {
                    clearInterval(slideTimer);
                    slideTimer = null;
                }
            }

            if (previewCard && slideBody) {
                startSlideInterval();

                previewCard.addEventListener('mouseenter', stopSlideInterval);
                previewCard.addEventListener('mouseleave', startSlideInterval);

                dotButtons.forEach((btn) => {
                    btn.addEventListener('click', function () {
                        currentSlide = Number(this.dataset.slide || 0);
                        renderPreviewSlide(currentSlide);
                        startSlideInterval();
                    });
                });
            }

            // 2. Sinkronisasi Tema Terang / Gelap
            const htmlEl = document.documentElement;
            const themeBtn = document.getElementById('themeToggleBtn');
            const themeLabel = document.getElementById('themeLabel');

            function syncThemeLabel() {
                if (!themeLabel) return;
                const isDark = htmlEl.classList.contains('dark');
                themeLabel.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
            }

            syncThemeLabel();

            if (themeBtn) {
                themeBtn.addEventListener('click', function () {
                    const isDarkNow = htmlEl.classList.toggle('dark');
                    const value = isDarkNow ? 'dark' : 'light';
                    localStorage.setItem('theme', value);
                    localStorage.setItem('color-theme', value);
                    syncThemeLabel();
                });
            }

            // 3. Toggle Tampilkan / Sembunyikan Password
            const passwordInput = document.getElementById('password');
            const togglePassword = document.getElementById('togglePassword');
            const eyeIcon = document.getElementById('eyeIcon');

            if (passwordInput && togglePassword && eyeIcon) {
                togglePassword.addEventListener('click', function () {
                    const isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';

                    togglePassword.setAttribute('aria-pressed', String(isPassword));
                    togglePassword.setAttribute(
                        'aria-label',
                        isPassword ? 'Sembunyikan password' : 'Tampilkan password'
                    );

                    eyeIcon.innerHTML = isPassword
                        ? `
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9.9 5.2A10.8 10.8 0 0112 5c6 0 9.5 7 9.5 7a15 15 0 01-4 4.8M6.2 6.2C3.8 7.8 2.5 12 2.5 12s3.5 7 9.5 7c1.2 0 2.3-.3 3.3-.7" />
                        `
                        : `
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z" />
                            <circle cx="12" cy="12" r="3" />
                        `;
                });
            }

            // 4. Animasi Loading saat Tombol Login Diklik
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitLoginBtn');
            const btnContent = document.getElementById('loginBtnContent');

            if (loginForm && submitBtn && btnContent) {
                loginForm.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
                    btnContent.innerHTML = `
                        <svg class="animate-spin w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span>Memverifikasi Akun...</span>
                    `;
                });
            }
        });
    </script>
</x-guest-layout>