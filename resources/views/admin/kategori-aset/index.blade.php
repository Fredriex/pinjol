<x-app-layout>
    <div x-data="{
        openCreate: false,
        openEdit: false,
        openDelete: false,
        submitting: false,
        editUrl: '',
        deleteUrl: '',
        form: {
            kode_kategori: '',
            nama_kategori: '',
            deskripsi: ''
        },
        deleteName: '',
        triggerEdit(item, url) {
            this.form.kode_kategori = item.kode_kategori;
            this.form.nama_kategori = item.nama_kategori;
            this.form.deskripsi = item.deskripsi ?? '';
            this.editUrl = url;
            this.openEdit = true;
        },
        triggerDelete(name, url) {
            this.deleteName = name;
            this.deleteUrl = url;
            this.openDelete = true;
        }
    }" class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header Halaman --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Master Kategori Aset</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kelola pengelompokan fasilitas ruangan dan barang inventaris kampus.</p>
            </div>
            <button @click="form = { kode_kategori: '{{ $nextKode }}', nama_kategori: '', deskripsi: '' }; openCreate = true"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Kategori
            </button>
        </div>

        {{-- Notifikasi Toast / Alert --}}
        @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
            class="mb-4 flex items-center justify-between px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-900/30 dark:border-emerald-800 dark:text-emerald-300 text-sm">
            <span>{{ session('success') }}</span>
            <button @click="show = false" class="text-emerald-600 hover:text-emerald-800 font-bold">&times;</button>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-4 flex items-center justify-between px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-800 dark:bg-red-900/30 dark:border-red-800 dark:text-red-300 text-sm">
            <span>{{ session('error') }}</span>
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

        {{-- Pencarian --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4 mb-6">
            <form method="GET" action="{{ route('admin.kategori-aset.index') }}" class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari kode (KAT-001) atau nama kategori..."
                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium rounded-lg hover:bg-gray-700 transition">
                        Cari
                    </button>
                    @if(request()->filled('search'))
                    <a href="{{ route('admin.kategori-aset.index') }}" class="px-4 py-2 bg-gray-100 dark:bg-gray-900 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-200 transition">
                        Reset
                    </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tabel Data Kategori --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/50">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Kode</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Nama Kategori</th>
                            <th class="px-6 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Jumlah Aset</th>
                            <th class="px-6 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Status</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($kategoris as $kategori)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-semibold text-indigo-600 dark:text-indigo-400">
                                {{ $kategori->kode_kategori }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $kategori->nama_kategori }}</div>
                                @if($kategori->deskripsi)
                                <div class="text-xs text-gray-500 dark:text-gray-400 line-clamp-1 mt-0.5">{{ $kategori->deskripsi }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-700 dark:text-gray-300">
                                <span class="font-semibold">{{ $kategori->asets_count }}</span> unit
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <form action="{{ route('admin.kategori-aset.toggle-status', $kategori) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="Klik untuk ubah status"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium transition
                                        {{ $kategori->is_active
                                            ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200 dark:bg-emerald-900/40 dark:text-emerald-300'
                                            : 'bg-red-100 text-red-800 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300' }}">
                                        {{ $kategori->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="{{ route('admin.kategori-aset.show', $kategori) }}"
                                    class="text-emerald-600 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300 font-semibold">
                                    Detail
                                </a>
                                <button @click='triggerEdit(@json($kategori), "{{ route("admin.kategori-aset.update", $kategori) }}")'
                                    class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300">
                                    Ubah
                                </button>
                                <button @click='triggerDelete("{{ $kategori->nama_kategori }}", "{{ route("admin.kategori-aset.destroy", $kategori) }}")'
                                    class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Belum ada data kategori aset. Klik tombol <strong>Tambah Kategori</strong> untuk memulai.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($kategoris->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $kategoris->links() }}
            </div>
            @endif
        </div>

        {{-- MODAL TAMBAH KATEGORI --}}
        <div x-show="openCreate" x-cloak @keydown.escape.window="openCreate = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.outside="openCreate = false" class="bg-white dark:bg-gray-800 rounded-xl max-w-md w-full p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-4">Tambah Kategori Aset</h3>
                <form action="{{ route('admin.kategori-aset.store') }}" method="POST" @submit="submitting = true" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kode Kategori (Otomatis)</label>
                        <input type="text" value="{{ $nextKode }}" readonly
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-sm font-mono font-semibold cursor-not-allowed">
                        <p class="mt-1 text-xs text-gray-400">Kode akan dibuat otomatis secara berurutan saat disimpan.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Kategori <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_kategori" placeholder="Contoh: Ruang Laboratorium / Proyektor" required
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" placeholder="Keterangan singkat kategori..."
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="openCreate = false" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 disabled:opacity-50">
                            <span x-show="!submitting">Simpan</span>
                            <span x-show="submitting">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL UBAH KATEGORI --}}
        <div x-show="openEdit" x-cloak @keydown.escape.window="openEdit = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.outside="openEdit = false" class="bg-white dark:bg-gray-800 rounded-xl max-w-md w-full p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-4">Ubah Kategori Aset</h3>
                <form :action="editUrl" method="POST" @submit="submitting = true" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kode Kategori</label>
                        <input type="text" x-model="form.kode_kategori" readonly
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-sm font-mono font-semibold cursor-not-allowed">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Kategori <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_kategori" x-model="form.nama_kategori" required
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" x-model="form.deskripsi"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="openEdit = false" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 disabled:opacity-50">
                            <span x-show="!submitting">Simpan Perubahan</span>
                            <span x-show="submitting">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL KONFIRMASI HAPUS --}}
        <div x-show="openDelete" x-cloak @keydown.escape.window="openDelete = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.outside="openDelete = false" class="bg-white dark:bg-gray-800 rounded-xl max-w-sm w-full p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Konfirmasi Hapus</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Apakah Anda yakin ingin menghapus kategori <strong x-text="deleteName" class="text-gray-900 dark:text-gray-100"></strong>? Tindakan ini tidak dapat dibatalkan.
                </p>
                <form :action="deleteUrl" method="POST" class="mt-5 flex justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="openDelete = false" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>