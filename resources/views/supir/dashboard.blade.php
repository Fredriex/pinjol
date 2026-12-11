<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 dark:text-gray-100">
                    Jadwal Tugas Mengemudi
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Daftar penugasan kendaraan operasional kampus dari Admin Sarpras.
                </p>
            </div>

            <form method="POST" action="{{ route('supir.status.toggle') }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold shadow-sm transition
                               {{ $user->status_supir === 'Siap Tugas'
                                   ? 'bg-emerald-600 hover:bg-emerald-700 text-white'
                                   : 'bg-amber-500 hover:bg-amber-600 text-white' }}">
                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                    Status: {{ $user->status_supir }} (Klik Ubah)
                </button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Info Profil Supir --}}
            <div class="bg-white dark:bg-gray-800 p-5 rounded-2xl border border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Petugas Pengemudi</p>
                    <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $user->nama_lengkap }}</h3>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <span class="px-3 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-bold">
                        Kualifikasi: {{ $user->jenis_sim ?? 'SIM A' }}
                    </span>
                    <span class="px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold">
                        Tugas Aktif: {{ $tugasAktif->count() }} Jadwal
                    </span>
                </div>
            </div>

            {{-- Daftar Tugas Aktif --}}
            <div class="space-y-4">
                <h3 class="font-bold text-base text-gray-800 dark:text-gray-200">Jadwal Berangkat Aktif</h3>

                @forelse($tugasAktif as $tugas)
                    <div class="bg-white dark:bg-gray-800 p-5 rounded-2xl border border-indigo-200/70 dark:border-indigo-500/30 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-mono font-bold bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300">
                                    #PMJ-{{ str_pad($tugas->id_peminjaman, 5, '0', STR_PAD_LEFT) }}
                                </span>
                                <h4 class="mt-2 text-base font-extrabold text-gray-900 dark:text-white">
                                    {{ $tugas->aset->nama_aset }}
                                    @if(!empty($tugas->aset->plat_nomor))
                                        <span class="ml-1 px-2 py-0.5 rounded bg-gray-900 text-white text-xs font-mono">
                                            {{ $tugas->aset->plat_nomor }}
                                        </span>
                                    @endif
                                </h4>
                            </div>

                            <span class="px-3 py-1 rounded-full text-xs font-bold
                                         {{ $tugas->status_pengajuan === 'Dipinjam'
                                             ? 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300'
                                             : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' }}">
                                {{ $tugas->status_pengajuan === 'Dipinjam' ? 'Sedang Dalam Perjalanan' : 'Siap Berangkat' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-gray-50 dark:bg-gray-900/60 p-4 rounded-xl">
                            <div>
                                <p class="text-gray-400">Waktu Perjalanan</p>
                                <p class="font-bold text-gray-800 dark:text-gray-200 mt-0.5">
                                    {{ $tugas->waktu_mulai->format('d M Y, H:i') }} – {{ $tugas->waktu_selesai->format('H:i') }} WIB
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-400">Peminjam / Penanggung Jawab</p>
                                <p class="font-bold text-gray-800 dark:text-gray-200 mt-0.5">
                                    {{ $tugas->user->nama_lengkap }} ({{ $tugas->user->unit_organisasi ?? '-' }})
                                </p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-gray-400">Tujuan &amp; Rute Kegiatan</p>
                                <p class="font-medium text-gray-700 dark:text-gray-300 mt-0.5">{{ $tugas->tujuan_penggunaan }}</p>
                            </div>
                        </div>

                        @if(!empty($tugas->user->no_hp))
                            @php
                                $waNumber = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $tugas->user->no_hp));
                            @endphp
                            <div class="flex justify-end">
                                <a href="https://wa.me/{{ $waNumber }}" target="_blank"
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition">
                                    Hubungi Peminjam via WhatsApp
                                </a>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white dark:bg-gray-800 p-8 rounded-2xl border border-gray-100 dark:border-gray-700 text-center text-xs text-gray-500 dark:text-gray-400">
                        Belum ada jadwal tugas mengemudi yang aktif untuk Anda.
                    </div>
                @endforelse
            </div>

        </div>
    </div>
</x-app-layout>
