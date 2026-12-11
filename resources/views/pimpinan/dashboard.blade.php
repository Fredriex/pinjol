<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ __('Dashboard Executive & Analitik Smart University') }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Ringkasan tingkat utilisasi fasilitas, kondisi fisik aset, dan kepatuhan peminjaman kampus.
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/60">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Data Real-Time • {{ now()->format('d M Y') }}
                </span>

                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm transition print:hidden">
                    <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                    </svg>
                    Cetak Laporan
                </button>
            </div>
        </div>
    </x-slot>

    @php
        $koleksiAset = collect($utilisasiAset ?? []);
        $koleksiPelanggaran = collect($daftarPelanggaran ?? []);

        // 1. Data Grafik Top 8 Utilisasi Aset
        $topAset = $koleksiAset->sortByDesc('peminjaman_count')->take(8)->values();
        $chartTopLabels = $topAset->map(fn ($a) => \Illuminate\Support\Str::limit($a->nama_aset, 24))->values();
        $chartTopCodes  = $topAset->pluck('kode_aset')->values();
        $chartTopValues = $topAset->pluck('peminjaman_count')->map(fn ($v) => (int) $v)->values();
        $maxPemakaian   = max(1, (int) $koleksiAset->max('peminjaman_count'));

        // 2. Data Grafik Kondisi Fisik Aset
        $jumlahBaik        = $koleksiAset->where('kondisi_saat_ini', 'Baik')->count();
        $jumlahRusakRingan = $koleksiAset->where('kondisi_saat_ini', 'Rusak Ringan')->count();
        $jumlahRusakBerat  = $koleksiAset->whereNotIn('kondisi_saat_ini', ['Baik', 'Rusak Ringan'])->count();
        $totalSampelAset   = max(1, $koleksiAset->count());
        $persenSehat       = round(($jumlahBaik / $totalSampelAset) * 100);

        // 3. Data Grafik Kategori (Fasilitas vs Barang)
        $kategoriGroup = $koleksiAset->groupBy(fn ($a) => $a->kategori ?: 'Lainnya');
        $chartKategoriLabels = $kategoriGroup->keys()->values();
        $chartKategoriJumlah = $kategoriGroup->map(fn ($items) => $items->count())->values();
        $chartKategoriPakai  = $kategoriGroup->map(fn ($items) => (int) $items->sum('peminjaman_count'))->values();

        // 4. Data Grafik Jenis Pelanggaran
        $pelanggaranGroup = $koleksiPelanggaran->groupBy(fn ($p) => $p->jenis_pelanggaran ?: 'Lainnya');
        $chartPelanggaranLabels = $pelanggaranGroup->keys()->values();
        $chartPelanggaranValues = $pelanggaranGroup->map(fn ($items) => $items->count())->values();

        // 5. Data Tren Bulanan (Opsional dari Controller, dengan fallback otomatis)
        $trenData = $trenBulanan ?? null;
    @endphp

    <div class="py-8 sm:py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- ========================================================= --}}
            {{-- FILTER LAPORAN                                            --}}
            {{-- ========================================================= --}}
            <div class="bg-white dark:bg-gray-800/95 p-4 sm:p-5 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80 print:hidden">
                <form action="{{ route('pimpinan.dashboard') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
                    <div class="sm:col-span-4">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                            Kategori Aset
                        </label>
                        <select name="kategori"
                                class="block w-full rounded-xl text-xs bg-gray-50 dark:bg-gray-900/80 text-gray-900 dark:text-gray-100 border-gray-200 dark:border-gray-700 focus:border-indigo-500 focus:ring-indigo-500/20 py-2.5 px-3">
                            <option value="">Semua Kategori</option>
                            <option value="Fasilitas" {{ request('kategori') == 'Fasilitas' ? 'selected' : '' }}>Fasilitas (Ruangan & Gedung)</option>
                            <option value="Barang" {{ request('kategori') == 'Barang' ? 'selected' : '' }}>Barang Inventaris</option>
                        </select>
                    </div>

                    <div class="sm:col-span-5">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                            Unit Organisasi / Program Studi
                        </label>
                        <input type="text" name="unit" value="{{ request('unit') }}"
                               placeholder="Contoh: S1 Sistem Informasi, BEM, UKM..."
                               class="block w-full rounded-xl text-xs bg-gray-50 dark:bg-gray-900/80 text-gray-900 dark:text-gray-100 border-gray-200 dark:border-gray-700 focus:border-indigo-500 focus:ring-indigo-500/20 py-2.5 px-3.5">
                    </div>

                    <div class="sm:col-span-3 flex items-center gap-2">
                        <button type="submit"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold py-2.5 px-4 rounded-xl shadow-sm shadow-indigo-600/20 transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z" />
                            </svg>
                            Terapkan
                        </button>
                        <a href="{{ route('pimpinan.dashboard') }}"
                           class="inline-flex items-center justify-center bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold py-2.5 px-3.5 rounded-xl transition">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            {{-- ========================================================= --}}
            {{-- KPI CARDS AGREGAT                                         --}}
            {{-- ========================================================= --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                {{-- KPI 1: Utilisasi --}}
                <div class="bg-white dark:bg-gray-800/95 p-5 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80 flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Tingkat Utilisasi Aset</span>
                            <p class="text-3xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1">{{ $persentaseUtilisasi }}%</p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-indigo-600 h-1.5 rounded-full transition-all duration-500" style="width: {{ min(100, max(0, $persentaseUtilisasi)) }}%"></div>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">Rasio aset terpakai terhadap total inventaris</p>
                    </div>
                </div>

                {{-- KPI 2: Transaksi Selesai --}}
                <div class="bg-white dark:bg-gray-800/95 p-5 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80 flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Transaksi Selesai</span>
                            <p class="text-3xl font-extrabold text-gray-900 dark:text-gray-100 mt-1">{{ $totalPeminjaman }}</p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-950/80 text-blue-600 dark:text-blue-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-3">
                        Rata-rata <strong class="text-gray-700 dark:text-gray-200">{{ $totalAsetAktif > 0 ? number_format($totalPeminjaman / $totalAsetAktif, 1) : 0 }}x</strong> pemakaian per aset
                    </p>
                </div>

                {{-- KPI 3: Pelanggaran --}}
                <div class="bg-white dark:bg-gray-800/95 p-5 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80 flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Pelanggaran</span>
                            <p class="text-3xl font-extrabold text-rose-600 dark:text-rose-400 mt-1">{{ $totalPelanggaran }} <span class="text-sm font-bold">Kasus</span></p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 dark:bg-rose-950/80 text-rose-600 dark:text-rose-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                        </div>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-3">
                        Tingkat kepatuhan:
                        <strong class="text-emerald-600 dark:text-emerald-400">
                            {{ $totalPeminjaman > 0 ? max(0, round((1 - ($totalPelanggaran / $totalPeminjaman)) * 100)) : 100 }}%
                        </strong>
                    </p>
                </div>

                {{-- KPI 4: Aset Terdaftar --}}
                <div class="bg-white dark:bg-gray-800/95 p-5 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80 flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Aset Aktif</span>
                            <p class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $totalAsetAktif }} <span class="text-sm font-bold">Unit</span></p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-950/80 text-emerald-600 dark:text-emerald-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                            </svg>
                        </div>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-3">
                        Kondisi Prima (Baik): <strong class="text-emerald-600 dark:text-emerald-400">{{ $jumlahBaik }}/{{ $koleksiAset->count() }} aset</strong>
                    </p>
                </div>
            </div>

            {{-- ========================================================= --}}
            {{-- BARIS GRAFIK 1: PERINGKAT UTILISASI & KONDISI FISIK ASET  --}}
            {{-- ========================================================= --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {{-- Grafik 1: Top Utilisasi Aset (Bar Chart) --}}
                <div class="lg:col-span-8 bg-white dark:bg-gray-800/95 p-6 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80 flex flex-col justify-between">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Analitik Permintaan Tertinggi</span>
                            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                                Top Aset & Fasilitas Paling Sering Dipinjam
                            </h3>
                        </div>
                        <span class="text-[11px] text-gray-400">Berdasarkan transaksi selesai</span>
                    </div>

                    @if($topAset->isEmpty())
                        <div class="h-72 flex items-center justify-center text-xs text-gray-400 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl">
                            Belum ada data pemakaian aset untuk ditampilkan.
                        </div>
                    @else
                        <div class="relative h-72 w-full">
                            <canvas id="chartTopUtilisasi"></canvas>
                        </div>
                    @endif
                </div>

                {{-- Grafik 2: Distribusi Kondisi Fisik Aset (Doughnut Chart) --}}
                <div class="lg:col-span-4 bg-white dark:bg-gray-800/95 p-6 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80 flex flex-col justify-between">
                    <div class="mb-4">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Kesehatan Inventaris</span>
                        <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                            Kondisi Fisik Aset Kampus
                        </h3>
                    </div>

                    <div class="relative h-56 w-full flex items-center justify-center">
                        <canvas id="chartKondisiAset"></canvas>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span class="text-2xl font-extrabold text-gray-900 dark:text-gray-100">{{ $persenSehat }}%</span>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Kondisi Baik</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-4 mt-2 border-t border-gray-100 dark:border-gray-700/70 text-center">
                        <div>
                            <span class="block text-[10px] font-semibold text-gray-400">Baik</span>
                            <span class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400">{{ $jumlahBaik }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-semibold text-gray-400">Rusak Ringan</span>
                            <span class="text-sm font-extrabold text-amber-500">{{ $jumlahRusakRingan }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-semibold text-gray-400">Rusak Berat</span>
                            <span class="text-sm font-extrabold text-rose-600 dark:text-rose-400">{{ $jumlahRusakBerat }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ========================================================= --}}
            {{-- BARIS GRAFIK 2: PERBANDINGAN KATEGORI / TREN & PELANGGARAN --}}
            {{-- ========================================================= --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Grafik 3: Tren Bulanan atau Perbandingan Kategori --}}
                <div class="bg-white dark:bg-gray-800/95 p-6 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">
                                {{ !empty($trenData) ? 'Dinamika Aktivitas Kampus' : 'Distribusi Jenis Aset' }}
                            </span>
                            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                                {{ !empty($trenData) ? 'Tren Peminjaman 6 Bulan Terakhir' : 'Perbandingan Jumlah Unit & Pemakaian per Kategori' }}
                            </h3>
                        </div>
                    </div>

                    <div class="relative h-64 w-full">
                        <canvas id="chartKategoriAtauTren"></canvas>
                    </div>
                </div>

                {{-- Grafik 4: Analisis Pelanggaran per Jenis Kasus --}}
                <div class="bg-white dark:bg-gray-800/95 p-6 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Evaluasi Kedisiplinan</span>
                            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                                Sebaran Kasus Pelanggaran Peminjam
                            </h3>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 dark:bg-rose-950/70 text-rose-600 dark:text-rose-400">
                            {{ $koleksiPelanggaran->count() }} Tercatat
                        </span>
                    </div>

                    @if($koleksiPelanggaran->isEmpty())
                        <div class="h-64 flex flex-col items-center justify-center text-center border border-dashed border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/30 dark:bg-emerald-950/20 rounded-xl p-4">
                            <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300">Zero Violation — Tidak Ada Pelanggaran</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Seluruh peminjaman pada filter ini berjalan sesuai aturan jadwal dan kondisi aset.</span>
                        </div>
                    @else
                        <div class="relative h-64 w-full">
                            <canvas id="chartPelanggaran"></canvas>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ========================================================= --}}
            {{-- TABEL 1: LAPORAN UTILISASI ASET KAMPUS                    --}}
            {{-- ========================================================= --}}
            <div class="bg-white dark:bg-gray-800/95 overflow-hidden shadow-sm rounded-2xl border border-gray-200/80 dark:border-gray-700/80">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="font-bold text-base text-gray-900 dark:text-gray-100">1. Laporan Frekuensi Pemakaian (Utilisasi Aset)</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Rincian intensitas penggunaan masing-masing fasilitas dan barang inventaris.</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-600 dark:text-gray-300">
                            <thead class="text-[11px] text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50/80 dark:bg-gray-900/60 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="px-4 py-3">Kode Aset</th>
                                    <th class="px-4 py-3">Nama Aset / Fasilitas</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Kondisi Terkini</th>
                                    <th class="px-4 py-3">Intensitas Pemakaian</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/70">
                                @forelse($koleksiAset as $aset)
                                    @php
                                        $barWidth = round(($aset->peminjaman_count / $maxPemakaian) * 100);
                                    @endphp
                                    <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-900/40 transition">
                                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-gray-700 dark:text-gray-300">
                                            <span class="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                                                {{ $aset->kode_aset }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 font-semibold text-gray-900 dark:text-gray-100">{{ $aset->nama_aset }}</td>
                                        <td class="px-4 py-3.5">
                                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300">
                                                {{ $aset->kategori }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            @if($aset->kondisi_saat_ini == 'Baik')
                                                <span class="inline-flex items-center gap-1 bg-emerald-100 dark:bg-emerald-950/80 text-emerald-800 dark:text-emerald-300 text-xs font-semibold px-2.5 py-0.5 rounded-full">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Baik
                                                </span>
                                            @elseif($aset->kondisi_saat_ini == 'Rusak Ringan')
                                                <span class="inline-flex items-center gap-1 bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 text-xs font-semibold px-2.5 py-0.5 rounded-full">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Rusak Ringan
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 bg-rose-100 dark:bg-rose-950/80 text-rose-800 dark:text-rose-300 text-xs font-semibold px-2.5 py-0.5 rounded-full">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Rusak Berat
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <div class="w-24 bg-gray-100 dark:bg-gray-700 rounded-full h-2 overflow-hidden">
                                                    <div class="bg-indigo-600 dark:bg-indigo-500 h-2 rounded-full" style="width: {{ $barWidth }}%"></div>
                                                </div>
                                                <span class="font-bold text-xs text-indigo-600 dark:text-indigo-400 whitespace-nowrap">
                                                    {{ $aset->peminjaman_count }} kali
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-xs text-gray-400">Tidak ada data aset sesuai filter yang dipilih.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ========================================================= --}}
            {{-- TABEL 2: LAPORAN RIWAYAT PELANGGARAN PEMINJAM             --}}
            {{-- ========================================================= --}}
            <div class="bg-white dark:bg-gray-800/95 overflow-hidden shadow-sm rounded-2xl border border-gray-200/80 dark:border-gray-700/80">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="font-bold text-base text-rose-700 dark:text-rose-400">2. Laporan Rekam Jejak Pelanggaran Peminjam</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Daftar keterlambatan pengembalian, kerusakan aset, dan status tindak lanjut sanksi.</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-600 dark:text-gray-300">
                            <thead class="text-[11px] text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50/80 dark:bg-gray-900/60 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="px-4 py-3">Peminjam</th>
                                    <th class="px-4 py-3">Aset Terkait</th>
                                    <th class="px-4 py-3">Jenis Pelanggaran</th>
                                    <th class="px-4 py-3">Rincian Keterangan</th>
                                    <th class="px-4 py-3">Status Sinkronisasi Keuangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/70">
                                @forelse($koleksiPelanggaran as $p)
                                    <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-900/40 transition">
                                        <td class="px-4 py-3.5 font-medium text-gray-900 dark:text-gray-100">
                                            {{ $p->user->nama_lengkap ?? '-' }}
                                            <span class="block text-[11px] text-gray-400 mt-0.5">
                                                NIM/NIP: {{ $p->user->identitas ?? '-' }} • {{ $p->user->unit_organisasi ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 font-medium text-gray-800 dark:text-gray-200">
                                            {{ $p->peminjaman->aset->nama_aset ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 dark:bg-rose-950/70 text-rose-600 dark:text-rose-400 border border-rose-200/70 dark:border-rose-800/60">
                                                {{ $p->jenis_pelanggaran }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs leading-relaxed">{{ $p->keterangan }}</td>
                                        <td class="px-4 py-3.5">
                                            <span class="bg-blue-50 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 border border-blue-200/70 dark:border-blue-800/60 text-xs font-semibold px-2.5 py-1 rounded-lg">
                                                {{ $p->status_keuangan }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-xs text-gray-400">Belum ada catatan pelanggaran.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Chart.js v4 CDN & Inisialisasi Grafik --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Chart === 'undefined') return;

            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#9ca3af' : '#6b7280';
            const gridColor = isDark ? 'rgba(55, 65, 81, 0.45)' : 'rgba(229, 231, 235, 0.8)';

            Chart.defaults.font.family = "'Figtree', 'Inter', system-ui, sans-serif";
            Chart.defaults.color = textColor;

            // 1. Grafik Bar: Top Utilisasi Aset
            const elTop = document.getElementById('chartTopUtilisasi');
            if (elTop) {
                const topLabels = @json($chartTopLabels);
                const topCodes  = @json($chartTopCodes);
                const topValues = @json($chartTopValues);

                new Chart(elTop, {
                    type: 'bar',
                    data: {
                        labels: topLabels,
                        datasets: [{
                            label: 'Total Pemakaian',
                            data: topValues,
                            backgroundColor: 'rgba(79, 70, 229, 0.85)',
                            hoverBackgroundColor: 'rgba(67, 56, 202, 1)',
                            borderRadius: 8,
                            borderSkipped: false,
                            maxBarThickness: 36,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: isDark ? '#111827' : '#1f2937',
                                padding: 10,
                                cornerRadius: 10,
                                callbacks: {
                                    title: (items) => {
                                        const idx = items[0].dataIndex;
                                        return `${topLabels[idx]} (${topCodes[idx]})`;
                                    },
                                    label: (ctx) => ` Dipinjam: ${ctx.parsed.y} kali`
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { font: { size: 11 } }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, font: { size: 11 } },
                                grid: { color: gridColor }
                            }
                        }
                    }
                });
            }

            // 2. Grafik Doughnut: Kondisi Fisik Aset
            const elKondisi = document.getElementById('chartKondisiAset');
            if (elKondisi) {
                new Chart(elKondisi, {
                    type: 'doughnut',
                    data: {
                        labels: ['Baik', 'Rusak Ringan', 'Rusak Berat'],
                        datasets: [{
                            data: [{{ $jumlahBaik }}, {{ $jumlahRusakRingan }}, {{ $jumlahRusakBerat }}],
                            backgroundColor: ['#10b981', '#f59e0b', '#f43f5e'],
                            borderWidth: 2,
                            borderColor: isDark ? '#1f2937' : '#ffffff',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '72%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: isDark ? '#111827' : '#1f2937',
                                padding: 10,
                                cornerRadius: 10,
                                callbacks: {
                                    label: (ctx) => ` ${ctx.label}: ${ctx.parsed} unit`
                                }
                            }
                        }
                    }
                });
            }

            // 3. Grafik Tren Bulanan (jika tersedia) atau Perbandingan Kategori
            const elKatTren = document.getElementById('chartKategoriAtauTren');
            const trenData = @json($trenData);

            if (elKatTren) {
                if (trenData && trenData.labels && trenData.labels.length > 0) {
                    new Chart(elKatTren, {
                        type: 'line',
                        data: {
                            labels: trenData.labels,
                            datasets: [
                                {
                                    label: 'Peminjaman Selesai',
                                    data: trenData.peminjaman,
                                    borderColor: '#4f46e5',
                                    backgroundColor: 'rgba(79, 70, 229, 0.14)',
                                    fill: true,
                                    tension: 0.38,
                                    pointRadius: 4,
                                    pointBackgroundColor: '#4f46e5'
                                },
                                {
                                    label: 'Kasus Pelanggaran',
                                    data: trenData.pelanggaran,
                                    borderColor: '#f43f5e',
                                    backgroundColor: 'rgba(244, 63, 94, 0.10)',
                                    fill: true,
                                    tension: 0.38,
                                    pointRadius: 4,
                                    pointBackgroundColor: '#f43f5e'
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                            },
                            scales: {
                                x: { grid: { display: false } },
                                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor } }
                            }
                        }
                    });
                } else {
                    new Chart(elKatTren, {
                        type: 'bar',
                        data: {
                            labels: @json($chartKategoriLabels),
                            datasets: [
                                {
                                    label: 'Jumlah Aset (Unit)',
                                    data: @json($chartKategoriJumlah),
                                    backgroundColor: 'rgba(59, 130, 246, 0.85)',
                                    borderRadius: 6,
                                    maxBarThickness: 32
                                },
                                {
                                    label: 'Total Pemakaian (Kali)',
                                    data: @json($chartKategoriPakai),
                                    backgroundColor: 'rgba(99, 102, 241, 0.85)',
                                    borderRadius: 6,
                                    maxBarThickness: 32
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                            },
                            scales: {
                                x: { grid: { display: false } },
                                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor } }
                            }
                        }
                    });
                }
            }

            // 4. Grafik Horizontal Bar: Sebaran Pelanggaran
            const elPelanggaran = document.getElementById('chartPelanggaran');
            if (elPelanggaran) {
                new Chart(elPelanggaran, {
                    type: 'bar',
                    data: {
                        labels: @json($chartPelanggaranLabels),
                        datasets: [{
                            label: 'Jumlah Kasus',
                            data: @json($chartPelanggaranValues),
                            backgroundColor: ['rgba(244, 63, 94, 0.85)', 'rgba(249, 115, 22, 0.85)', 'rgba(234, 179, 8, 0.85)'],
                            borderRadius: 6,
                            maxBarThickness: 28
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor } },
                            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>