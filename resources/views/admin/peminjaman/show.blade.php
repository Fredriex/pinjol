<x-app-layout>
    @php
        $status = strtolower($peminjaman->status_pengajuan ?? 'menunggu');
        $step = 1;
        $activeLineWidth = '25%';
        $activeLineColor = '#bae6fd';
        $isRejected = false;
        $isWarning = false;

        if ($status === 'ditolak') {
            $step = 2;
            $activeLineWidth = '25%';
            $activeLineColor = '#fecaca';
            $isRejected = true;
        } elseif ($status === 'disetujui') {
            $step = 2;
            $activeLineWidth = '50%';
        } elseif ($status === 'dipinjam') {
            $step = 3;
            $activeLineWidth = '75%';
        } elseif ($status === 'selesai_catatan') {
            $step = 4;
            $activeLineWidth = '75%';
            $isWarning = true;
        } elseif ($status === 'selesai') {
            $step = 4;
            $activeLineWidth = '75%';
        }

        $rawWaktu = $peminjaman->tanggal_pengajuan
            ?? $peminjaman->tgl_pengajuan
            ?? $peminjaman->waktu_pengajuan
            ?? $peminjaman->tanggal_pinjam
            ?? $peminjaman->tgl_mulai
            ?? null;

        $createdAt = $rawWaktu ? \Carbon\Carbon::parse($rawWaktu) : null;
        $namaAset = $peminjaman->aset->nama_aset ?? $peminjaman->aset->nama ?? 'Fasilitas / Aset';
        $kodeAset = $peminjaman->aset->kode_aset ?? $peminjaman->aset->kode ?? '-';
        $kategoriNama = $peminjaman->aset?->kategoriAset?->nama_kategori ?? 'Umum';
        $tglMulai = $peminjaman->tanggal_pinjam ?? $peminjaman->tgl_mulai ?? $rawWaktu;
        $tglKembali = $peminjaman->tanggal_kembali ?? $peminjaman->tgl_selesai ?? null;
        $kodeTransaksi = $peminjaman->kode_peminjaman ?? 'PMJ-' . str_pad($peminjaman->getKey(), 4, '0', STR_PAD_LEFT);
    @endphp

    <div class="py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Navigasi Kembali --}}
        <div class="mb-6">
            <a href="{{ route('admin.peminjaman.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 transition mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Kembali ke Daftar Peminjaman
            </a>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Detail Peminjaman #{{ $kodeTransaksi }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase
                            {{ $status === 'ditolak' ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' :
                               ($status === 'selesai' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' :
                               ($status === 'selesai_catatan' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' :
                               'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300')) }}">
                            {{ str_replace('_', ' ', $status) }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Rincian status proses dan informasi peminjaman fasilitas/aset.
                    </p>
                </div>
            </div>
        </div>

        {{-- Kartu Tracker Garis Status Horizontal --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6 mb-6 overflow-x-auto">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-6">
                Status Tahapan Peminjaman
            </h2>

            <div style="position: relative; min-width: 520px; max-width: 760px; margin: 0 auto;">
                {{-- Garis Dasar --}}
                <div style="position: absolute; top: 28px; left: 12.5%; width: 75%; height: 6px; background-color: #e5e7eb; border-radius: 9999px; transform: translateY(-50%); z-index: 1;"></div>

                {{-- Garis Progres Aktif --}}
                <div style="position: absolute; top: 28px; left: 12.5%; width: {{ $activeLineWidth }}; height: 6px; background-color: {{ $activeLineColor }}; border-radius: 9999px; transform: translateY(-50%); z-index: 2;"></div>

                {{-- 4 Lingkaran Horizontal --}}
                <div style="position: relative; z-index: 3; display: flex; flex-direction: row; align-items: flex-start; justify-content: space-between;">
                    {{-- Tahap 1 --}}
                    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; padding: 0 4px;">
                        <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #bae6fd; color: #1e5a8a; display: flex; align-items: center; justify-content: center;">
                            <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <span class="mt-2.5 text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-100 leading-tight">
                            Pengajuan<br>Dibuat
                        </span>
                        <span class="mt-0.5 text-[11px] text-gray-400">
                            {{ $createdAt ? $createdAt->format('d/m/Y H:i') : '' }}
                        </span>
                    </div>

                    {{-- Tahap 2 --}}
                    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; padding: 0 4px;">
                        @if($isRejected)
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #fee2e2; color: #b91c1c; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-semibold text-red-600 leading-tight">Ditolak</span>
                        @elseif($step >= 2)
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #bae6fd; color: #1e5a8a; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-100 leading-tight">Disetujui</span>
                        @else
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #ffffff; border: 3px solid #bae6fd; color: #bae6fd; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 leading-tight">Persetujuan</span>
                        @endif
                    </div>

                    {{-- Tahap 3 --}}
                    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; padding: 0 4px;">
                        @if($isRejected)
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #ffffff; border: 3px solid #e5e7eb; color: #d1d5db; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-medium text-gray-400 leading-tight">Serah Terima</span>
                        @elseif($step >= 3)
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #bae6fd; color: #1e5a8a; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-100 leading-tight">
                                {{ $step === 3 ? 'Sedang Dipinjam' : 'Serah Terima' }}
                            </span>
                        @else
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #ffffff; border: 3px solid #bae6fd; color: #bae6fd; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 leading-tight">Serah Terima</span>
                        @endif
                    </div>

                    {{-- Tahap 4 --}}
                    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; padding: 0 4px;">
                        @if($isRejected)
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #ffffff; border: 3px solid #e5e7eb; color: #d1d5db; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-medium text-gray-400 leading-tight">Dikembalikan</span>
                        @elseif($isWarning)
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #fef3c7; color: #b45309; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-semibold text-amber-700 leading-tight">Selesai (Catatan)</span>
                        @elseif($step === 4)
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #bae6fd; color: #1e5a8a; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-100 leading-tight">Dikembalikan</span>
                        @else
                            <div style="width: 56px; height: 56px; border-radius: 9999px; background-color: #ffffff; border: 3px solid #bae6fd; color: #bae6fd; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <span class="mt-2.5 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 leading-tight">Dikembalikan</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Detail Informasi Aset & Peminjam --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Informasi Aset --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-4">
                    Informasi Fasilitas / Aset
                </h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Nama Aset</dt>
                        <dd class="font-semibold text-gray-900 dark:text-gray-100 text-right">{{ $namaAset }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Kode Aset</dt>
                        <dd class="font-mono font-medium text-gray-900 dark:text-gray-100">{{ $kodeAset }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Kategori</dt>
                        <dd class="font-medium text-indigo-600 dark:text-indigo-400">{{ $kategoriNama }}</dd>
                    </div>
                    @if(isset($peminjaman->jumlah))
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Jumlah Dipinjam</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $peminjaman->jumlah }} unit</dd>
                    </div>
                    @endif
                </dl>
            </div>

            {{-- Informasi Peminjam & Waktu --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-4">
                    Informasi Peminjam & Jadwal
                </h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Nama Peminjam</dt>
                        <dd class="font-semibold text-gray-900 dark:text-gray-100 text-right">{{ $peminjaman->user->name ?? '-' }}</dd>
                    </div>
                    @if(!empty($peminjaman->user->email))
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Email</dt>
                        <dd class="text-gray-700 dark:text-gray-300 text-right">{{ $peminjaman->user->email }}</dd>
                    </div>
                    @endif
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Waktu Mulai</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100 text-right">
                            {{ $tglMulai ? \Carbon\Carbon::parse($tglMulai)->format('d M Y, H:i') : '-' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Waktu Selesai</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100 text-right">
                            {{ $tglKembali ? \Carbon\Carbon::parse($tglKembali)->format('d M Y, H:i') : '-' }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Keperluan & Catatan --}}
            <div class="md:col-span-2 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">
                    Keperluan & Catatan
                </h2>
                <p class="text-sm text-gray-800 dark:text-gray-200">
                    {{ $peminjaman->keperluan ?? $peminjaman->tujuan ?? 'Tidak ada keterangan keperluan.' }}
                </p>

                @if(!empty($peminjaman->catatan_penolakan))
                <div class="mt-4 p-3.5 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-300">
                    <strong>Alasan Penolakan:</strong> {{ $peminjaman->catatan_penolakan }}
                </div>
                @endif

                @if(!empty($peminjaman->catatan_pengembalian ?? $peminjaman->catatan))
                <div class="mt-4 p-3.5 rounded-lg bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-800 text-sm text-amber-800 dark:text-amber-300">
                    <strong>Catatan Pengembalian:</strong> {{ $peminjaman->catatan_pengembalian ?? $peminjaman->catatan }}
                </div>
                @endif
            </div>
        </div>

    </div>
</x-app-layout>