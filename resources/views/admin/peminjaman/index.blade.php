<x-app-layout>
    <div x-data="peminjamanDashboard(@js($calendarEvents), '{{ request('view', 'list') }}')"
        class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header Halaman & Tombol Switch Tampilan --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Monitoring Proses Peminjaman</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Pantau progres pengajuan, persetujuan, serah terima, hingga pengembalian fasilitas dan inventaris kampus.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                {{-- Switcher Daftar Progres vs Kalender Jadwal --}}
                <div class="inline-flex rounded-xl bg-gray-100 dark:bg-gray-800 p-1 border border-gray-200 dark:border-gray-700 shadow-sm">
                    <button type="button" @click="setView('list')"
                        :class="viewMode === 'list'
                            ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-xs'
                            : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        Daftar Progres
                    </button>

                    <button type="button" @click="setView('calendar')"
                        :class="viewMode === 'calendar'
                            ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-xs'
                            : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        Kalender Jadwal
                    </button>
                </div>

                <div class="text-xs font-medium text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 px-3.5 py-2 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                    {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
                </div>
            </div>
        </div>

        {{-- Notifikasi Feedback --}}
        @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
            class="mb-5 flex items-center justify-between px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-900/30 dark:border-emerald-800 dark:text-emerald-300 text-sm">
            <span>{{ session('success') }}</span>
            <button @click="show = false" class="font-bold">&times;</button>
        </div>
        @endif

        {{-- Kartu Ringkasan KPI 4 Tahapan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <a href="{{ route('admin.peminjaman.index', ['status' => 'menunggu']) }}"
                class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:border-sky-400 transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">1. Menunggu Persetujuan</span>
                    <span class="p-2 rounded-lg bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['menunggu'] }}</div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Target respon maksimal 1x24 jam</p>
            </a>

            <a href="{{ route('admin.peminjaman.index', ['status' => 'disetujui']) }}"
                class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:border-sky-400 transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">2. Siap Serah Terima</span>
                    <span class="p-2 rounded-lg bg-sky-50 dark:bg-sky-900/30 text-sky-600 dark:text-sky-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['disetujui'] }}</div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Menunggu verifikasi fisik gudang</p>
            </a>

            <a href="{{ route('admin.peminjaman.index', ['status' => 'dipinjam']) }}"
                class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:border-sky-400 transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">3. Sedang Dipinjam</span>
                    <span class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['dipinjam'] }}</div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Aset aktif digunakan peminjam</p>
            </a>

            <a href="{{ route('admin.peminjaman.index', ['status' => 'selesai']) }}"
                class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:border-sky-400 transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">4. Selesai / Riwayat</span>
                    <span class="p-2 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['selesai'] }}</div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Transaksi telah dikembalikan</p>
            </a>
        </div>

        {{-- ================================================================= --}}
        {{-- MODE 1: TAMPILAN DAFTAR PROGRES (GARIS STATUS HORIZONTAL)         --}}
        {{-- ================================================================= --}}
        <div x-show="viewMode === 'list'">
            {{-- Filter Tab Tahapan & Pencarian --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 mb-6">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    @php $currentStatus = request('status', 'semua'); @endphp
                    <div class="flex flex-wrap gap-1.5">
                        @foreach([
                        'semua' => 'Semua Proses',
                        'menunggu' => 'Menunggu Persetujuan',
                        'disetujui' => 'Disetujui',
                        'dipinjam' => 'Sedang Dipinjam',
                        'selesai' => 'Selesai / Ditolak',
                        ] as $key => $label)
                        <a href="{{ route('admin.peminjaman.index', array_merge(request()->except('page'), ['status' => $key, 'view' => 'list'])) }}"
                            class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-medium transition
                                {{ $currentStatus === $key
                                    ? 'bg-indigo-600 text-white shadow-sm'
                                    : 'bg-gray-100 dark:bg-gray-700/60 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                            {{ $label }}
                        </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('admin.peminjaman.index') }}" class="flex gap-2">
                        <input type="hidden" name="view" value="list">
                        @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                        @endif
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Cari peminjam atau aset..."
                            class="w-full sm:w-64 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <button type="submit" class="px-4 py-2 bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium rounded-lg hover:bg-gray-700 transition">
                            Cari
                        </button>
                    </form>
                </div>
            </div>

            {{-- Daftar Peminjaman dengan Garis Status Horizontal --}}
            <div class="space-y-4">
                @forelse($peminjamans as $item)
                @php
                $status = strtolower($item->status_pengajuan ?? 'menunggu');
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

                $rawWaktu = $item->tanggal_pengajuan
                ?? $item->tgl_pengajuan
                ?? $item->waktu_pengajuan
                ?? $item->tanggal_pinjam
                ?? $item->tgl_mulai
                ?? null;

                $createdAt = $rawWaktu ? \Carbon\Carbon::parse($rawWaktu) : null;
                $slaDeadline = $createdAt ? $createdAt->copy()->addHours(24) : null;
                $isOverdueSla = $status === 'menunggu' && $slaDeadline && now()->greaterThan($slaDeadline);

                $namaAset = $item->aset->nama_aset ?? $item->aset->nama ?? 'Fasilitas / Aset';
                $kodeAset = $item->aset->kode_aset ?? $item->aset->kode ?? '-';
                $kategoriNama = $item->aset?->kategoriAset?->nama_kategori ?? 'Umum';
                $tglMulai = $item->tanggal_pinjam ?? $item->tgl_mulai ?? $rawWaktu;
                $tglKembali = $item->tanggal_kembali ?? $item->tgl_selesai ?? null;
                @endphp

                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-5 sm:p-6 transition hover:shadow-md">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-gray-100 dark:border-gray-700/70">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                    #{{ $item->kode_peminjaman ?? 'PMJ-' . str_pad($item->getKey(), 4, '0', STR_PAD_LEFT) }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                                    {{ $kategoriNama }}
                                </span>

                                @if($status === 'menunggu' && $slaDeadline)
                                @if($isOverdueSla)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300">
                                    Melewati SLA 24 Jam
                                </span>
                                @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                    Batas SLA: {{ $slaDeadline->diffForHumans() }}
                                </span>
                                @endif
                                @endif
                            </div>

                            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                                {{ $namaAset }} <span class="text-sm font-mono font-normal text-gray-400">({{ $kodeAset }})</span>
                            </h3>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-600 dark:text-gray-400">
                                <span>Peminjam: <strong class="text-gray-800 dark:text-gray-200">{{ $item->user->nama_lengkap ?? 'Civitas Akademika' }}</strong></span>
                                <span>•</span>
                                <span>
                                    Jadwal: <strong>{{ $tglMulai ? \Carbon\Carbon::parse($tglMulai)->format('d M Y, H:i') : '-' }}</strong>
                                    @if($tglKembali)
                                    s/d <strong>{{ \Carbon\Carbon::parse($tglKembali)->format('d M Y, H:i') }}</strong>
                                    @endif
                                </span>
                            </div>

                            @if(!empty($item->keperluan ?? $item->tujuan))
                            <p class="text-xs text-gray-500 dark:text-gray-400 pt-0.5">
                                Keperluan: {{ $item->keperluan ?? $item->tujuan }}
                            </p>
                            @endif
                        </div>

                        <div class="flex items-center shrink-0">
                            <a href="{{ route('admin.peminjaman.show', $item->getKey()) }}"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-medium rounded-lg transition">
                                Detail Log
                            </a>
                        </div>
                    </div>

                    {{-- Tracker Horizontal 4 Lingkaran + Garis Penghubung --}}
                    <div class="pt-6 pb-2 overflow-x-auto">
                        <div style="position: relative; min-width: 520px; max-width: 760px; margin: 0 auto;">
                            <div style="position: absolute; top: 28px; left: 12.5%; width: 75%; height: 6px; background-color: #e5e7eb; border-radius: 9999px; transform: translateY(-50%); z-index: 1;"></div>
                            <div style="position: absolute; top: 28px; left: 12.5%; width: {{ $activeLineWidth }}; height: 6px; background-color: {{ $activeLineColor }}; border-radius: 9999px; transform: translateY(-50%); z-index: 2; transition: width 0.4s ease;"></div>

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
                                        {{ $createdAt ? $createdAt->format('d/m H:i') : '' }}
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
                                    <span class="mt-0.5 text-[11px] text-red-400 line-clamp-1">{{ $item->catatan_penolakan ?? 'Tidak disetujui' }}</span>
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
                </div>
                @empty
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-12 text-center">
                    <p class="text-base font-medium text-gray-600 dark:text-gray-300">Tidak ada data peminjaman pada filter ini.</p>
                    <p class="mt-1 text-sm text-gray-400">Semua antrean proses peminjaman akan tampil beserta garis statusnya di sini.</p>
                </div>
                @endforelse
            </div>

            @if($peminjamans->hasPages())
            <div class="mt-6">
                {{ $peminjamans->links() }}
            </div>
            @endif
        </div>

        {{-- ================================================================= --}}
        {{-- MODE 2: TAMPILAN DASHBOARD KALENDER JADWAL WAKTU PEMINJAMAN       --}}
        {{-- ================================================================= --}}
        <div x-show="viewMode === 'calendar'" x-cloak class="space-y-6">

            {{-- Toolbar Kalender --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 sm:p-5">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    {{-- Navigasi Bulan --}}
                    <div class="flex items-center gap-2.5">
                        <button type="button" @click="prevMonth()" title="Bulan Sebelumnya"
                            class="p-2 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>

                        <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-gray-100 min-w-[175px] text-center"
                            x-text="monthTitle"></h2>

                        <button type="button" @click="nextMonth()" title="Bulan Berikutnya"
                            class="p-2 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>

                        <button type="button" @click="goToday()"
                            class="ml-1 px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 transition">
                            Hari Ini
                        </button>
                    </div>

                    {{-- Filter Status Jadwal Peminjaman --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="calendarStatus = 'all'"
                            :class="calendarStatus === 'all' ? 'bg-gray-800 text-white dark:bg-gray-600' : 'bg-gray-100 text-gray-600 dark:bg-gray-700/60 dark:text-gray-300'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            Semua Jadwal
                        </button>

                        <button type="button" @click="calendarStatus = 'menunggu'"
                            :class="calendarStatus === 'menunggu' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            Menunggu ACC
                        </button>

                        <button type="button" @click="calendarStatus = 'disetujui'"
                            :class="calendarStatus === 'disetujui' ? 'bg-sky-600 text-white' : 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            Disetujui
                        </button>

                        <button type="button" @click="calendarStatus = 'dipinjam'"
                            :class="calendarStatus === 'dipinjam' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            Sedang Dipinjam
                        </button>

                        <button type="button" @click="calendarStatus = 'selesai'"
                            :class="calendarStatus === 'selesai' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Selesai
                        </button>
                    </div>
                </div>
            </div>

            {{-- Grid Kalender Bulanan dengan Garis Spanning Multi-Hari --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <div style="min-width: 780px;">
                        {{-- Header Nama Hari --}}
                        <div style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr));"
                            class="bg-gray-50 dark:bg-gray-900/60 border-b border-gray-200 dark:border-gray-700">
                            <template x-for="dayName in ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']" :key="dayName">
                                <div class="py-3 text-center text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"
                                    x-text="dayName"></div>
                            </template>
                        </div>

                        {{-- Baris Per Minggu (7 Kolom per Minggu) --}}
                        <div class="divide-y divide-gray-200 dark:divide-gray-700">
                            <template x-for="(week, wIdx) in calendarWeeks" :key="'week-' + wIdx">
                                <div style="position: relative; display: grid; grid-template-columns: repeat(7, minmax(0, 1fr));">

                                    {{-- Lapisan 1: 7 Kotak Tanggal Background (Bisa Diklik) --}}
                                    <template x-for="cell in week.days" :key="cell.date">
                                        <div @click="selectedDate = cell.date"
                                            :style="'min-height: ' + Math.max(125, 44 + (week.maxRows * 28)) + 'px;'"
                                            :class="{
                                                 'bg-gray-50/70 dark:bg-gray-900/40 text-gray-400': !cell.isCurrentMonth && selectedDate !== cell.date,
                                                 'bg-white dark:bg-gray-800': cell.isCurrentMonth && selectedDate !== cell.date,
                                                 'bg-indigo-50/60 dark:bg-indigo-950/40 ring-2 ring-inset ring-indigo-500': selectedDate === cell.date
                                             }"
                                            class="border-r last:border-r-0 border-gray-200 dark:border-gray-700 p-2 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/40 transition">

                                            <div class="flex items-center justify-between">
                                                <span :class="cell.isToday
                                                        ? 'bg-indigo-600 text-white font-bold'
                                                        : (cell.isCurrentMonth ? 'text-gray-800 dark:text-gray-200 font-semibold' : 'text-gray-400')"
                                                    class="w-6 h-6 rounded-full flex items-center justify-center text-xs"
                                                    x-text="cell.day"></span>

                                                <span x-show="getEventsForDate(cell.date).length > 0"
                                                    class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300"
                                                    x-text="getEventsForDate(cell.date).length"></span>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Lapisan 2: Garis/Pita Jadwal Menyambung Lintas Hari --}}
                                    <div style="position: absolute; top: 38px; left: 0; right: 0; display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); row-gap: 4px; pointer-events: none; z-index: 5;">
                                        <template x-for="bar in week.bars" :key="bar.key">
                                            <div @click="selectedDate = bar.clickDate"
                                                :style="`grid-column: ${bar.colStart} / span ${bar.colSpan}; grid-row: ${bar.rowIndex}; pointer-events: auto;`"
                                                :title="`${bar.aset} (${bar.peminjam}) : ${bar.start_label} s/d ${bar.end_label}`"
                                                :class="[
                                                     bar.status === 'menunggu' ? 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-900/75 dark:text-amber-100 dark:border-amber-600' :
                                                     bar.status === 'disetujui' ? 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-900/75 dark:text-sky-100 dark:border-sky-600' :
                                                     bar.status === 'dipinjam' ? 'bg-indigo-100 text-indigo-900 border-indigo-300 dark:bg-indigo-900/80 dark:text-indigo-100 dark:border-indigo-500' :
                                                     'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-900/75 dark:text-emerald-100 dark:border-emerald-600',
                                                     bar.isStart ? 'ml-1.5 rounded-l-md border-l-4' : 'ml-0 rounded-l-none border-l-0',
                                                     bar.isEnd ? 'mr-1.5 rounded-r-md border-r' : 'mr-0 rounded-r-none border-r-0'
                                                 ]"
                                                class="h-[24px] px-2 border-y flex items-center gap-1.5 text-[11px] leading-none cursor-pointer shadow-2xs hover:brightness-95 transition overflow-hidden whitespace-nowrap">
                                                <span x-show="bar.isStart" class="font-mono font-semibold shrink-0" x-text="bar.start_time"></span>
                                                <span class="font-bold truncate" x-text="bar.aset"></span>
                                                <span class="opacity-75 truncate hidden sm:inline" x-text="'• ' + bar.peminjam"></span>
                                                <span x-show="bar.isEnd && bar.isMultiDay" class="ml-auto font-mono text-[10px] opacity-80 shrink-0" x-text="'s/d ' + bar.end_time"></span>
                                            </div>
                                        </template>
                                    </div>

                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Panel Rincian Jadwal Waktu Peminjaman pada Tanggal yang Dipilih --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                            Jadwal Waktu Peminjaman — <span class="text-indigo-600 dark:text-indigo-400" x-text="formattedSelectedDate"></span>
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Menampilkan seluruh jadwal mulai hingga selesai yang diajukan peminjam pada tanggal terpilih.
                        </p>
                    </div>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300"
                        x-text="selectedDateEvents.length + ' Jadwal Peminjaman'"></span>
                </div>

                <div class="mt-4 space-y-3">
                    <template x-if="selectedDateEvents.length === 0">
                        <div class="py-8 text-center text-sm text-gray-400 dark:text-gray-500">
                            Tidak ada jadwal peminjaman pada tanggal ini.
                        </div>
                    </template>

                    <template x-for="ev in selectedDateEvents" :key="'detail-' + ev.id">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/40">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-mono font-semibold bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300"
                                        x-text="'#' + ev.kode"></span>

                                    <span :class="{
                                            'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300': ev.status === 'menunggu',
                                            'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-300': ev.status === 'disetujui',
                                            'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300': ev.status === 'dipinjam',
                                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300': ev.status === 'selesai' || ev.status === 'selesai_catatan'
                                          }"
                                        class="px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize"
                                        x-text="ev.status.replace('_', ' ')"></span>

                                    <span class="text-xs text-gray-500 dark:text-gray-400" x-text="ev.kategori"></span>
                                </div>

                                <div class="text-base font-bold text-gray-900 dark:text-gray-100">
                                    <span x-text="ev.aset"></span>
                                    <span class="text-xs font-mono font-normal text-gray-400" x-text="'(' + ev.kode_aset + ')'"></span>
                                </div>

                                <div class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                                    Peminjam: <strong class="text-gray-800 dark:text-gray-200" x-text="ev.peminjam"></strong>
                                    <span class="mx-1.5">•</span>
                                    Jadwal Input: <strong class="text-indigo-700 dark:text-indigo-300" x-text="ev.start_label"></strong> s/d <strong class="text-indigo-700 dark:text-indigo-300" x-text="ev.end_label"></strong>
                                </div>

                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    Keperluan: <span x-text="ev.keperluan"></span>
                                </div>
                            </div>

                            <div class="shrink-0">
                                <a :href="ev.detail_url"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-medium rounded-lg transition">
                                    Detail Log
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

        </div>

        <script>
            function peminjamanDashboard(events, initialView) {
                const today = new Date();
                const formatYMD = (y, m, d) => `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const todayStr = formatYMD(today.getFullYear(), today.getMonth(), today.getDate());

                return {
                    viewMode: initialView || 'list',
                    events: events || [],
                    calendarStatus: 'all',
                    currentYear: today.getFullYear(),
                    currentMonth: today.getMonth(),
                    selectedDate: todayStr,

                    setView(mode) {
                        this.viewMode = mode;
                        const url = new URL(window.location);
                        url.searchParams.set('view', mode);
                        window.history.replaceState({}, '', url);
                    },

                    prevMonth() {
                        if (this.currentMonth === 0) {
                            this.currentMonth = 11;
                            this.currentYear--;
                        } else {
                            this.currentMonth--;
                        }
                    },

                    nextMonth() {
                        if (this.currentMonth === 11) {
                            this.currentMonth = 0;
                            this.currentYear++;
                        } else {
                            this.currentMonth++;
                        }
                    },

                    goToday() {
                        const now = new Date();
                        this.currentYear = now.getFullYear();
                        this.currentMonth = now.getMonth();
                        this.selectedDate = formatYMD(now.getFullYear(), now.getMonth(), now.getDate());
                    },

                    get monthTitle() {
                        const months = [
                            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
                        ];
                        return `${months[this.currentMonth]} ${this.currentYear}`;
                    },

                    get formattedSelectedDate() {
                        if (!this.selectedDate) return '';
                        const [y, m, d] = this.selectedDate.split('-').map(Number);
                        const months = [
                            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
                        ];
                        return `${d} ${months[m - 1]} ${y}`;
                    },

                    get filteredEvents() {
                        return this.events.filter(ev => {
                            if (this.calendarStatus === 'all') return true;
                            if (this.calendarStatus === 'selesai') {
                                return ['selesai', 'selesai_catatan'].includes(ev.status);
                            }
                            return ev.status === this.calendarStatus;
                        });
                    },

                    get calendarWeeks() {
                        const firstDayOfMonth = new Date(this.currentYear, this.currentMonth, 1);
                        const startOffset = (firstDayOfMonth.getDay() + 6) % 7;
                        const daysInMonth = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
                        const daysInPrevMonth = new Date(this.currentYear, this.currentMonth, 0).getDate();

                        const totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;
                        const cells = [];

                        for (let i = 0; i < totalCells; i++) {
                            let year = this.currentYear;
                            let month = this.currentMonth;
                            let day;
                            let isCurrentMonth = true;

                            if (i < startOffset) {
                                day = daysInPrevMonth - startOffset + i + 1;
                                month--;
                                if (month < 0) {
                                    month = 11;
                                    year--;
                                }
                                isCurrentMonth = false;
                            } else if (i >= startOffset + daysInMonth) {
                                day = i - (startOffset + daysInMonth) + 1;
                                month++;
                                if (month > 11) {
                                    month = 0;
                                    year++;
                                }
                                isCurrentMonth = false;
                            } else {
                                day = i - startOffset + 1;
                            }

                            const dateStr = formatYMD(year, month, day);
                            cells.push({
                                day,
                                date: dateStr,
                                isCurrentMonth,
                                isToday: dateStr === todayStr
                            });
                        }

                        // Bagi menjadi per minggu (7 hari) dan susun pita event multi-hari
                        const weeks = [];
                        for (let w = 0; w < cells.length; w += 7) {
                            const weekDays = cells.slice(w, w + 7);
                            const weekStart = weekDays[0].date;
                            const weekEnd = weekDays[6].date;

                            // Cari semua event yang beririsan dengan minggu ini
                            const weekEvents = this.filteredEvents
                                .filter(ev => ev.start_date <= weekEnd && ev.end_date >= weekStart)
                                .sort((a, b) => {
                                    if (a.start_date !== b.start_date) return a.start_date.localeCompare(b.start_date);
                                    return b.end_date.localeCompare(a.end_date);
                                });

                            // Algoritma lane/slot agar pita multi-hari tidak bertumpuk
                            const laneEndCols = [];
                            const bars = [];

                            weekEvents.forEach(ev => {
                                const clampedStart = ev.start_date < weekStart ? weekStart : ev.start_date;
                                const clampedEnd = ev.end_date > weekEnd ? weekEnd : ev.end_date;

                                const startIdx = weekDays.findIndex(d => d.date === clampedStart);
                                const endIdx = weekDays.findIndex(d => d.date === clampedEnd);

                                if (startIdx === -1 || endIdx === -1) return;

                                let lane = 0;
                                while (laneEndCols[lane] !== undefined && laneEndCols[lane] >= startIdx) {
                                    lane++;
                                }
                                laneEndCols[lane] = endIdx;

                                const times = (ev.time_range || '').split(' - ');

                                bars.push({
                                    ...ev,
                                    key: `${ev.id}-w${w}`,
                                    colStart: startIdx + 1,
                                    colSpan: (endIdx - startIdx) + 1,
                                    rowIndex: lane + 1,
                                    isStart: ev.start_date >= weekStart,
                                    isEnd: ev.end_date <= weekEnd,
                                    isMultiDay: ev.start_date !== ev.end_date,
                                    start_time: times[0] || '',
                                    end_time: times[1] || '',
                                    clickDate: clampedStart
                                });
                            });

                            weeks.push({
                                days: weekDays,
                                bars,
                                maxRows: laneEndCols.length
                            });
                        }

                        return weeks;
                    },

                    getEventsForDate(dateStr) {
                        return this.filteredEvents.filter(ev => dateStr >= ev.start_date && dateStr <= ev.end_date);
                    },

                    get selectedDateEvents() {
                        return this.getEventsForDate(this.selectedDate);
                    }
                };
            }
        </script>
</x-app-layout>