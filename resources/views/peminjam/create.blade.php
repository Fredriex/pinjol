<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ __('Form Pengajuan Peminjaman') }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Sistem otomatis mendeteksi jadwal terpesan dan menyediakan saran slot kosong maupun aset alternatif.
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

        $cfg       = $jadwalConfig ?? [];
        $bufferVal = $cfg['bufferMenit'] ?? ($bufferMenit ?? 30);
        $jamBuka   = $cfg['jamBukaGudang'] ?? '08:00';
        $jamTutup  = $cfg['jamTutupGudang'] ?? '16:00';
        $sisaKuota = $cfg['sisaKuota'] ?? 2;
        $maksKuota = $cfg['maksKuotaAktif'] ?? 2;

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

            $isKendaraan = \App\Services\VehicleDispatchService::isKendaraan($aset);

            return [
                'id'           => $aset->id_aset,
                'kode'         => $aset->kode_aset,
                'nama'         => $aset->nama_aset,
                'kategori_id'  => $aset->kategori_aset_id,
                'kategori'     => $aset->kategori ?? 'Umum',
                'kondisi'      => $aset->kondisi_saat_ini ?? 'Baik',
                'is_kendaraan' => $isKendaraan,
                'plat_nomor'   => $aset->plat_nomor ?? '',
                'kapasitas'    => $aset->kapasitas_penumpang ?? null,
                'wajib_sim'    => $aset->wajib_sim ?? 'SIM A',
                'buffer_menit' => \App\Services\VehicleDispatchService::getBufferMinutes($aset),
                'jadwals'      => $jadwals,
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

            {{-- Kartu Rekomendasi Smart Scheduling dari Server (Saat Bentrok) --}}
            @if(session('rekomendasi_jadwal'))
                @php
                    $rek = session('rekomendasi_jadwal');
                @endphp
                @if(!empty($rek['slot_alternatif']) || !empty($rek['aset_alternatif']))
                    <div class="rounded-2xl bg-indigo-50/90 dark:bg-indigo-950/50 border border-indigo-200 dark:border-indigo-800/70 p-4 sm:p-5 shadow-sm space-y-3.5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-xs">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                                </svg>
                            </span>
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-900 dark:text-indigo-200">
                                    Smart Scheduling — Rekomendasi Alternatif Siap Pakai
                                </h4>
                                <p class="text-[11px] text-indigo-700/80 dark:text-indigo-300/80">
                                    Klik salah satu opsi di bawah untuk langsung mengisi ulang jadwal atau mengganti ke aset sejenis yang kosong.
                                </p>
                            </div>
                        </div>

                        @if(!empty($rek['slot_alternatif']))
                            <div class="pt-2.5 border-t border-indigo-200/70 dark:border-indigo-800/60">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
                                    Slot Waktu Kosong Terdekat (Aset Sama):
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($rek['slot_alternatif'] as $slot)
                                        <button type="button"
                                                onclick="window.dispatchEvent(new CustomEvent('apply-rekomendasi', { detail: { mulai: '{{ $slot['waktu_mulai'] }}', selesai: '{{ $slot['waktu_selesai'] }}' } }))"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-gray-900 border border-indigo-300 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-600 hover:text-white dark:hover:bg-indigo-600 dark:hover:text-white shadow-2xs transition">
                                            <span>{{ $slot['label_tanggal'] }} • {{ $slot['label_jam'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if(!empty($rek['aset_alternatif']))
                            <div class="pt-2.5 border-t border-indigo-200/70 dark:border-indigo-800/60">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
                                    Aset Sejenis yang Kosong pada Jam Pilihan Anda:
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($rek['aset_alternatif'] as $altAset)
                                        <button type="button"
                                                onclick="window.dispatchEvent(new CustomEvent('apply-rekomendasi', { detail: { id_aset: '{{ $altAset['id_aset'] }}' } }))"
                                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-gray-900 border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white dark:hover:bg-emerald-600 dark:hover:text-white shadow-2xs transition">
                                            <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300">
                                                {{ $altAset['kode_aset'] }}
                                            </span>
                                            <span>{{ $altAset['nama_aset'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            @endif

            {{-- Info SLA, Jam Operasional & Jeda Otomatis --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-500/10 via-blue-500/5 to-transparent dark:from-indigo-500/15 dark:via-blue-500/10 dark:to-transparent border border-indigo-100 dark:border-indigo-900/50 p-4 sm:p-5 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                    <div class="flex items-start gap-3.5">
                        <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-600/20">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-900 dark:text-indigo-300">
                                Penjadwalan Otomatis & Jeda Operasional ({{ $bufferVal }}–60 Menit)
                            </h4>
                            <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300 mt-0.5">
                                Layanan gudang aktif pukul <strong class="text-indigo-700 dark:text-indigo-300">{{ $jamBuka }} – {{ $jamTutup }}</strong> dengan jeda otomatis <strong class="text-indigo-700 dark:text-indigo-300">{{ $bufferVal }} menit</strong> untuk aset umum dan <strong class="text-indigo-700 dark:text-indigo-300">60 menit</strong> untuk kendaraan operasional.
                            </p>
                        </div>
                    </div>

                    <div class="shrink-0 self-start sm:self-center px-3 py-1.5 rounded-xl bg-white/90 dark:bg-gray-900/80 border border-indigo-200/80 dark:border-indigo-800/70 text-xs">
                        <span class="text-gray-500 dark:text-gray-400">Sisa Kuota Aktif:</span>
                        <strong class="ml-1 {{ $sisaKuota > 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $sisaKuota }}/{{ $maksKuota }}
                        </strong>
                    </div>
                </div>
            </div>

            {{-- Form Card --}}
            <div class="bg-white dark:bg-gray-800/95 rounded-2xl shadow-xl shadow-gray-200/50 dark:shadow-none border border-gray-200/80 dark:border-gray-700/80 overflow-hidden transition-colors">
                <form action="{{ route('peminjam.pengajuan.store') }}" method="POST"
                      x-data="formPeminjaman({
                          asets: @js($asetList),
                          bufferMenit: {{ $bufferVal }},
                          jamBuka: '{{ $jamBuka }}',
                          jamTutup: '{{ $jamTutup }}',
                          initialId: '{{ old('id_aset', request('id_aset', '')) }}',
                          initialMulai: '{{ old('waktu_mulai', '') }}',
                          initialSelesai: '{{ old('waktu_selesai', '') }}',
                          initialButuhSupir: '{{ old('butuh_supir', '1') }}',
                          initialNoSim: @js(old('no_sim_peminjam', '')),
                          initialCount: {{ mb_strlen(old('tujuan_penggunaan', '')) }}
                      })"
                      @apply-rekomendasi.window="terapkanRekomendasi($event.detail)"
                      @submit="loading = true">
                    @csrf
                    <input type="hidden" name="id_aset" :value="selectedId">

                    {{-- ========================================================= --}}
                    {{-- SECTION 01: PILIH FASILITAS / BARANG / KENDARAAN --}}
                    {{-- ========================================================= --}}
                    <div class="p-6 sm:p-7 space-y-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400 text-xs font-extrabold border border-indigo-100 dark:border-indigo-800/60">
                                01
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">
                                    Pilih Fasilitas, Barang, atau Kendaraan
                                </h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                    Klik kartu aset untuk melihat slot jadwal terisi dan mengatur opsi layanan kendaraan.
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
                                            <template x-if="selectedAset.plat_nomor">
                                                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-gray-900 text-white"
                                                      x-text="selectedAset.plat_nomor"></span>
                                            </template>
                                        </div>
                                        <h4 class="text-base font-extrabold text-gray-900 dark:text-gray-100 mt-1" x-text="selectedAset.nama"></h4>
                                        <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5">
                                            Kondisi Fisik: <strong class="text-emerald-600 dark:text-emerald-400" x-text="selectedAset.kondisi"></strong>
                                            <template x-if="selectedAset.is_kendaraan && selectedAset.kapasitas">
                                                <span> • Kapasitas: <strong x-text="selectedAset.kapasitas + ' Penumpang'"></strong></span>
                                            </template>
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

                        {{-- OPSI LAYANAN KENDARAAN (Muncul Otomatis Jika Memilih Mobil/Kendaraan) --}}
                        <div x-show="selectedAset && selectedAset.is_kendaraan" x-cloak
                             class="rounded-2xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/70 p-4 sm:p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-blue-900 dark:text-blue-200">
                                        Pengaturan Layanan Kendaraan Operasional
                                    </h4>
                                    <p class="text-[11px] text-blue-700/80 dark:text-blue-300/80 mt-0.5">
                                        Pilih menggunakan supir kampus (ditugaskan Admin Sarpras) atau lepas kunci.
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-bold bg-blue-600 text-white"
                                      x-text="selectedAset ? 'Kualifikasi: ' + selectedAset.wajib_sim : 'SIM A'"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                {{-- Opsi 1: Dengan Supir Kampus --}}
                                <label :class="butuhSupir === '1'
                                            ? 'border-indigo-600 ring-2 ring-indigo-500/20 bg-white dark:bg-gray-900'
                                            : 'border-gray-200 dark:border-gray-700 bg-white/80 dark:bg-gray-900/60'"
                                       class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition">
                                    <input type="radio" name="butuh_supir" value="1" x-model="butuhSupir"
                                           :disabled="!(selectedAset && selectedAset.is_kendaraan)"
                                           class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                    <div>
                                        <p class="text-xs font-bold text-gray-900 dark:text-gray-100">Dengan Supir Kampus</p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 leading-relaxed">
                                            Admin Sarpras akan menugaskan supir kampus yang tersedia pada jadwal Anda.
                                        </p>
                                    </div>
                                </label>

                                {{-- Opsi 2: Lepas Kunci --}}
                                <label :class="butuhSupir === '0'
                                            ? 'border-indigo-600 ring-2 ring-indigo-500/20 bg-white dark:bg-gray-900'
                                            : 'border-gray-200 dark:border-gray-700 bg-white/80 dark:bg-gray-900/60'"
                                       class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition">
                                    <input type="radio" name="butuh_supir" value="0" x-model="butuhSupir"
                                           :disabled="!(selectedAset && selectedAset.is_kendaraan)"
                                           class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                    <div>
                                        <p class="text-xs font-bold text-gray-900 dark:text-gray-100">Lepas Kunci (Bawa Sendiri)</p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 leading-relaxed">
                                            Khusus pengemudi yang memiliki SIM sesuai kualifikasi kendaraan.
                                        </p>
                                    </div>
                                </label>
                            </div>

                            @error('butuh_supir')
                                <p class="text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror

                            {{-- Input Nomor SIM (Muncul jika memilih Lepas Kunci) --}}
                            <div x-show="butuhSupir === '0'" x-cloak class="pt-1">
                                <label for="no_sim_peminjam" class="{{ $labelCls }}">
                                    Nomor SIM Aktif Peminjam (<span x-text="selectedAset ? selectedAset.wajib_sim : 'SIM A'"></span>)
                                </label>
                                <input id="no_sim_peminjam" type="text" name="no_sim_peminjam"
                                       x-model="noSimPeminjam"
                                       :required="selectedAset && selectedAset.is_kendaraan && butuhSupir === '0'"
                                       :disabled="!(selectedAset && selectedAset.is_kendaraan && butuhSupir === '0')"
                                       placeholder="Contoh: 9204152801940001"
                                       class="{{ $inputBase }} {{ $errors->has('no_sim_peminjam') ? $inputErr : $inputOk }}">
                                @error('no_sim_peminjam')
                                    <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Pencarian & Filter Kategori --}}
                        <div class="space-y-3">
                            <input type="text"
                                   x-model="search"
                                   placeholder="Cari nama barang, kendaraan, pelat nomor, atau kode aset..."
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

                        {{-- Grid Kartu Aset --}}
                        <div class="max-h-72 overflow-y-auto pr-1 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <template x-for="aset in filteredAsets" :key="aset.id">
                                <div @click="selectedId = String(aset.id)"
                                     :class="String(selectedId) === String(aset.id)
                                        ? 'border-indigo-600 ring-2 ring-indigo-500/20 bg-indigo-50/40 dark:bg-indigo-950/30'
                                        : 'border-gray-200 dark:border-gray-700/80 bg-white dark:bg-gray-900/50 hover:border-indigo-400 cursor-pointer'"
                                     class="rounded-xl border p-3.5 transition-all flex flex-col justify-between gap-2 cursor-pointer">

                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300"
                                                  x-text="aset.kode"></span>
                                            <template x-if="aset.plat_nomor">
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-gray-900 text-white"
                                                      x-text="aset.plat_nomor"></span>
                                            </template>
                                        </div>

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
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400"
                                           x-text="aset.kategori + ' • Kondisi: ' + aset.kondisi + (aset.is_kendaraan && aset.kapasitas ? ' • ' + aset.kapasitas + ' Kursi' : '')"></p>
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
                    {{-- SECTION 02: WAKTU & SMART CONFLICT RESOLVER --}}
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
                                    Sistem memeriksa jam operasional (<span x-text="jamBuka + '–' + jamTutup"></span>) dan jeda inspeksi <strong x-text="effectiveBufferMenit + ' menit'"></strong>.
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

                        {{-- Peringatan Real-Time Jika Di Luar Jam Operasional Gudang --}}
                        <div x-show="waktuMulai && waktuSelesai && isWaktuValid && pesanJamOperasional" x-cloak>
                            <div class="rounded-xl bg-red-50/90 dark:bg-red-950/50 border border-red-200 dark:border-red-800/70 px-4 py-3 text-xs text-red-700 dark:text-red-200 font-medium"
                                 x-text="pesanJamOperasional">
                            </div>
                        </div>

                        {{-- Banner Deteksi Bentrok Real-Time + Saran Slot & Aset Alternatif --}}
                        <div x-show="waktuMulai && waktuSelesai && isWaktuValid && !pesanJamOperasional && selectedAset" x-cloak>
                            <template x-if="konflikTerdeteksi">
                                <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-800 p-4 space-y-3.5">
                                    <div class="text-xs text-amber-900 dark:text-amber-200 space-y-1">
                                        <p class="font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                                            Jadwal Pilihan Anda Bertabrakan
                                        </p>
                                        <p>
                                            Slot waktu ini beririsan dengan jadwal <strong x-text="konflikTerdeteksi.mulai_label + ' – ' + konflikTerdeteksi.selesai_label"></strong> (termasuk jeda inspeksi <span x-text="effectiveBufferMenit"></span> menit).
                                        </p>
                                    </div>

                                    {{-- Opsi 1: Saran Slot Kosong Terdekat --}}
                                    <template x-if="saranSlot">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-3 border-t border-amber-200/80 dark:border-amber-800/70">
                                            <div class="text-xs text-amber-900 dark:text-amber-100">
                                                <span class="block text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">
                                                    Opsi 1 • Saran Slot Kosong Terdekat (Durasi Sama):
                                                </span>
                                                <strong x-text="saranSlot.label"></strong>
                                            </div>
                                            <button type="button"
                                                    @click="terapkanSaranSlot()"
                                                    class="inline-flex items-center justify-center gap-1.5 bg-amber-600 hover:bg-amber-700 text-white font-bold px-3.5 py-2 rounded-xl text-xs shadow-xs transition">
                                                Gunakan Slot Kosong Ini
                                            </button>
                                        </div>
                                    </template>

                                    {{-- Opsi 2: Saran Aset Sejenis yang Tersedia pada Jam Ini --}}
                                    <template x-if="saranAsetAlternatif.length > 0">
                                        <div class="pt-3 border-t border-amber-200/80 dark:border-amber-800/70 space-y-2">
                                            <span class="block text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">
                                                Opsi 2 • Aset Sejenis yang Kosong pada Jam Ini (Klik untuk Pindah):
                                            </span>
                                            <div class="flex flex-wrap gap-2">
                                                <template x-for="alt in saranAsetAlternatif" :key="alt.id">
                                                    <button type="button"
                                                            @click="selectedId = String(alt.id)"
                                                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-gray-900 border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white dark:hover:bg-emerald-600 dark:hover:text-white transition">
                                                        <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300"
                                                              x-text="alt.kode"></span>
                                                        <span x-text="alt.nama"></span>
                                                    </button>
                                                </template>
                                            </div>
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
                    {{-- SECTION 03: TUJUAN PENGGUNAAN --}}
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
                                      placeholder="Tuliskan alasan peminjaman atau rute perjalanan dinas secara jelas..."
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
                                :disabled="loading || !selectedId || !isWaktuValid || Boolean(pesanJamOperasional) || Boolean(konflikTerdeteksi) || isSimMissing"
                                class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold py-2.5 px-6 rounded-xl text-sm shadow-md shadow-indigo-600/25 transition-all">
                            <span x-text="loading ? 'Memproses Pengajuan...' : (konflikTerdeteksi ? 'Jadwal Bentrok — Pilih Slot/Aset Lain' : (isSimMissing ? 'Isi Nomor SIM Terlebih Dahulu' : 'Kirim Pengajuan Peminjaman'))">
                                Kirim Pengajuan Peminjaman
                            </span>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

    <script>
        function formPeminjaman({ asets, bufferMenit, jamBuka, jamTutup, initialId, initialMulai, initialSelesai, initialButuhSupir, initialNoSim, initialCount }) {
            return {
                asets: asets || [],
                bufferMenit: bufferMenit || 30,
                jamBuka: jamBuka || '08:00',
                jamTutup: jamTutup || '16:00',
                selectedId: initialId || '',
                search: '',
                selectedKategori: 'Semua',
                waktuMulai: initialMulai || '',
                waktuSelesai: initialSelesai || '',
                butuhSupir: initialButuhSupir === '0' ? '0' : '1',
                noSimPeminjam: initialNoSim || '',
                count: initialCount || 0,
                loading: false,

                terapkanRekomendasi(detail) {
                if (!detail) return;
                if (detail.id_aset) this.selectedId = String(detail.id_aset);
                if (detail.mulai) this.waktuMulai = detail.mulai;
                if (detail.selesai) {
                    this.$nextTick(() => {
                        this.waktuSelesai = detail.selesai;
                        });
                    }
                },

                get kategoris() {
                    const unique = [...new Set(this.asets.map(a => a.kategori))];
                    return ['Semua', ...unique];
                },

                get selectedAset() {
                    return this.asets.find(a => String(a.id) === String(this.selectedId)) || null;
                },

                get effectiveBufferMenit() {
                    if (this.selectedAset && this.selectedAset.buffer_menit) {
                        return Math.max(this.bufferMenit, this.selectedAset.buffer_menit);
                    }
                    return this.bufferMenit;
                },

                get isSimMissing() {
                    return Boolean(
                        this.selectedAset &&
                        this.selectedAset.is_kendaraan &&
                        this.butuhSupir === '0' &&
                        this.noSimPeminjam.trim() === ''
                    );
                },

                get filteredAsets() {
                    const q = this.search.toLowerCase().trim();
                    return this.asets.filter(a => {
                        const matchSearch = !q
                            || a.nama.toLowerCase().includes(q)
                            || a.kode.toLowerCase().includes(q)
                            || (a.plat_nomor && a.plat_nomor.toLowerCase().includes(q));
                        const matchKat = this.selectedKategori === 'Semua' || a.kategori === this.selectedKategori;
                        return matchSearch && matchKat;
                    });
                },

                get isWaktuValid() {
                    if (!this.waktuMulai || !this.waktuSelesai) return false;
                    return new Date(this.waktuSelesai) > new Date(this.waktuMulai);
                },

                get pesanJamOperasional() {
                    if (!this.isWaktuValid) return '';
                    const mulaiHm = this.waktuMulai.slice(11, 16);
                    const selesaiHm = this.waktuSelesai.slice(11, 16);
                    if (mulaiHm < this.jamBuka || mulaiHm > this.jamTutup) {
                        return `Waktu mulai pinjam (${mulaiHm}) di luar jam operasional (${this.jamBuka} – ${this.jamTutup}).`;
                    }
                    if (selesaiHm < this.jamBuka || selesaiHm > this.jamTutup) {
                        return `Waktu pengembalian (${selesaiHm}) di luar jam operasional (${this.jamBuka} – ${this.jamTutup}).`;
                    }
                    return '';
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

                buildBlockedIntervals(aset) {
                    if (!aset || !aset.jadwals) return [];
                    const asetBuf = aset.buffer_menit ? Math.max(this.bufferMenit, aset.buffer_menit) : this.bufferMenit;
                    const bufferMs = asetBuf * 60000;
                    const nowMs = Date.now();

                    return aset.jadwals.map(j => {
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

                get blockedIntervals() {
                    return this.buildBlockedIntervals(this.selectedAset);
                },

                get konflikTerdeteksi() {
                    if (!this.isWaktuValid || !this.selectedAset) return null;
                    const reqStart = new Date(this.waktuMulai).getTime();
                    const reqEnd = new Date(this.waktuSelesai).getTime();

                    return this.blockedIntervals.find(iv => reqStart < iv.effEnd && reqEnd > iv.effStart) || null;
                },

                isDalamJamGudang(startDate, endDate) {
                    const pad = n => String(n).padStart(2, '0');
                    const sHm = `${pad(startDate.getHours())}:${pad(startDate.getMinutes())}`;
                    const eHm = `${pad(endDate.getHours())}:${pad(endDate.getMinutes())}`;
                    return sHm >= this.jamBuka && sHm <= this.jamTutup && eHm >= this.jamBuka && eHm <= this.jamTutup;
                },

                get saranSlot() {
                    if (!this.konflikTerdeteksi || !this.isWaktuValid) return null;
                    const reqStart = new Date(this.waktuMulai).getTime();
                    const reqEnd = new Date(this.waktuSelesai).getTime();
                    const durasiMs = reqEnd - reqStart;

                    const [bukaH, bukaM] = this.jamBuka.split(':').map(Number);
                    let candStart = Math.max(reqStart, Date.now() + 5 * 60000);

                    for (let step = 0; step < 300; step++) {
                        let startDate = new Date(candStart);
                        let endDate = new Date(candStart + durasiMs);

                        if (!this.isDalamJamGudang(startDate, endDate)) {
                            const nextDay = new Date(startDate);
                            const pad = n => String(n).padStart(2, '0');
                            const sHm = `${pad(startDate.getHours())}:${pad(startDate.getMinutes())}`;
                            if (sHm >= this.jamBuka) {
                                nextDay.setDate(nextDay.getDate() + 1);
                            }
                            nextDay.setHours(bukaH, bukaM, 0, 0);
                            candStart = nextDay.getTime();
                            continue;
                        }

                        const bentrok = this.blockedIntervals.find(
                            iv => candStart < iv.effEnd && (candStart + durasiMs) > iv.effStart
                        );

                        if (!bentrok) {
                            return {
                                mulaiIso: this.toLocalInput(startDate),
                                selesaiIso: this.toLocalInput(endDate),
                                label: `${this.formatDisplay(startDate)} – ${this.formatDisplay(endDate)}`,
                            };
                        }

                        candStart = bentrok.effEnd;
                    }

                    return null;
                },

                get saranAsetAlternatif() {
                    if (!this.konflikTerdeteksi || !this.isWaktuValid || !this.selectedAset) return [];
                    const reqStart = new Date(this.waktuMulai).getTime();
                    const reqEnd = new Date(this.waktuSelesai).getTime();

                    return this.asets
                        .filter(a => {
                            if (String(a.id) === String(this.selectedAset.id)) return false;
                            const sameKategori = (this.selectedAset.kategori_id && a.kategori_id)
                                ? String(a.kategori_id) === String(this.selectedAset.kategori_id)
                                : a.kategori === this.selectedAset.kategori;
                            if (!sameKategori) return false;

                            const intervals = this.buildBlockedIntervals(a);
                            return !intervals.some(iv => reqStart < iv.effEnd && reqEnd > iv.effStart);
                        })
                        .sort((a, b) => (a.kondisi === 'Baik' ? 0 : 1) - (b.kondisi === 'Baik' ? 0 : 1))
                        .slice(0, 3);
                },

                terapkanSaranSlot() {
                    const slot = this.saranSlot;
                    if (!slot) return;

                    const mulaiBaru = slot.mulaiIso;
                    const selesaiBaru = slot.selesaiIso;

                    this.waktuMulai = mulaiBaru;
                    this.$nextTick(() => {
                        this.waktuSelesai = selesaiBaru;
                        });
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
