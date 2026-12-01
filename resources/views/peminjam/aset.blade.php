<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ __('Daftar & Jadwal Ketersediaan Aset') }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Cek kondisi fisik serta daftar tanggal yang sudah terpesan sebelum mengajukan peminjaman.
                </p>
            </div>
            <a href="{{ route('peminjam.pengajuan.create') }}"
               class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm shadow-sm shadow-indigo-600/30 transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Form Pengajuan
            </a>
        </div>
    </x-slot>

    @php
        $buffer = $bufferMenit ?? 30;

        $catalogData = $asets->map(function ($aset) use ($buffer) {
            $isAktif = (int) $aset->status_aktif === 1;
            $kondisi = $aset->kondisi_saat_ini ?? 'Baik';

            $pinjamAktif = $aset->peminjaman->firstWhere('status_pengajuan', 'Dipinjam');

            $jadwals = $aset->peminjaman->map(function ($p) use ($buffer) {
                $mulai   = $p->waktu_mulai;
                $selesai = $p->waktu_selesai;
                $sameDay = $mulai && $selesai && $mulai->isSameDay($selesai);

                $isOverdue = $p->status_pengajuan === 'Dipinjam' && $selesai && $selesai->isPast();

                $statusLabel = match ($p->status_pengajuan) {
                    'Dipinjam'  => $isOverdue ? 'Dipinjam (Terlambat)' : 'Sedang Dipinjam',
                    'Disetujui' => 'Sudah Disetujui',
                    'Menunggu'  => 'Menunggu ACC',
                    default     => $p->status_pengajuan,
                };

                $estimasiSelesai = ($p->status_pengajuan === 'Dipinjam' && $isOverdue)
                    ? now()
                    : $selesai;

                return [
                    'id'          => $p->id_peminjaman,
                    'status'      => $p->status_pengajuan,
                    'statusLabel' => $statusLabel,
                    'isOverdue'   => $isOverdue,
                    'sameDay'     => $sameDay,
                    'tanggal'     => $sameDay
                        ? $mulai->format('d M Y')
                        : ($mulai ? $mulai->format('d M') : '-') . ' – ' . ($selesai ? $selesai->format('d M Y') : '-'),
                    'jam'         => $sameDay
                        ? $mulai->format('H:i') . ' – ' . $selesai->format('H:i')
                        : ($mulai ? $mulai->format('d M, H:i') : '-') . ' s/d ' . ($selesai ? $selesai->format('d M, H:i') : '-'),
                    'siapLagi'    => $estimasiSelesai ? $estimasiSelesai->copy()->addMinutes($buffer)->format('d M Y, H:i') : '-',
                ];
            })->values();

            if (!$isAktif) {
                $statusGroup     = 'tidak_tersedia';
                $statusLabel     = 'Nonaktif';
                $statusRingkasan = 'Aset sementara dinonaktifkan oleh Admin Sarpras.';
                $bisaDipinjam    = false;
                $tombolLabel     = 'Tidak Dapat Dipinjam';
                $isOverdue       = false;
            } elseif ($kondisi === 'Rusak Berat') {
                $statusGroup     = 'tidak_tersedia';
                $statusLabel     = 'Rusak Berat';
                $statusRingkasan = 'Barang dalam perbaikan dan tidak dapat dipinjam.';
                $bisaDipinjam    = false;
                $tombolLabel     = 'Tidak Dapat Dipinjam';
                $isOverdue       = false;
            } elseif ($pinjamAktif) {
                $statusGroup     = 'dipinjam';
                $statusLabel     = 'Sedang Dipinjam';
                $isOverdue       = $pinjamAktif->waktu_selesai && $pinjamAktif->waktu_selesai->isPast();
                $estimasiKembali = $isOverdue ? now() : $pinjamAktif->waktu_selesai;
                $siapPakai       = $estimasiKembali ? $estimasiKembali->copy()->addMinutes($buffer)->format('d M Y, H:i') : null;

                $statusRingkasan = $isOverdue
                    ? 'Melewati batas pengembalian (' . $pinjamAktif->waktu_selesai->format('d M Y, H:i') . '). Bisa dijadwalkan untuk hari berikutnya.'
                    : 'Sedang dipakai hingga ' . $pinjamAktif->waktu_selesai->format('d M Y, H:i') . ($siapPakai ? " (siap dipinjam lagi mulai {$siapPakai})." : '.');

                $bisaDipinjam = true;
                $tombolLabel  = 'Jadwalkan Tanggal Lain';
            } elseif ($jadwals->isNotEmpty()) {
                $statusGroup     = 'terjadwal';
                $statusLabel     = 'Tersedia (Ada Jadwal)';
                $statusRingkasan = 'Barang ada di gudang. Pilih tanggal/jam di luar ' . $jadwals->count() . ' slot terpesan di bawah.';
                $bisaDipinjam    = true;
                $tombolLabel     = 'Ajukan di Slot Kosong';
                $isOverdue       = false;
            } else {
                $statusGroup     = 'kosong';
                $statusLabel     = 'Tersedia Penuh';
                $statusRingkasan = 'Belum ada jadwal terpesan. Bebas diajukan untuk tanggal & jam kapan saja.';
                $bisaDipinjam    = true;
                $tombolLabel     = 'Ajukan Peminjaman';
                $isOverdue       = false;
            }

            $kondisiInfo = match ($kondisi) {
                'Baik'         => 'Normal, seluruh fungsi berjalan baik.',
                'Rusak Ringan' => 'Ada cacat/goresan minor, tetap layak pakai.',
                'Rusak Berat'  => 'Kerusakan fungsi / komponen.',
                default        => 'Sesuai catatan inventaris.',
            };

            return [
                'id'              => $aset->id_aset,
                'kode'            => $aset->kode_aset,
                'nama'            => $aset->nama_aset,
                'kategori'        => $aset->kategori ?: 'Umum',
                'kondisi'         => $kondisi,
                'kondisiInfo'     => $kondisiInfo,
                'statusGroup'     => $statusGroup,
                'statusLabel'     => $statusLabel,
                'statusRingkasan' => $statusRingkasan,
                'bisaDipinjam'    => $bisaDipinjam,
                'tombolLabel'     => $tombolLabel,
                'isOverdue'       => $isOverdue,
                'jadwals'         => $jadwals,
                'ajukanUrl'       => route('peminjam.pengajuan.create', ['id_aset' => $aset->id_aset]),
            ];
        })->values();
    @endphp

    <div class="py-8 sm:py-10" x-data="katalogAset(@js($catalogData))">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Info Jeda Gudang --}}
            <div class="rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-900/60 px-4 py-3.5 flex items-start gap-3">
                <svg class="h-5 w-5 text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                </svg>
                <p class="text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                    Aset yang memiliki jadwal terpesan atau sedang dipinjam <strong class="text-indigo-700 dark:text-indigo-300">tetap dapat Anda ajukan</strong> selama waktu peminjaman Anda tidak bertabrakan dengan daftar tanggal di bawah (termasuk jeda inspeksi gudang <strong class="text-indigo-700 dark:text-indigo-300">{{ $buffer }} menit</strong>).
                </p>
            </div>

            {{-- Kartu Ringkasan Status (Filter Cepat) --}}
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
                <button type="button"
                        @click="statusFilter = 'semua'"
                        :class="statusFilter === 'semua' ? 'ring-2 ring-indigo-500 border-indigo-500' : 'border-gray-100 dark:border-gray-700'"
                        class="text-left bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border flex items-center gap-3 transition">
                    <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300 font-extrabold text-sm">
                        ALL
                    </div>
                    <div>
                        <p class="text-xl font-extrabold leading-none text-gray-900 dark:text-gray-100" x-text="asets.length"></p>
                        <p class="mt-1 text-[11px] font-medium text-gray-500 dark:text-gray-400">Semua Aset</p>
                    </div>
                </button>

                <button type="button"
                        @click="statusFilter = 'kosong'"
                        :class="statusFilter === 'kosong' ? 'ring-2 ring-emerald-500 border-emerald-500' : 'border-gray-100 dark:border-gray-700'"
                        class="text-left bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border flex items-center gap-3 transition">
                    <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xl font-extrabold leading-none text-emerald-600 dark:text-emerald-400" x-text="countByStatus('kosong')"></p>
                        <p class="mt-1 text-[11px] font-medium text-gray-500 dark:text-gray-400">Tersedia Penuh</p>
                    </div>
                </button>

                <button type="button"
                        @click="statusFilter = 'terjadwal'"
                        :class="statusFilter === 'terjadwal' ? 'ring-2 ring-amber-500 border-amber-500' : 'border-gray-100 dark:border-gray-700'"
                        class="text-left bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border flex items-center gap-3 transition">
                    <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xl font-extrabold leading-none text-amber-600 dark:text-amber-400" x-text="countByStatus('terjadwal')"></p>
                        <p class="mt-1 text-[11px] font-medium text-gray-500 dark:text-gray-400">Ada Jadwal</p>
                    </div>
                </button>

                <button type="button"
                        @click="statusFilter = 'dipinjam'"
                        :class="statusFilter === 'dipinjam' ? 'ring-2 ring-blue-500 border-blue-500' : 'border-gray-100 dark:border-gray-700'"
                        class="text-left bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border flex items-center gap-3 transition">
                    <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xl font-extrabold leading-none text-blue-600 dark:text-blue-400" x-text="countByStatus('dipinjam')"></p>
                        <p class="mt-1 text-[11px] font-medium text-gray-500 dark:text-gray-400">Sedang Dipinjam</p>
                    </div>
                </button>

                <button type="button"
                        @click="statusFilter = 'tidak_tersedia'"
                        :class="statusFilter === 'tidak_tersedia' ? 'ring-2 ring-rose-500 border-rose-500' : 'border-gray-100 dark:border-gray-700'"
                        class="col-span-2 lg:col-span-1 text-left bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border flex items-center gap-3 transition">
                    <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xl font-extrabold leading-none text-rose-600 dark:text-rose-400" x-text="countByStatus('tidak_tersedia')"></p>
                        <p class="mt-1 text-[11px] font-medium text-gray-500 dark:text-gray-400">Rusak / Nonaktif</p>
                    </div>
                </button>
            </div>

            {{-- Toolbar Pencarian, Filter & Mode Tampilan --}}
            <div class="bg-white dark:bg-gray-800 p-4 sm:p-5 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 space-y-3.5">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-1">
                        <svg class="h-4 w-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <input type="text"
                               x-model="search"
                               placeholder="Cari nama aset, kode inventaris, atau tanggal terpesan (misal: 02 Des)..."
                               class="block w-full rounded-xl text-sm bg-gray-50 dark:bg-gray-900/80 text-gray-900 dark:text-gray-100 placeholder-gray-400 border-gray-200 dark:border-gray-700 focus:border-indigo-500 focus:ring-indigo-500/20 py-2.5 pl-10 pr-4">
                    </div>

                    <select x-model="kategoriFilter"
                            class="rounded-xl text-sm bg-gray-50 dark:bg-gray-900/80 text-gray-800 dark:text-gray-200 border-gray-200 dark:border-gray-700 focus:border-indigo-500 focus:ring-indigo-500/20 py-2.5 px-3.5 cursor-pointer">
                        <template x-for="kat in kategoris" :key="kat">
                            <option :value="kat" x-text="kat === 'Semua' ? 'Semua Kategori' : 'Kategori: ' + kat"></option>
                        </template>
                    </select>

                    {{-- Toggle Mode Kartu / Tabel --}}
                    <div class="inline-flex rounded-xl bg-gray-100 dark:bg-gray-900 p-1 border border-gray-200 dark:border-gray-700 self-start">
                        <button type="button"
                                @click="viewMode = 'grid'"
                                :class="viewMode === 'grid' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-xs' : 'text-gray-500 dark:text-gray-400'"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                            </svg>
                            Kartu
                        </button>
                        <button type="button"
                                @click="viewMode = 'table'"
                                :class="viewMode === 'table' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-xs' : 'text-gray-500 dark:text-gray-400'"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
                            </svg>
                            Tabel
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 pt-1 border-t border-gray-100 dark:border-gray-700/60">
                    <span>Menampilkan <strong class="text-gray-800 dark:text-gray-200" x-text="filteredAsets.length"></strong> dari <span x-text="asets.length"></span> aset</span>
                    <button type="button"
                            x-show="search || statusFilter !== 'semua' || kategoriFilter !== 'Semua'"
                            @click="search = ''; statusFilter = 'semua'; kategoriFilter = 'Semua'"
                            class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                        Reset Filter
                    </button>
                </div>
            </div>

            {{-- ========================================================= --}}
            {{-- MODE 1: TAMPILAN KARTU ASET + DAFTAR TANGGAL TERPESAN     --}}
            {{-- ========================================================= --}}
            <div x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <template x-for="aset in filteredAsets" :key="aset.id">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden">

                        <div class="p-5 space-y-4">
                            {{-- Header Kartu: Kode & Status Utama --}}
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-gray-100 dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200/80 dark:border-gray-700"
                                      x-text="aset.kode"></span>

                                <template x-if="aset.statusGroup === 'kosong'">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                        <span x-text="aset.statusLabel"></span>
                                    </span>
                                </template>

                                <template x-if="aset.statusGroup === 'terjadwal'">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300">
                                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                                        <span x-text="aset.statusLabel"></span>
                                    </span>
                                </template>

                                <template x-if="aset.statusGroup === 'dipinjam'">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-300">
                                        <span class="h-2 w-2 rounded-full bg-blue-500 animate-pulse"></span>
                                        <span x-text="aset.statusLabel"></span>
                                    </span>
                                </template>

                                <template x-if="aset.statusGroup === 'tidak_tersedia'">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-500/10 dark:text-rose-300">
                                        <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                                        <span x-text="aset.statusLabel"></span>
                                    </span>
                                </template>
                            </div>

                            {{-- Judul, Kategori & Kondisi Fisik --}}
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400"
                                          x-text="aset.kategori"></span>
                                    <span class="text-[11px] font-semibold"
                                          :class="{
                                              'text-emerald-600 dark:text-emerald-400': aset.kondisi === 'Baik',
                                              'text-amber-600 dark:text-amber-400': aset.kondisi === 'Rusak Ringan',
                                              'text-rose-600 dark:text-rose-400': aset.kondisi === 'Rusak Berat'
                                          }"
                                          x-text="'Kondisi: ' + aset.kondisi"></span>
                                </div>
                                <h3 class="text-base font-extrabold text-gray-900 dark:text-gray-100 mt-1 leading-snug"
                                    x-text="aset.nama"></h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5" x-text="aset.kondisiInfo"></p>
                            </div>

                            {{-- Ringkasan Ketersediaan --}}
                            <div class="rounded-xl p-3 text-xs leading-relaxed border"
                                 :class="{
                                     'bg-emerald-50/70 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-200 border-emerald-100 dark:border-emerald-900/50': aset.statusGroup === 'kosong',
                                     'bg-amber-50/70 dark:bg-amber-950/30 text-amber-800 dark:text-amber-200 border-amber-200/70 dark:border-amber-900/50': aset.statusGroup === 'terjadwal',
                                     'bg-blue-50/70 dark:bg-blue-950/30 text-blue-800 dark:text-blue-200 border-blue-100 dark:border-blue-900/50': aset.statusGroup === 'dipinjam' && !aset.isOverdue,
                                     'bg-rose-50/80 dark:bg-rose-950/30 text-rose-800 dark:text-rose-200 border-rose-200/70 dark:border-rose-900/50': aset.statusGroup === 'tidak_tersedia' || aset.isOverdue
                                 }">
                                <p class="font-medium" x-text="aset.statusRingkasan"></p>
                            </div>

                            {{-- DAFTAR TANGGAL & JAM TERPESAN --}}
                            <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                        <svg class="h-3.5 w-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                        </svg>
                                        Daftar Tanggal Terpesan
                                    </span>
                                    <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400"
                                          x-text="aset.jadwals.length + ' slot'"></span>
                                </div>

                                <template x-if="aset.jadwals.length === 0">
                                    <div class="rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-dashed border-gray-200 dark:border-gray-700 px-3 py-2.5 text-[11px] text-gray-500 dark:text-gray-400 text-center">
                                        Tidak ada jadwal terpesan — semua tanggal kosong.
                                    </div>
                                </template>

                                <div x-show="aset.jadwals.length > 0" class="space-y-2">
                                    <template x-for="jadwal in visibleJadwals(aset)" :key="jadwal.id">
                                        <div class="rounded-xl bg-gray-50 dark:bg-gray-900/70 border border-gray-200/80 dark:border-gray-700/80 px-3 py-2 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <p class="font-bold text-gray-800 dark:text-gray-100 truncate" x-text="jadwal.tanggal"></p>
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate" x-text="jadwal.jam"></p>
                                            </div>

                                            <span class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-bold"
                                                  :class="{
                                                      'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300': jadwal.isOverdue,
                                                      'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300': jadwal.status === 'Dipinjam' && !jadwal.isOverdue,
                                                      'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300': jadwal.status === 'Disetujui',
                                                      'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300': jadwal.status === 'Menunggu'
                                                  }"
                                                  x-text="jadwal.statusLabel"></span>
                                        </div>
                                    </template>

                                    {{-- Tombol Lihat Semua Jika Lebih Dari 3 Jadwal --}}
                                    <button type="button"
                                            x-show="aset.jadwals.length > 3"
                                            @click="toggleExpand(aset.id)"
                                            class="w-full text-center text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline pt-0.5"
                                            x-text="expandedIds[aset.id] ? 'Sembunyikan sebagian jadwal' : 'Lihat semua (' + aset.jadwals.length + ' jadwal terpesan)'">
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Footer Aksi Kartu --}}
                        <div class="px-5 py-3.5 bg-gray-50/80 dark:bg-gray-900/50 border-t border-gray-100 dark:border-gray-700/70">
                            <template x-if="aset.bisaDipinjam">
                                <a :href="aset.ajukanUrl"
                                   class="w-full inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs shadow-sm shadow-indigo-600/20 transition">
                                    <span x-text="aset.tombolLabel"></span>
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            </template>

                            <template x-if="!aset.bisaDipinjam">
                                <button type="button" disabled
                                        class="w-full inline-flex items-center justify-center gap-1.5 bg-gray-200 dark:bg-gray-800 text-gray-500 dark:text-gray-400 font-semibold py-2.5 px-4 rounded-xl text-xs cursor-not-allowed">
                                    <span x-text="aset.tombolLabel"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            {{-- ========================================================= --}}
            {{-- MODE 2: TAMPILAN TABEL + KOLOM DAFTAR TANGGAL TERPESAN    --}}
            {{-- ========================================================= --}}
            <div x-show="viewMode === 'table'" x-cloak
                 class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-2xl border border-gray-100 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40">
                            <tr>
                                <th class="px-5 py-3.5">Kode & Nama Aset</th>
                                <th class="px-5 py-3.5">Kondisi</th>
                                <th class="px-5 py-3.5">Status Saat Ini</th>
                                <th class="px-5 py-3.5">Daftar Tanggal Terpesan</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                            <template x-for="aset in filteredAsets" :key="aset.id">
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/40 transition-colors align-top">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-gray-100 dark:bg-gray-900 text-gray-700 dark:text-gray-300" x-text="aset.kode"></span>
                                            <span class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400" x-text="aset.kategori"></span>
                                        </div>
                                        <p class="font-bold text-gray-900 dark:text-gray-100 mt-1" x-text="aset.nama"></p>
                                    </td>

                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="text-xs font-bold"
                                              :class="{
                                                  'text-emerald-600 dark:text-emerald-400': aset.kondisi === 'Baik',
                                                  'text-amber-600 dark:text-amber-400': aset.kondisi === 'Rusak Ringan',
                                                  'text-rose-600 dark:text-rose-400': aset.kondisi === 'Rusak Berat'
                                              }"
                                              x-text="aset.kondisi"></span>
                                    </td>

                                    <td class="px-5 py-4 max-w-xs">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset"
                                              :class="{
                                                  'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300': aset.statusGroup === 'kosong',
                                                  'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300': aset.statusGroup === 'terjadwal',
                                                  'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-300': aset.statusGroup === 'dipinjam',
                                                  'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-500/10 dark:text-rose-300': aset.statusGroup === 'tidak_tersedia'
                                              }">
                                            <span class="h-1.5 w-1.5 rounded-full"
                                                  :class="{
                                                      'bg-emerald-500': aset.statusGroup === 'kosong',
                                                      'bg-amber-500': aset.statusGroup === 'terjadwal',
                                                      'bg-blue-500': aset.statusGroup === 'dipinjam',
                                                      'bg-rose-500': aset.statusGroup === 'tidak_tersedia'
                                                  }"></span>
                                            <span x-text="aset.statusLabel"></span>
                                        </span>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1" x-text="aset.statusRingkasan"></p>
                                    </td>

                                    <td class="px-5 py-4 min-w-[240px]">
                                        <template x-if="aset.jadwals.length === 0">
                                            <span class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">Semua tanggal kosong</span>
                                        </template>

                                        <div x-show="aset.jadwals.length > 0" class="space-y-1.5">
                                            <template x-for="jadwal in aset.jadwals" :key="jadwal.id">
                                                <div class="flex items-center justify-between gap-2 text-xs bg-gray-50 dark:bg-gray-900/60 px-2.5 py-1.5 rounded-lg border border-gray-200/70 dark:border-gray-700">
                                                    <div>
                                                        <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="jadwal.tanggal"></span>
                                                        <span class="text-[11px] text-gray-500 dark:text-gray-400 block" x-text="jadwal.jam"></span>
                                                    </div>
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                                          :class="{
                                                              'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300': jadwal.isOverdue,
                                                              'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300': jadwal.status === 'Dipinjam' && !jadwal.isOverdue,
                                                              'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300': jadwal.status === 'Disetujui',
                                                              'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300': jadwal.status === 'Menunggu'
                                                          }"
                                                          x-text="jadwal.statusLabel"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <template x-if="aset.bisaDipinjam">
                                            <a :href="aset.ajukanUrl"
                                               class="inline-flex items-center gap-1 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3 py-1.5 rounded-lg text-xs transition"
                                               x-text="aset.tombolLabel">
                                            </a>
                                        </template>
                                        <template x-if="!aset.bisaDipinjam">
                                            <span class="text-xs font-medium text-gray-400 dark:text-gray-500">Tidak tersedia</span>
                                        </template>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Empty State --}}
            <div x-show="filteredAsets.length === 0" x-cloak
                 class="bg-white dark:bg-gray-800 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 py-14 px-6 text-center">
                <p class="text-sm font-bold text-gray-700 dark:text-gray-200">Tidak ada aset yang cocok dengan filter saat ini</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Coba ubah kata kunci pencarian atau atur ulang filter status dan kategori.</p>
                <button type="button"
                        @click="search = ''; statusFilter = 'semua'; kategoriFilter = 'Semua'"
                        class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 text-xs font-bold hover:bg-indigo-100 transition">
                    Reset Filter
                </button>
            </div>

        </div>
    </div>

    <script>
        function katalogAset(asets) {
            return {
                asets: asets || [],
                search: '',
                statusFilter: 'semua',
                kategoriFilter: 'Semua',
                viewMode: 'grid',
                expandedIds: {},

                get kategoris() {
                    const unique = [...new Set(this.asets.map(a => a.kategori))];
                    return ['Semua', ...unique];
                },

                countByStatus(group) {
                    return this.asets.filter(a => a.statusGroup === group).length;
                },

                toggleExpand(id) {
                    this.expandedIds[id] = !this.expandedIds[id];
                },

                visibleJadwals(aset) {
                    if (this.expandedIds[aset.id]) {
                        return aset.jadwals;
                    }
                    return aset.jadwals.slice(0, 3);
                },

                get filteredAsets() {
                    const q = this.search.toLowerCase().trim();
                    return this.asets.filter(a => {
                        const matchJadwal = a.jadwals.some(j =>
                            j.tanggal.toLowerCase().includes(q) || j.jam.toLowerCase().includes(q)
                        );
                        const matchSearch = !q
                            || a.nama.toLowerCase().includes(q)
                            || a.kode.toLowerCase().includes(q)
                            || matchJadwal;
                        const matchStatus = this.statusFilter === 'semua' || a.statusGroup === this.statusFilter;
                        const matchKat    = this.kategoriFilter === 'Semua' || a.kategori === this.kategoriFilter;
                        return matchSearch && matchStatus && matchKat;
                    });
                }
            };
        }
    </script>
</x-app-layout>