<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ __('Form Pengajuan Peminjaman') }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Sistem otomatis mendeteksi jadwal terpesan dan menyediakan saran slot kosong terdekat.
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

        $asetList = $asets->map(function ($aset) {
            $jadwals = $aset->peminjaman->map(function ($p) {
                return [
                    'id'            => $p->id_peminjaman,
                    'status'        => $p->status_pengajuan,
                    'mulai_iso'     => $p->waktu_mulai->format('Y-m-d\TH:i'),
                    'selesai_iso'   => $p->waktu_selesai->format('Y-m-d\TH:i'),
                    'mulai_label'   => $p->waktu_mulai->format('d M Y, H:i'),
                    'selesai_label' => $p->waktu_selesai->format('d M Y, H:i'),
                    'is_overdue'    => $p->status_pengajuan === 'Dipinjam' && $p->waktu_selesai->isPast(),
                ];
            })->values();

            return [
                'id'       => $aset->id_aset,
                'kode'     => $aset->kode_aset,
                'nama'     => $aset->nama_aset,
                'kategori' => $aset->kategori ?? 'Umum',
                'kondisi'  => $aset->kondisi_saat_ini ?? 'Baik',
                'jadwals'  => $jadwals,
            ];
        })->values();

        $minDateTime = now()->format('Y-m-d\TH:i');
    @endphp

    <div class="py-8 sm:py-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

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

            {{-- Info SLA & Jeda Otomatis --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-500/10 via-blue-500/5 to-transparent dark:from-indigo-500/15 dark:via-blue-500/10 dark:to-transparent border border-indigo-100 dark:border-indigo-900/50 p-4 sm:p-5 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-600/20">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-900 dark:text-indigo-300">
                            Penjadwalan Otomatis & Jeda Gudang ({{ $bufferMenit ?? 30 }} Menit)
                        </h4>
                        <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300 mt-0.5">
                            Aset yang sudah dipesan untuk tanggal tertentu tetap bisa Anda pinjam di tanggal/jam lain yang kosong dengan jeda otomatis <strong class="text-indigo-700 dark:text-indigo-300">{{ $bufferMenit ?? 30 }} menit</strong> untuk inspeksi gudang.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Form Card --}}
            <div class="bg-white dark:bg-gray-800/95 rounded-2xl shadow-xl shadow-gray-200/50 dark:shadow-none border border-gray-200/80 dark:border-gray-700/80 overflow-hidden transition-colors">
                <form action="{{ route('peminjam.pengajuan.store') }}" method="POST"
                      x-data="formPeminjaman({
                          asets: @js($asetList),
                          bufferMenit: {{ $bufferMenit ?? 30 }},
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
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400 text-xs font-extrabold border border-indigo-100 dark:border-indigo-800/60">
                                01
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">
                                    Pilih Fasilitas / Barang Inventaris
                                </h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                    Klik kartu aset untuk melihat slot jadwal yang sudah terisi dan memilih waktu pinjam.
                                </p>
                            </div>
                        </div>

                        {{-- Panel Highlight Aset Terpilih + Daftar Slot Terpesan --}}
                        <template x-if="selectedAset">
                            <div class="rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/40 border-2 border-indigo-500/70 p-4 space-y-3.5 transition-all">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Aset Dipilih</span>
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-200 border border-indigo-200/80 dark:border-indigo-800"
                                                  x-text="selectedAset.kode"></span>
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-100 dark:bg-indigo-900/70 text-indigo-700 dark:text-indigo-300"
                                                  x-text="selectedAset.kategori"></span>
                                        </div>
                                        <h4 class="text-base font-extrabold text-gray-900 dark:text-gray-100 mt-1" x-text="selectedAset.nama"></h4>
                                        <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5">
                                            Kondisi Fisik: <strong class="text-emerald-600 dark:text-emerald-400" x-text="selectedAset.kondisi"></strong>
                                        </p>
                                    </div>

                                    <button type="button" @click="selectedId = ''"
                                            class="self-start sm:self-center text-xs font-bold text-indigo-600 dark:text-indigo-400 bg-white dark:bg-gray-900 px-3 py-1.5 rounded-lg border border-indigo-200 dark:border-indigo-800">
                                        Ganti Aset
                                    </button>
                                </div>

                                {{-- Daftar Slot Jadwal yang Sudah Terisi pada Aset Ini --}}
                                <div class="pt-3 border-t border-indigo-200/70 dark:border-indigo-800/60">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
                                        Jadwal Terpesan pada Aset Ini:
                                    </p>

                                    <template x-if="selectedAset.jadwals.length === 0">
                                        <p class="text-xs text-emerald-700 dark:text-emerald-300 font-medium">
                                            Belum ada jadwal terpesan — seluruh tanggal dan jam saat ini kosong.
                                        </p>
                                    </template>

                                    <div x-show="selectedAset.jadwals.length > 0" class="flex flex-wrap gap-2">
                                        <template x-for="j in selectedAset.jadwals" :key="j.id">
                                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs bg-white dark:bg-gray-900 border border-amber-200 dark:border-amber-800/70 text-gray-700 dark:text-gray-200">
                                                <span class="h-2 w-2 rounded-full"
                                                      :class="j.status === 'Dipinjam' ? 'bg-blue-500' : 'bg-amber-500'"></span>
                                                <span class="font-semibold" x-text="j.mulai_label + ' – ' + j.selesai_label"></span>
                                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300"
                                                      x-text="j.is_overdue ? 'Dipinjam (Terlambat)' : j.status"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- Pencarian & Filter Kategori --}}
                        <div class="space-y-3">
                            <input type="text"
                                   x-model="search"
                                   placeholder="Cari nama barang atau kode aset..."
                                   class="{{ $inputBase }} {{ $inputOk }}">

                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                                <template x-for="kat in kategoris" :key="kat">
                                    <button type="button"
                                            @click="selectedKategori = kat"
                                            :class="selectedKategori === kat
                                                ? 'bg-indigo-600 text-white border-indigo-600'
                                                : 'bg-gray-100 dark:bg-gray-900/70 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700'"
                                            class="px-3 py-1 rounded-lg text-xs font-semibold border whitespace-nowrap transition"
                                            x-text="kat">
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Grid Kartu Aset (Semua Aset Aktif Dapat Dipilih) --}}
                        <div class="max-h-72 overflow-y-auto pr-1 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <template x-for="aset in filteredAsets" :key="aset.id">
                                <div @click="selectedId = String(aset.id)"
                                     :class="String(selectedId) === String(aset.id)
                                         ? 'border-indigo-600 ring-2 ring-indigo-500/20 bg-indigo-50/40 dark:bg-indigo-950/30'
                                         : 'border-gray-200 dark:border-gray-700/80 bg-white dark:bg-gray-900/50 hover:border-indigo-400 cursor-pointer'"
                                     class="rounded-xl border p-3.5 transition-all flex flex-col justify-between gap-2 cursor-pointer">

                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300"
                                              x-text="aset.kode"></span>

                                        <span x-show="aset.jadwals.length === 0"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300">
                                            Kosong Sepenuhnya
                                        </span>

                                        <span x-show="aset.jadwals.length > 0"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-300"
                                              x-text="aset.jadwals.length + ' Slot Terjadwal'">
                                        </span>
                                    </div>

                                    <div>
                                        <h4 class="text-sm font-bold text-gray-900 dark:text-gray-100" x-text="aset.nama"></h4>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400" x-text="aset.kategori + ' • Kondisi: ' + aset.kondisi"></p>
                                    </div>
                                </div>
                            </template>
                        </div>

                        @error('id_aset')
                            <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="border-t border-gray-100 dark:border-gray-700/60"></div>

                    {{-- ========================================================= --}}
                    {{-- SECTION 02: WAKTU & DETEKSI BENTROK OTOMATIS              --}}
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
                                    Sistem akan memeriksa tabrakan jadwal secara otomatis saat Anda memilih waktu.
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

                        {{-- Banner Deteksi Bentrok Real-Time + Tombol Auto-Reschedule --}}
                        <div x-show="waktuMulai && waktuSelesai && isWaktuValid && selectedAset" x-cloak>
                            <template x-if="konflikTerdeteksi">
                                <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-800 p-4 space-y-3">
                                    <div class="text-xs text-amber-900 dark:text-amber-200 space-y-1">
                                        <p class="font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                                            Jadwal Pilihan Anda Bertabrakan
                                        </p>
                                        <p>
                                            Slot waktu ini beririsan dengan jadwal <strong x-text="konflikTerdeteksi.mulai_label + ' – ' + konflikTerdeteksi.selesai_label"></strong> (termasuk jeda inspeksi <span x-text="bufferMenit"></span> menit).
                                        </p>
                                    </div>

                                    <template x-if="saranSlot">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-2.5 border-t border-amber-200/80 dark:border-amber-800/70">
                                            <div class="text-xs text-amber-900 dark:text-amber-100">
                                                <span class="block text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">Saran Slot Kosong Terdekat (Durasi Sama):</span>
                                                <strong x-text="saranSlot.label"></strong>
                                            </div>
                                            <button type="button"
                                                    @click="terapkanSaranSlot()"
                                                    class="inline-flex items-center justify-center gap-1.5 bg-amber-600 hover:bg-amber-700 text-white font-bold px-3.5 py-2 rounded-xl text-xs shadow-xs transition">
                                                Gunakan Slot Kosong Ini
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="!konflikTerdeteksi">
                                <div class="rounded-xl bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-xs text-emerald-800 dark:text-emerald-200 flex items-center justify-between">
                                    <span class="font-semibold">Slot jadwal tersedia dan tidak bentrok dengan antrean lain.</span>
                                    <span class="font-bold text-emerald-700 dark:text-emerald-300" x-text="'Durasi: ' + durasiText"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 dark:border-gray-700/60"></div>

                    {{-- ========================================================= --}}
                    {{-- SECTION 03: TUJUAN PENGGUNAAN                             --}}
                    {{-- ========================================================= --}}
                    <div class="p-6 sm:p-7 space-y-4">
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
                                      placeholder="Tuliskan alasan peminjaman secara jelas..."
                                      class="{{ $inputBase }} resize-y {{ $errors->has('tujuan_penggunaan') ? $inputErr : $inputOk }}">{{ old('tujuan_penggunaan') }}</textarea>
                            @error('tujuan_penggunaan')
                                <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Action Footer --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 px-6 py-4 bg-gray-50/80 dark:bg-gray-900/60 border-t border-gray-100 dark:border-gray-700/80">
                        <a href="{{ route('peminjam.dashboard') }}"
                           class="inline-flex items-center justify-center gap-1.5 text-sm font-semibold text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 transition py-2 px-3 rounded-lg">
                            Batal
                        </a>

                        <button type="submit"
                                :disabled="loading || !selectedId || !isWaktuValid || Boolean(konflikTerdeteksi)"
                                class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold py-2.5 px-6 rounded-xl text-sm shadow-md shadow-indigo-600/25 transition-all">
                            <span x-text="loading ? 'Memproses Pengajuan...' : (konflikTerdeteksi ? 'Jadwal Bentrok — Pilih Slot Lain' : 'Kirim Pengajuan Peminjaman')">
                                Kirim Pengajuan Peminjaman
                            </span>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

    <script>
        function formPeminjaman({ asets, bufferMenit, initialId, initialMulai, initialSelesai, initialCount }) {
            return {
                asets: asets || [],
                bufferMenit: bufferMenit || 30,
                selectedId: initialId || '',
                search: '',
                selectedKategori: 'Semua',
                waktuMulai: initialMulai || '',
                waktuSelesai: initialSelesai || '',
                count: initialCount || 0,
                loading: false,

                get kategoris() {
                    const unique = [...new Set(this.asets.map(a => a.kategori))];
                    return ['Semua', ...unique];
                },

                get selectedAset() {
                    return this.asets.find(a => String(a.id) === String(this.selectedId)) || null;
                },

                get filteredAsets() {
                    const q = this.search.toLowerCase().trim();
                    return this.asets.filter(a => {
                        const matchSearch = !q || a.nama.toLowerCase().includes(q) || a.kode.toLowerCase().includes(q);
                        const matchKat = this.selectedKategori === 'Semua' || a.kategori === this.selectedKategori;
                        return matchSearch && matchKat;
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
                },

                get blockedIntervals() {
                    if (!this.selectedAset) return [];
                    const bufferMs = this.bufferMenit * 60000;
                    const nowMs = Date.now();

                    return this.selectedAset.jadwals.map(j => {
                        if (j.status === 'Dipinjam') {
                            const selesaiMs = Math.max(new Date(j.selesai_iso).getTime(), nowMs);
                            return {
                                ...j,
                                effStart: nowMs,
                                effEnd: selesaiMs + bufferMs,
                            };
                        }
                        return {
                            ...j,
                            effStart: new Date(j.mulai_iso).getTime() - bufferMs,
                            effEnd: new Date(j.selesai_iso).getTime() + bufferMs,
                        };
                    }).sort((a, b) => a.effStart - b.effStart);
                },

                get konflikTerdeteksi() {
                    if (!this.isWaktuValid || !this.selectedAset) return null;
                    const reqStart = new Date(this.waktuMulai).getTime();
                    const reqEnd   = new Date(this.waktuSelesai).getTime();

                    return this.blockedIntervals.find(iv => reqStart < iv.effEnd && reqEnd > iv.effStart) || null;
                },

                get saranSlot() {
                    if (!this.konflikTerdeteksi || !this.isWaktuValid) return null;
                    const reqStart = new Date(this.waktuMulai).getTime();
                    const reqEnd   = new Date(this.waktuSelesai).getTime();
                    const durasiMs = reqEnd - reqStart;

                    let candStart = Math.max(reqStart, Date.now() + 5 * 60000);

                    for (const iv of this.blockedIntervals) {
                        if (candStart + durasiMs <= iv.effStart) {
                            break;
                        }
                        if (candStart < iv.effEnd && candStart + durasiMs > iv.effStart) {
                            candStart = iv.effEnd;
                        }
                    }

                    const candEnd = candStart + durasiMs;
                    const startDate = new Date(candStart);
                    const endDate   = new Date(candEnd);

                    return {
                        mulaiIso: this.toLocalInput(startDate),
                        selesaiIso: this.toLocalInput(endDate),
                        label: `${this.formatDisplay(startDate)} – ${this.formatDisplay(endDate)}`,
                    };
                },

                terapkanSaranSlot() {
                    if (!this.saranSlot) return;
                    this.waktuMulai   = this.saranSlot.mulaiIso;
                    this.waktuSelesai = this.saranSlot.selesaiIso;
                },

                toLocalInput(d) {
                    const pad = n => String(n).padStart(2, '0');
                    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
                },

                formatDisplay(d) {
                    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                        + ', ' + d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                }
            };
        }
    </script>
</x-app-layout>