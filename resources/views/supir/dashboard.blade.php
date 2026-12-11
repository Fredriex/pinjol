<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                    Jadwal Tugas Mengemudi
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Daftar penugasan kendaraan operasional kampus dari Admin Sarpras.
                </p>
            </div>

            <form action="{{ route('supir.status.toggle') }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold shadow-sm transition
                        {{ $user->status_supir === 'Siap Tugas'
                            ? 'bg-emerald-600 hover:bg-emerald-700 text-white'
                            : 'bg-amber-500 hover:bg-amber-600 text-white' }}">
                    <span class="h-2 w-2 rounded-full bg-white"></span>
                    Status: {{ $user->status_supir ?? 'Siap Tugas' }} (Klik Ubah)
                </button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="rounded-xl bg-emerald-500/15 border border-emerald-500/30 p-4 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Kartu Profil Supir --}}
            <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Petugas Pengemudi</p>
                    <h3 class="text-lg font-extrabold text-gray-900 dark:text-white mt-0.5">{{ $user->nama_lengkap }}</h3>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-3 py-1.5 rounded-xl font-bold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/30">
                        Kualifikasi: {{ $user->jenis_sim ?? 'SIM A' }}
                    </span>
                    <span class="px-3 py-1.5 rounded-xl font-semibold bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-600">
                        Tugas Aktif: {{ $tugasAktif->count() }} Jadwal
                    </span>
                </div>
            </div>

            {{-- Daftar Tugas Aktif --}}
            <div class="space-y-3">
                <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                    Jadwal Berangkat Aktif
                </h3>

                @forelse($tugasAktif as $tugas)
                    @php
                        $rawHp = preg_replace('/[^0-9]/', '', (string) ($tugas->user?->no_hp ?? ''));
                        if (str_starts_with($rawHp, '0')) {
                            $waNumber = '62' . substr($rawHp, 1);
                        } elseif (str_starts_with($rawHp, '8')) {
                            $waNumber = '62' . $rawHp;
                        } else {
                            $waNumber = $rawHp;
                        }

                        $pesanWa = rawurlencode(
                            "Halo {$tugas->user?->nama_lengkap}, saya {$user->nama_lengkap} (Supir Kampus) yang bertugas untuk peminjaman "
                            . ($tugas->aset?->nama_aset ?? 'kendaraan')
                            . (!empty($tugas->aset?->plat_nomor) ? " ({$tugas->aset->plat_nomor})" : '')
                            . " jadwal " . $tugas->waktu_mulai->format('d M Y, H:i') . " WIB. Mohon konfirmasi titik penjemputan."
                        );
                    @endphp

                    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-5 shadow-sm space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-mono font-bold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/30">
                                        #PMJ-{{ str_pad((string) $tugas->id_peminjaman, 5, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <span class="text-base font-extrabold text-gray-900 dark:text-white">
                                        {{ $tugas->aset->nama_aset ?? 'Kendaraan' }}
                                    </span>
                                    @if(!empty($tugas->aset?->plat_nomor))
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-bold bg-gray-900 text-white border border-gray-700">
                                            {{ $tugas->aset->plat_nomor }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <span class="self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold
                                {{ $tugas->status_pengajuan === 'Dipinjam'
                                    ? 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/30'
                                    : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30' }}">
                                {{ $tugas->status_pengajuan === 'Dipinjam' ? 'Sedang Berjalan' : 'Siap Berangkat' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-gray-50 dark:bg-gray-900/60 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700/70">
                            <div>
                                <span class="text-gray-500 dark:text-gray-400 block">Waktu Perjalanan</span>
                                <strong class="text-gray-900 dark:text-gray-100">
                                    {{ $tugas->waktu_mulai->format('d M Y, H:i') }} – {{ $tugas->waktu_selesai->format('H:i') }} WIB
                                </strong>
                            </div>
                            <div>
                                <span class="text-gray-500 dark:text-gray-400 block">Peminjam / Penanggung Jawab</span>
                                <strong class="text-gray-900 dark:text-gray-100">
                                    {{ $tugas->user->nama_lengkap ?? '-' }} ({{ $tugas->user->unit_organisasi ?? '-' }})
                                </strong>
                                @if(!empty($tugas->user?->no_hp))
                                    <span class="block text-[11px] font-mono text-gray-500 dark:text-gray-400 mt-0.5">
                                        Telp/WA: {{ $tugas->user->no_hp }}
                                    </span>
                                @endif
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-gray-500 dark:text-gray-400 block">Tujuan &amp; Rute Kegiatan</span>
                                <strong class="text-gray-900 dark:text-gray-100">{{ $tugas->tujuan_penggunaan }}</strong>
                            </div>
                        </div>

                        {{-- Baris Tombol Koordinasi WhatsApp --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                Koordinasikan titik penjemputan sebelum waktu keberangkatan.
                            </span>

                            @if(!empty($waNumber))
                                <a href="https://wa.me/{{ $waNumber }}?text={{ $pesanWa }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition">
                                    <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24">
                                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/>
                                    </svg>
                                    Hubungi Peminjam (WhatsApp)
                                </a>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30">
                                    Nomor WhatsApp peminjam belum terdaftar
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-dashed border-gray-300 dark:border-gray-700 p-8 text-center text-xs text-gray-500 dark:text-gray-400">
                        Belum ada jadwal tugas mengemudi aktif untuk Anda saat ini.
                    </div>
                @endforelse
            </div>

            {{-- Riwayat Tugas Selesai --}}
            @if(isset($riwayatTugas) && $riwayatTugas->isNotEmpty())
                <div class="space-y-3 pt-4">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                        Riwayat Tugas Selesai
                    </h3>
                    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($riwayatTugas as $selesai)
                            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div>
                                    <strong class="text-gray-900 dark:text-gray-100">{{ $selesai->aset->nama_aset ?? '-' }}</strong>
                                    <span class="text-gray-500 dark:text-gray-400">• Peminjam: {{ $selesai->user->nama_lengkap ?? '-' }}</span>
                                </div>
                                <span class="text-gray-500 dark:text-gray-400">
                                    {{ $selesai->waktu_mulai->format('d M Y, H:i') }} – {{ $selesai->waktu_selesai->format('H:i') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>