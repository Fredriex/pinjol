<x-app-layout>
    <div x-data="{
        openAssign: false,
        openRemove: false,
        searchAvailable: '',
        searchAssigned: '',
        removeUrl: '',
        removeName: '',
        triggerRemove(name, url) {
            this.removeName = name;
            this.removeUrl = url;
            this.openRemove = true;
        }
    }" class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Navigasi Kembali & Header --}}
        <div class="mb-6">
            <a href="{{ route('admin.kategori-aset.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 transition mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Daftar Kategori
            </a>

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">
                                {{ $kategoriAset->kode_kategori }}
                            </span>
                            @if($kategoriAset->is_active)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                Aktif
                            </span>
                            @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">
                                Nonaktif
                            </span>
                            @endif
                        </div>
                        <h1 class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">
                            {{ $kategoriAset->nama_kategori }}
                        </h1>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ $kategoriAset->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <div class="px-4 py-2 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 text-center">
                            <div class="text-xs text-gray-500 dark:text-gray-400">Total Aset</div>
                            <div class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $kategoriAset->asets->count() }}</div>
                        </div>

                        <button @click="searchAvailable = ''; openAssign = true"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Masukkan Aset
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Alert Feedback --}}
        @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
            class="mb-4 flex items-center justify-between px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-900/30 dark:border-emerald-800 dark:text-emerald-300 text-sm">
            <span>{{ session('success') }}</span>
            <button @click="show = false" class="text-emerald-600 hover:text-emerald-800 font-bold">&times;</button>
        </div>
        @endif

        @if($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Tabel Daftar Aset dalam Kategori --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                    Daftar Aset dalam Kategori Ini
                </h2>
                <div class="sm:w-72">
                    <input type="text" x-model="searchAssigned" placeholder="Filter aset di tabel ini..."
                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/50">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">No</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Kode / ID Aset</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Nama Aset</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Keterangan / Kondisi</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($kategoriAset->asets as $index => $aset)
                        @php
                        $kodeTampil = $aset->kode_aset ?? $aset->kode ?? $aset->getKey();
                        $namaTampil = $aset->nama_aset ?? $aset->nama ?? 'Aset #' . $aset->getKey();
                        $infoTampil = $aset->kondisi ?? $aset->lokasi ?? $aset->status ?? '-';
                        $searchKeyword = strtolower($kodeTampil . ' ' . $namaTampil . ' ' . $infoTampil);
                        @endphp
                        <tr x-show="searchAssigned === '' || '{{ $searchKeyword }}'.includes(searchAssigned.toLowerCase())"
                            class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-semibold text-gray-900 dark:text-gray-100">
                                {{ $kodeTampil }}
                            </td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $namaTampil }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                                {{ $infoTampil }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button @click='triggerRemove(@json($namaTampil), "{{ route("admin.kategori-aset.remove-aset", [$kategoriAset, $aset->getKey()]) }}")'
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400 dark:hover:bg-red-900/50 transition">
                                    Keluarkan
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Belum ada aset di dalam kategori ini. Klik <strong>Masukkan Aset</strong> untuk menambahkan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- MODAL MASUKKAN ASET KE KATEGORI --}}
        <div x-show="openAssign" x-cloak @keydown.escape.window="openAssign = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.outside="openAssign = false" class="bg-white dark:bg-gray-800 rounded-xl max-w-xl w-full p-6 shadow-xl flex flex-col max-h-[85vh]">
                <div class="flex items-center justify-between pb-3 border-b border-gray-200 dark:border-gray-700">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Masukkan Aset ke Kategori</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Kategori tujuan: <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ $kategoriAset->nama_kategori }} ({{ $kategoriAset->kode_kategori }})</span>
                        </p>
                    </div>
                    <button @click="openAssign = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold">&times;</button>
                </div>

                <form action="{{ route('admin.kategori-aset.assign-aset', $kategoriAset) }}" method="POST" class="flex flex-col flex-1 overflow-hidden mt-4">
                    @csrf

                    {{-- Pencarian Aset Tersedia --}}
                    <div class="mb-3">
                        <input type="text" x-model="searchAvailable" placeholder="Cari nama atau kode aset..."
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    {{-- Daftar Checkbox Aset --}}
                    <div class="flex-1 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-lg divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($availableAsets as $item)
                        @php
                        $kodeItem = $item->kode_aset ?? $item->kode ?? $item->getKey();
                        $namaItem = $item->nama_aset ?? $item->nama ?? 'Aset #' . $item->getKey();
                        $keywordItem = strtolower($kodeItem . ' ' . $namaItem);
                        @endphp
                        <label x-show="searchAvailable === '' || '{{ $keywordItem }}'.includes(searchAvailable.toLowerCase())"
                            class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/40 cursor-pointer">
                            <div class="flex items-center gap-3 min-w-0">
                                <input type="checkbox" name="aset_ids[]" value="{{ $item->getKey() }}"
                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                        {{ $namaItem }}
                                    </div>
                                    <div class="text-xs font-mono text-gray-500 dark:text-gray-400">
                                        {{ $kodeItem }}
                                    </div>
                                </div>
                            </div>
                            <div class="shrink-0">
                                @if($item->kategori)
                                <span class="px-2 py-0.5 rounded text-[11px] bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                    Kategori: {{ $item->kategoriAset?->nama_kategori }} @else
                                    <span class="px-2 py-0.5 rounded text-[11px] bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                        Belum berkategori
                                    </span>
                                    @endif
                            </div>
                        </label>
                        @empty
                        <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                            Semua data aset sudah masuk ke dalam kategori ini.
                        </div>
                        @endforelse
                    </div>

                    <div class="flex justify-end gap-2 pt-4 mt-3 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" @click="openAssign = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200">
                            Batal
                        </button>
                        @if($availableAsets->isNotEmpty())
                        <button type="submit"
                            class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700">
                            Simpan ke Kategori
                        </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL KONFIRMASI KELUARKAN ASET --}}
        <div x-show="openRemove" x-cloak @keydown.escape.window="openRemove = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.outside="openRemove = false" class="bg-white dark:bg-gray-800 rounded-xl max-w-sm w-full p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Keluarkan Aset</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Keluarkan <strong x-text="removeName" class="text-gray-900 dark:text-gray-100"></strong> dari kategori <strong>{{ $kategoriAset->nama_kategori }}</strong>? Data master aset tidak akan terhapus.
                </p>
                <form :action="removeUrl" method="POST" class="mt-5 flex justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="openRemove = false"
                        class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700">
                        Ya, Keluarkan
                    </button>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>