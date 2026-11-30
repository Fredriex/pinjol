<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ __('Form Pengajuan Peminjaman') }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Pilih aset yang tersedia, tentukan jadwal peminjaman, dan jelaskan keperluan penggunaan.
                </p>
            </div>
            <a href="{{ route('peminjam.dashboard') }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 bg-white dark:bg-gray-800 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali
            </a>
        </div>
    </x-slot>

    @php
        $inputBase = 'block w-full rounded-xl text-sm bg-gray-50 dark:bg-gray-900/80 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 transition-all duration-200 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 py-2.5 px-3.5';
        $inputOk   = 'border-gray-200 dark:border-gray-700/80 focus:border-indigo-500 focus:ring-indigo-500/20';
        $inputErr  = 'border-red-400 dark:border-red-500/80 focus:border-red-500 focus:ring-red-500/20 bg-red-50/30 dark:bg-red-950/10';
        $labelCls  = 'block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5';

        $asetList = $asets->map(function ($aset) use ($asetSedangDipinjamIds) {
            return [
                'id'       => $aset->id_aset,
                'kode'     => $aset->kode_aset,
                'nama'     => $aset->nama_aset,
                'kategori' => $aset->kategori ?? 'Umum',
                'kondisi'  => $aset->kondisi_saat_ini ?? 'Baik',
                'dipinjam' => in_array($aset->id_aset, $asetSedangDipinjamIds ?? []),
            ];
        })->values();

        $minDateTime = now()->format('Y-m-d\TH:i');
    @endphp

    <div class="py-8 sm:py-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Alert Error dari Controller (Bentrok Jadwal / Akun Diblokir / Tunggakan) --}}
            @if(session('error'))
                <div class="rounded-2xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800/70 p-4 shadow-sm">
                    <div class="flex items-start gap-3">
                        <div class="shrink-0 flex h-9 w-9 items-center justify-center rounded-xl bg-red-100 dark:bg-red-900/60 text-red-600 dark:text-red-400">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="text-xs">
                            <h4 class="font-bold text-red-800 dark:text-red-300 uppercase tracking-wider">Pengajuan Tidak Dapat Diproses</h4>
                            <p class="text-red-700 dark:text-red-200 mt-0.5 leading-relaxed">{{ session('error') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Info SLA Banner --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-500/10 via-blue-500/5 to-transparent dark:from-indigo-500/15 dark:via-blue-500/10 dark:to-transparent border border-indigo-100 dark:border-indigo-900/50 p-4 sm:p-5 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-600/20">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-900 dark:text-indigo-300">
                            Jaminan Layanan Verifikasi (SLA)
                        </h4>
                        <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300 mt-0.5">
                            Pengajuan diproses Admin Sarpras maksimal <strong class="text-indigo-700 dark:text-indigo-300 font-semibold">24 Jam Kerja</strong>. Pastikan barang dikembalikan tepat waktu agar terhindar dari catatan pelanggaran.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Form Card --}}
            <div class="bg-white dark:bg-gray-800/95 rounded-2xl shadow-xl shadow-gray-200/50 dark:shadow-none border border-gray-200/80 dark:border-gray-700/80 overflow-hidden transition-colors">
                <form action="{{ route('peminjam.pengajuan.store') }}" method="POST"
                      x-data="formPeminjaman({
                          asets: @js($asetList),
                          initialId: '{{ old('id_aset', request('id_aset', '')) }}',
                          initialMulai: '{{ old('waktu_mulai', '') }}',
                          initialSelesai: '{{ old('waktu_selesai', '') }}',
                          initialCount: {{ mb_strlen(old('tujuan_penggunaan', '')) }}
                      })"
                      @submit="loading = true">
                    @csrf
                    <input type="hidden" name="id_aset" :value="selectedId">

                    {{-- ========================================================= --}}
                    {{-- SECTION 01: PILIH FASILITAS / BARANG INVENTARIS           --}}
                    {{-- ========================================================= --}}
                    <div class="p-6 sm:p-7 space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400 text-xs font-extrabold border border-indigo-100 dark:border-indigo-800/60">
                                    01
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">
                                        Pilih Fasilitas / Barang Inventaris
                                    </h3>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                        Klik salah satu kartu aset yang berstatus <span class="font-semibold text-emerald-600 dark:text-emerald-400">Tersedia</span> di bawah ini.
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 text-[11px] font-semibold">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/60">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    <span x-text="totalTersedia + ' Tersedia'"></span>
                                </span>
                                <span x-show="totalDipinjam > 0" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800/60">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                    <span x-text="totalDipinjam + ' Dipinjam'"></span>
                                </span>
                            </div>
                        </div>

                        {{-- Peringatan jika ID dari URL ternyata sedang dipinjam --}}
                        <div x-show="blockedPreselectNotice" x-cloak
                             class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/70 px-4 py-3 text-xs text-amber-800 dark:text-amber-200 flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                            </svg>
                            <span>Aset yang Anda pilih sebelumnya sedang dipinjam dan belum kembali ke gudang. Silakan pilih aset lain yang tersedia.</span>
                        </div>

                        {{-- Panel Highlight Aset Terpilih --}}
                        <template x-if="selectedAset">
                            <div class="rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/40 border-2 border-indigo-500/70 dark:border-indigo-500/60 p-4 transition-all">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-3.5">
                                        <div class="shrink-0 flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Aset Dipilih</span>
                                                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-200 border border-indigo-200/80 dark:border-indigo-800"
                                                      x-text="selectedAset.kode"></span>
                                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-100 dark:bg-indigo-900/70 text-indigo-700 dark:text-indigo-300"
                                                      x-text="selectedAset.kategori"></span>
                                            </div>
                                            <h4 class="text-base font-extrabold text-gray-900 dark:text-gray-100 mt-1" x-text="selectedAset.nama"></h4>
                                            <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5 flex items-center gap-1.5">
                                                <span>Kondisi Fisik:</span>
                                                <span class="font-bold"
                                                      :class="selectedAset.kondisi === 'Baik' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                                                      x-text="selectedAset.kondisi"></span>
                                            </p>
                                        </div>
                                    </div>

                                    <button type="button"
                                            @click="selectedId = ''"
                                            class="self-start sm:self-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-200 bg-white dark:bg-gray-900 px-3 py-1.5 rounded-lg border border-indigo-200 dark:border-indigo-800 shadow-2xs transition">
                                        Batal Pilih
                                    </button>
                                </div>
                            </div>
                        </template>

                        {{-- Toolbar Pencarian & Filter Kategori --}}
                        <div class="space-y-3">
                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <div class="relative flex-1">
                                    <svg class="h-4 w-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                    </svg>
                                    <input type="text"
                                           x-model="search"
                                           placeholder="Cari nama barang atau kode aset (misal: Proyektor, LPT-01)..."
                                           class="{{ $inputBase }} {{ $inputOk }} pl-10">
                                </div>

                                <label class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700/80 bg-gray-50 dark:bg-gray-900/80 text-xs font-semibold text-gray-700 dark:text-gray-300 cursor-pointer select-none">
                                    <input type="checkbox" x-model="onlyAvailable" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>Hanya yang tersedia</span>
                                </label>
                            </div>

                            {{-- Pills Filter Kategori --}}
                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                                <template x-for="kat in kategoris" :key="kat">
                                    <button type="button"
                                            @click="selectedKategori = kat"
                                            :class="selectedKategori === kat
                                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs'
                                                : 'bg-gray-100 dark:bg-gray-900/70 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-200/70 dark:hover:bg-gray-800'"
                                            class="px-3 py-1 rounded-lg text-xs font-semibold border whitespace-nowrap transition"
                                            x-text="kat">
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Grid Kartu Aset --}}
                        <div class="max-h-80 overflow-y-auto pr-1 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <template x-for="aset in filteredAsets" :key="aset.id">
                                <div @click="!aset.dipinjam && (selectedId = String(aset.id))"
                                     :class="{
                                         'border-indigo-600 ring-2 ring-indigo-500/20 bg-indigo-50/40 dark:bg-indigo-950/30': String(selectedId) === String(aset.id),
                                         'border-gray-200 dark:border-gray-700/80 bg-white dark:bg-gray-900/50 hover:border-indigo-400 dark:hover:border-indigo-500 cursor-pointer': !aset.dipinjam && String(selectedId) !== String(aset.id),
                                         'border-gray-200/70 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-900/30 opacity-65 cursor-not-allowed': aset.dipinjam
                                     }"
                                     class="relative rounded-xl border p-3.5 transition-all duration-150 flex flex-col justify-between gap-2.5">

                                    {{-- Baris Atas: Kode & Status Badge --}}
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200/80 dark:border-gray-700"
                                              x-text="aset.kode"></span>

                                        <template x-if="aset.dipinjam">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 dark:bg-rose-950/80 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                Sedang Dipinjam
                                            </span>
                                        </template>

                                        <template x-if="!aset.dipinjam">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                Tersedia
                                            </span>
                                        </template>
                                    </div>

                                    {{-- Baris Tengah: Nama Aset --}}
                                    <div>
                                        <h4 class="text-sm font-bold text-gray-900 dark:text-gray-100 leading-snug" x-text="aset.nama"></h4>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5" x-text="'Kategori: ' + aset.kategori"></p>
                                    </div>

                                    {{-- Baris Bawah: Kondisi Fisik & Indikator Terpilih --}}
                                    <div class="pt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-[11px]">
                                        <span class="text-gray-500 dark:text-gray-400">
                                            Kondisi:
                                            <strong :class="aset.kondisi === 'Baik' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                                                    x-text="aset.kondisi"></strong>
                                        </span>

                                        <span x-show="aset.dipinjam" class="text-[10px] font-medium text-rose-600 dark:text-rose-400">
                                            Belum kembali ke gudang
                                        </span>

                                        <span x-show="!aset.dipinjam && String(selectedId) === String(aset.id)"
                                              class="inline-flex items-center gap-1 font-bold text-indigo-600 dark:text-indigo-400">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                            </svg>
                                            Terpilih
                                        </span>
                                    </div>
                                </div>
                            </template>

                            {{-- State Kosong Saat Filter Tidak Cocok --}}
                            <div x-show="filteredAsets.length === 0" x-cloak
                                 class="col-span-full py-8 text-center rounded-xl border border-dashed border-gray-300 dark:border-gray-700 text-xs text-gray-500 dark:text-gray-400">
                                Tidak ada aset yang sesuai dengan kata kunci atau filter kategori tersebut.
                            </div>
                        </div>

                        @error('id_aset')
                            <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-red-600 dark:text-red-400">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="border-t border-gray-100 dark:border-gray-700/60"></div>

                    {{-- ========================================================= --}}
                    {{-- SECTION 02: WAKTU & DURASI PEMINJAMAN                     --}}
                    {{-- ========================================================= --}}
                    <div class="p-6 sm:p-7 space-y-4">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400 text-xs font-extrabold border border-indigo-100 dark:border-indigo-800/60">
                                02
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">
                                    Waktu & Durasi Peminjaman
                                </h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                    Tentukan tanggal dan jam pengambilan serta rencana pengembalian barang.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                            <div>
                                <label for="waktu_mulai" class="{{ $labelCls }}">Waktu Mulai Pinjam</label>
                                <input id="waktu_mulai" type="datetime-local" name="waktu_mulai"
                                       x-model="waktuMulai"
                                       min="{{ $minDateTime }}"
                                       required
                                       class="{{ $inputBase }} {{ $errors->has('waktu_mulai') ? $inputErr : $inputOk }}">
                                @error('waktu_mulai')
                                    <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="waktu_selesai" class="{{ $labelCls }}">Waktu Pengembalian</label>
                                <input id="waktu_selesai" type="datetime-local" name="waktu_selesai"
                                       x-model="waktuSelesai"
                                       :min="waktuMulai || '{{ $minDateTime }}'"
                                       required
                                       class="{{ $inputBase }} {{ $errors->has('waktu_selesai') ? $inputErr : $inputOk }}">
                                @error('waktu_selesai')
                                    <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Indikator Kalkulasi Durasi Real-time --}}
                        <div x-show="waktuMulai && waktuSelesai" x-cloak>
                            <div x-show="!isWaktuValid"
                                 class="rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 px-3.5 py-2.5 text-xs font-medium text-red-600 dark:text-red-400 flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                                </svg>
                                <span>Waktu pengembalian harus lebih akhir daripada waktu mulai peminjaman.</span>
                            </div>

                            <div x-show="isWaktuValid"
                                 class="rounded-xl bg-gray-50 dark:bg-gray-900/70 border border-gray-200/80 dark:border-gray-700/80 px-3.5 py-2.5 text-xs text-gray-700 dark:text-gray-300 flex items-center justify-between">
                                <span class="flex items-center gap-2">
                                    <svg class="h-4 w-4 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Estimasi Durasi Peminjaman:</span>
                                </span>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400" x-text="durasiText"></span>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 dark:border-gray-700/60"></div>

                    {{-- ========================================================= --}}
                    {{-- SECTION 03: TUJUAN & RINGKASAN PENGAJUAN                  --}}
                    {{-- ========================================================= --}}
                    <div class="p-6 sm:p-7 space-y-5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400 text-xs font-extrabold border border-indigo-100 dark:border-indigo-800/60">
                                    03
                                </span>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">
                                    Tujuan & Deskripsi Kegiatan
                                </h3>
                            </div>
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-400"
                                  x-text="count + ' / 255 karakter'"></span>
                        </div>

                        <div>
                            <textarea id="tujuan_penggunaan" name="tujuan_penggunaan" rows="3" maxlength="255" required
                                      x-on:input="count = $event.target.value.length"
                                      placeholder="Tuliskan alasan peminjaman secara jelas (misal: Kegiatan Seminar Himpunan / Praktikum Lab / Rapat Organisasi)..."
                                      class="{{ $inputBase }} resize-y {{ $errors->has('tujuan_penggunaan') ? $inputErr : $inputOk }}">{{ old('tujuan_penggunaan') }}</textarea>
                            <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                                * Jelaskan nama kegiatan dan lokasi penggunaan agar mempermudah verifikasi Admin.
                            </p>
                            @error('tujuan_penggunaan')
                                <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Ringkasan Singkat Sebelum Submit --}}
                        <div class="rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/80 p-4 text-xs space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 block">Ringkasan Pengajuan</span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-gray-600 dark:text-gray-300">
                                    Barang:
                                    <strong class="text-gray-900 dark:text-gray-100"
                                            x-text="selectedAset ? '[' + selectedAset.kode + '] ' + selectedAset.nama : 'Belum dipilih'"></strong>
                                </span>
                                <span class="text-gray-600 dark:text-gray-300" x-show="isWaktuValid">
                                    Durasi: <strong class="text-indigo-600 dark:text-indigo-400" x-text="durasiText"></strong>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Action Footer --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 px-6 py-4 bg-gray-50/80 dark:bg-gray-900/60 border-t border-gray-100 dark:border-gray-700/80">
                        <a href="{{ route('peminjam.dashboard') }}"
                           class="inline-flex items-center justify-center gap-1.5 text-sm font-semibold text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 transition py-2 px-3 rounded-lg">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Batal
                        </a>

                        <button type="submit"
                                :disabled="loading || !selectedId || (waktuMulai && waktuSelesai && !isWaktuValid)"
                                class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold py-2.5 px-6 rounded-xl text-sm shadow-md shadow-indigo-600/25 transition-all duration-200 active:scale-[0.99] focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800">
                            <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span x-text="loading ? 'Memproses Pengajuan...' : (!selectedId ? 'Pilih Aset Terlebih Dahulu' : 'Kirim Pengajuan Peminjaman')">
                                Kirim Pengajuan Peminjaman
                            </span>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

    <script>
        function formPeminjaman({ asets, initialId, initialMulai, initialSelesai, initialCount }) {
            return {
                asets: asets || [],
                selectedId: initialId || '',
                search: '',
                selectedKategori: 'Semua',
                onlyAvailable: false,
                waktuMulai: initialMulai || '',
                waktuSelesai: initialSelesai || '',
                count: initialCount || 0,
                loading: false,
                blockedPreselectNotice: false,

                init() {
                    if (this.selectedId) {
                        const found = this.asets.find(a => String(a.id) === String(this.selectedId));
                        if (!found || found.dipinjam) {
                            this.selectedId = '';
                            this.blockedPreselectNotice = true;
                        }
                    }
                },

                get kategoris() {
                    const unique = [...new Set(this.asets.map(a => a.kategori))];
                    return ['Semua', ...unique];
                },

                get totalTersedia() {
                    return this.asets.filter(a => !a.dipinjam).length;
                },

                get totalDipinjam() {
                    return this.asets.filter(a => a.dipinjam).length;
                },

                get selectedAset() {
                    return this.asets.find(a => String(a.id) === String(this.selectedId)) || null;
                },

                get filteredAsets() {
                    const q = this.search.toLowerCase().trim();
                    return this.asets.filter(a => {
                        const matchSearch = !q || a.nama.toLowerCase().includes(q) || a.kode.toLowerCase().includes(q);
                        const matchKat = this.selectedKategori === 'Semua' || a.kategori === this.selectedKategori;
                        const matchAvail = !this.onlyAvailable || !a.dipinjam;
                        return matchSearch && matchKat && matchAvail;
                    });
                },

                get isWaktuValid() {
                    if (!this.waktuMulai || !this.waktuSelesai) return false;
                    return new Date(this.waktuSelesai) > new Date(this.waktuMulai);
                },

                get durasiText() {
                    if (!this.isWaktuValid) return '';
                    const diffMs = new Date(this.waktuSelesai) - new Date(this.waktuMulai);
                    const totalMenit = Math.floor(diffMs / 60000);
                    const hari = Math.floor(totalMenit / 1440);
                    const jam = Math.floor((totalMenit % 1440) / 60);
                    const menit = totalMenit % 60;

                    const parts = [];
                    if (hari > 0) parts.push(`${hari} hari`);
                    if (jam > 0) parts.push(`${jam} jam`);
                    if (menit > 0) parts.push(`${menit} menit`);
                    return parts.join(' ') || '0 menit';
                }
            };
        }
    </script>
</x-app-layout>