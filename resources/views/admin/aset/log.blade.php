<x-app-layout>
    @php
        $namaAset = $aset->nama_aset ?? $aset->nama ?? 'Fasilitas / Aset #' . $aset->getKey();
        $kodeAset = $aset->kode_aset ?? $aset->kode ?? '-';
        $kategoriNama = $aset->kategoriAset?->nama_kategori ?? 'Belum berkategori';
        $infoKondisi = $aset->kondisi ?? $aset->status ?? null;
    @endphp

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Navigasi Kembali & Header Aset --}}
        <div class="mb-6">
            <a href="{{ route('admin.aset.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 transition mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Kembali ke Kelola Aset
            </a>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">
                                {{ $kodeAset }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300">
                                Kategori: {{ $kategoriNama }}
                            </span>
                            @if($infoKondisi)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                    {{ ucfirst($infoKondisi) }}
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">
                            Log Peminjaman: {{ $namaAset }}
                        </h1>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Riwayat penggunaan, peminjam, jadwal, serta status pengembalian aset ini.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kartu Ringkasan Statistik Aset --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <a href="{{ route('admin.aset.log', ['aset' => $aset->getKey(), 'status' => 'semua']) }}"
                class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:border-indigo-400 transition">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Peminjaman</div>
                <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['total'] }}</div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Seluruh riwayat pengajuan</p>
            </a>

            <a href="{{ route('admin.aset.log', ['aset' => $aset->getKey(), 'status' => 'menunggu']) }}"
                class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:border-amber-400 transition">
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Antrean / Disetujui</div>
                <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['menunggu'] }}</div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Menunggu & siap serah terima</p>
            </a>

            <a href="{{ route('admin.aset.log', ['aset' => $aset->getKey(), 'status' => 'dipinjam']) }}"
                class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:border-sky-400 transition">
                <div class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Sedang Dipinjam</div>
                <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['dipinjam'] }}</div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Aktif digunakan saat ini</p>
            </a>

            <a href="{{ route('admin.aset.log', ['aset' => $aset->getKey(), 'status' => 'selesai']) }}"
                class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:border-emerald-400 transition">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Selesai Dikembalikan</div>
                <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['selesai'] }}</div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Transaksi tuntas</p>
            </a>
        </div>

        {{-- Filter & Pencarian Peminjam --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 mb-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                @php $currentStatus = request('status', 'semua'); @endphp
                <div class="flex flex-wrap gap-1.5">
                    @foreach([
                        'semua'     => 'Semua Riwayat',
                        'menunggu'  => 'Menunggu',
                        'disetujui' => 'Disetujui',
                        'dipinjam'  => 'Sedang Dipinjam',
                        'selesai'   => 'Selesai / Ditolak',
                    ] as $key => $label)
                        <a href="{{ route('admin.aset.log', array_merge(['aset' => $aset->getKey()], request()->except('page'), ['status' => $key])) }}"
                            class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-medium transition
                            {{ $currentStatus === $key
                                ? 'bg-indigo-600 text-white shadow-sm'
                                : 'bg-gray-100 dark:bg-gray-700/60 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('admin.aset.log', $aset->getKey()) }}" class="flex gap-2">
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama peminjam..."
                        class="w-full sm:w-64 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <button type="submit" class="px-4 py-2 bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium rounded-lg hover:bg-gray-700 transition">
                        Cari
                    </button>
                </form>
            </div>
        </div>

        {{-- Tabel Log Peminjaman Aset --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/50">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Kode Transaksi</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Peminjam</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Jadwal Peminjaman</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Keperluan</th>
                            <th class="px-6 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Status</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($peminjamans as $item)
                            @php
                                $status = strtolower($item->status_pengajuan ?? 'menunggu');
                                $kodeTrx = $item->kode_peminjaman ?? 'PMJ-' . str_pad($item->getKey(), 4, '0', STR_PAD_LEFT);
                                $tglMulai = $item->tanggal_pinjam ?? $item->tgl_mulai ?? $item->tanggal_pengajuan ?? null;
                                $tglKembali = $item->tanggal_kembali ?? $item->tgl_selesai ?? null;

                                $badgeClass = match ($status) {
                                    'disetujui'       => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300',
                                    'dipinjam'        => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300',
                                    'selesai'         => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                                    'selesai_catatan' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                                    'ditolak'         => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                                    default           => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-semibold text-gray-900 dark:text-gray-100">
                                    #{{ $kodeTrx }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $item->user->name ?? 'Civitas Akademika' }}
                                    </div>
                                    @if(!empty($item->user->email))
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $item->user->email }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-700 dark:text-gray-300">
                                    <div>
                                        <span class="text-gray-400">Mulai:</span>
                                        <strong>{{ $tglMulai ? \Carbon\Carbon::parse($tglMulai)->format('d M Y, H:i') : '-' }}</strong>
                                    </div>
                                    <div class="mt-0.5">
                                        <span class="text-gray-400">Selesai:</span>
                                        <strong>{{ $tglKembali ? \Carbon\Carbon::parse($tglKembali)->format('d M Y, H:i') : '-' }}</strong>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400 max-w-xs">
                                    <div class="line-clamp-2">{{ $item->keperluan ?? $item->tujuan ?? '-' }}</div>
                                    @if(!empty($item->catatan_penolakan))
                                        <div class="mt-1 text-xs text-red-500">Alasan tolak: {{ $item->catatan_penolakan }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize {{ $badgeClass }}">
                                        {{ str_replace('_', ' ', $status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="{{ route('admin.peminjaman.show', $item->getKey()) }}"
                                        class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300 font-semibold">
                                        Detail Status
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Belum ada riwayat peminjaman untuk aset <strong>{{ $namaAset }}</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($peminjamans->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $peminjamans->links() }}
            </div>
            @endif
        </div>

    </div>
</x-app-layout>