<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                    Kelola Pengguna
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Kelola akun peminjam, nomor kontak WhatsApp, kualifikasi SIM, serta status dinas supir kampus.
                </p>
            </div>

            <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-create-user'))"
                    class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow-sm transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah User
            </button>
        </div>
    </x-slot>

    @php
        $inputCls = 'block w-full rounded-xl text-sm bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 py-2 px-3';
        $labelCls = 'block text-[11px] font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1';
    @endphp

    <div class="py-8"
         x-data="userManager()"
         @open-create-user.window="openCreate()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            @if(session('success'))
                <div class="rounded-xl bg-emerald-500/15 border border-emerald-500/30 p-4 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="rounded-xl bg-red-500/15 border border-red-500/30 p-4 text-xs font-semibold text-red-700 dark:text-red-300">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl bg-red-500/15 border border-red-500/30 p-4 text-xs text-red-700 dark:text-red-300 space-y-1">
                    <p class="font-bold">Gagal menyimpan data pengguna:</p>
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Filter & Pencarian --}}
            <form method="GET" action="{{ route('admin.users.index') }}"
                  class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-4 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari nama, NIM/NIP/ID Supir, unit, atau nomor HP..."
                           class="block w-full rounded-xl text-sm bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 py-2 px-3.5">
                </div>

                <select name="role"
                        onchange="this.form.submit()"
                        style="min-width: 170px;"
                        class="rounded-xl text-sm bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 py-2 px-3">
                    <option value="">Semua Role</option>
                    @foreach(['Peminjam', 'Supir', 'Petugas', 'Admin', 'Pimpinan'] as $r)
                        <option value="{{ $r }}" {{ strtolower($role) === strtolower($r) ? 'selected' : '' }}>
                            {{ $r }}
                        </option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition">
                        Cari
                    </button>

                    @if($search !== '' || $role !== '')
                        <a href="{{ route('admin.users.index') }}"
                           class="px-3.5 py-2 rounded-xl text-xs font-bold bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600 transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form> 

            {{-- Tabel Pengguna --}}
            <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-900/70 text-gray-500 dark:text-gray-400 uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-5 py-3.5 text-left font-bold">Identitas &amp; Nama</th>
                                <th class="px-5 py-3.5 text-left font-bold">Role &amp; Unit</th>
                                <th class="px-5 py-3.5 text-left font-bold">Kontak WhatsApp</th>
                                <th class="px-5 py-3.5 text-left font-bold">Info Armada / Status</th>
                                <th class="px-5 py-3.5 text-right font-bold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/70">
                            @forelse($users as $u)
                                @php
                                    $userPayload = [
                                        'id'              => $u->id_user,
                                        'identitas'       => $u->identitas,
                                        'nama_lengkap'    => $u->nama_lengkap,
                                        'unit_organisasi' => $u->unit_organisasi ?? '',
                                        'role'            => ucfirst(strtolower((string) $u->role)),
                                        'no_hp'           => $u->no_hp ?? '',
                                        'jenis_sim'       => $u->jenis_sim ?? 'SIM A',
                                        'status_supir'    => $u->status_supir ?? 'Siap Tugas',
                                        'is_banned'       => (bool) $u->is_banned,
                                    ];
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/40 transition">
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ $u->nama_lengkap }}</p>
                                        <span class="font-mono text-[11px] text-gray-500 dark:text-gray-400">{{ $u->identitas }}</span>
                                    </td>

                                    <td class="px-5 py-3.5 space-y-1">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-md text-[11px] font-bold
                                            {{ strtolower($u->role) === 'supir'
                                                ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/30'
                                                : (strtolower($u->role) === 'admin'
                                                    ? 'bg-purple-500/15 text-purple-700 dark:text-purple-300 border border-purple-500/30'
                                                    : 'bg-gray-500/15 text-gray-700 dark:text-gray-300 border border-gray-500/30') }}">
                                            {{ $u->role }}
                                        </span>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $u->unit_organisasi ?? '-' }}</p>
                                    </td>

                                    <td class="px-5 py-3.5">
                                        @if(!empty($u->no_hp))
                                            <span class="font-mono font-semibold text-emerald-700 dark:text-emerald-300">
                                                {{ $u->no_hp }}
                                            </span>
                                        @else
                                            <span class="text-[11px] italic text-amber-600 dark:text-amber-400">
                                                Belum diisi
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-3.5">
                                        @if(strtolower((string) $u->role) === 'supir')
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/30">
                                                    {{ $u->jenis_sim ?? 'SIM A' }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded text-[11px] font-bold
                                                    {{ $u->status_supir === 'Siap Tugas'
                                                        ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30'
                                                        : 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30' }}">
                                                    {{ $u->status_supir ?? 'Siap Tugas' }}
                                                </span>
                                            </div>
                                        @elseif($u->is_banned)
                                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-red-500/15 text-red-700 dark:text-red-300 border border-red-500/30">
                                                Akun Diblokir
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                                                Aktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        @once
                                            <style>
                                                .aksi-icon-btn {
                                                    display: inline-flex;
                                                    align-items: center;
                                                    justify-content: center;
                                                    padding: 0.45rem;
                                                    border-radius: 0.5rem;
                                                    transition: background-color 0.15s ease, transform 0.15s ease, opacity 0.15s ease;
                                                }
                                                .aksi-icon-btn:hover { transform: scale(1.08); }
                                                .aksi-icon-btn:active { transform: scale(0.95); }
                                                .aksi-wa { color: #34d399; }
                                                .aksi-wa:hover { background-color: rgba(52, 211, 153, 0.12); }
                                                .aksi-edit { color: #818cf8; }
                                                .aksi-edit:hover { background-color: rgba(129, 140, 248, 0.12); }
                                                .aksi-del { color: #fb7185; }
                                                .aksi-del:hover { background-color: rgba(251, 113, 133, 0.12); }
                                            </style>
                                        @endonce

                                        @php
                                            $rawHpUser = preg_replace('/[^0-9]/', '', (string) ($u->no_hp ?? ''));
                                            if (str_starts_with($rawHpUser, '0')) {
                                                $waUser = '62' . substr($rawHpUser, 1);
                                            } elseif (str_starts_with($rawHpUser, '8')) {
                                                $waUser = '62' . $rawHpUser;
                                            } else {
                                                $waUser = $rawHpUser;
                                            }
                                        @endphp

                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            {{-- Logo WhatsApp Saja --}}
                                            @if(!empty($waUser))
                                                <a href="https://wa.me/{{ $waUser }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   title="Chat WhatsApp ({{ $u->no_hp }})"
                                                   aria-label="Chat WhatsApp {{ $u->nama_lengkap }}"
                                                   class="aksi-icon-btn aksi-wa">
                                                    <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/>
                                                    </svg>
                                                </a>
                                            @endif

                                            {{-- Ikon Pensil Edit --}}
                                            <button type="button"
                                                    @click='openEdit(@json($userPayload))'
                                                    title="Edit {{ $u->nama_lengkap }}"
                                                    aria-label="Edit {{ $u->nama_lengkap }}"
                                                    class="aksi-icon-btn aksi-edit">
                                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                </svg>
                                            </button>

                                            {{-- Ikon Tempat Sampah Hapus --}}
                                            @if((int) $u->id_user !== (int) auth()->id())
                                                <form action="{{ route('admin.users.destroy', $u->id_user) }}" method="POST"
                                                      class="inline-flex m-0"
                                                      onsubmit="return confirm('Hapus pengguna {{ $u->nama_lengkap }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            title="Hapus {{ $u->nama_lengkap }}"
                                                            aria-label="Hapus {{ $u->nama_lengkap }}"
                                                            class="aksi-icon-btn aksi-del">
                                                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @else
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-gray-500 dark:text-gray-400">
                                        Tidak ada data pengguna yang sesuai pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- ========================================================= --}}
        {{-- MODAL TAMBAH & EDIT PENGGUNA (PEMINJAM / SUPIR / PETUGAS) --}}
        {{-- ========================================================= --}}
        <div x-show="modalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div @click.outside="modalOpen = false"
                 class="w-full max-w-lg rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden">

                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="text-base font-extrabold dark:text-white"
                        x-text="isEdit ? 'Edit Data Pengguna: ' + form.nama_lengkap : 'Tambah Pengguna'"></h3>
                    <button type="button" @click="modalOpen = false"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form :action="formAction" method="POST" class="p-6 space-y-4">
                    @csrf
                    <template x-if="isEdit">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="{{ $labelCls }}">Role Akun</label>
                            <select name="role" x-model="form.role" class="{{ $inputCls }}">
                                <option value="Peminjam">Peminjam</option>
                                <option value="Supir">Supir</option>
                                <option value="Petugas">Petugas</option>
                                <option value="Admin">Admin</option>
                                <option value="Pimpinan">Pimpinan</option>
                            </select>
                        </div>

                        <div>
                            <label class="{{ $labelCls }}">NIM / NIP / Kode Supir</label>
                            <input type="text" name="identitas" x-model="form.identitas" required
                                   placeholder="Contoh: 2208201001 atau DRV-004"
                                   class="{{ $inputCls }}">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="{{ $labelCls }}">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" x-model="form.nama_lengkap" required
                                   class="{{ $inputCls }}">
                        </div>

                        <div>
                            <label class="{{ $labelCls }}">Nomor HP / WhatsApp</label>
                            <input type="text" name="no_hp" x-model="form.no_hp"
                                   placeholder="Contoh: 081234567890"
                                   class="{{ $inputCls }}">
                        </div>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}">Unit / Program Studi / Pool</label>
                        <input type="text" name="unit_organisasi" x-model="form.unit_organisasi"
                               placeholder="Contoh: S1 Sistem Informasi / Pool Kendaraan Sarpras"
                               class="{{ $inputCls }}">
                    </div>

                    {{-- Field Khusus Supir --}}
                    <div x-show="form.role === 'Supir'" x-cloak
                         class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-3.5 rounded-xl bg-indigo-500/10 border border-indigo-500/30">
                        <div>
                            <label class="{{ $labelCls }}">Kualifikasi SIM</label>
                            <select name="jenis_sim" x-model="form.jenis_sim"
                                    :disabled="form.role !== 'Supir'"
                                    class="{{ $inputCls }}">
                                <option value="SIM A">SIM A (Mobil Penumpang)</option>
                                <option value="SIM B1">SIM B1 (Minibus / Hiace)</option>
                                <option value="SIM B2">SIM B2 (Bus / Kendaraan Berat)</option>
                            </select>
                        </div>

                        <div>
                            <label class="{{ $labelCls }}">Status Dinas Supir</label>
                            <select name="status_supir" x-model="form.status_supir"
                                    :disabled="form.role !== 'Supir'"
                                    class="{{ $inputCls }}">
                                <option value="Siap Tugas">Siap Tugas</option>
                                <option value="Libur">Libur</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}">
                            Password <span class="normal-case font-normal text-gray-400" x-show="isEdit">(Kosongkan jika tidak ingin mengganti password)</span>
                        </label>
                        <input type="password" name="password" :required="!isEdit"
                               placeholder="Minimal 6 karakter"
                               class="{{ $inputCls }}">
                    </div>

                    <div x-show="isEdit" class="flex items-center gap-2 pt-1">
                        <input id="is_banned" type="checkbox" name="is_banned" value="1"
                               x-model="form.is_banned"
                               class="rounded text-red-600 focus:ring-red-500">
                        <label for="is_banned" class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Blokir akses pengajuan peminjaman akun ini
                        </label>
                    </div>

                    <div class="pt-3 border-t border-gray-100 dark:border-gray-700 flex items-center justify-end gap-2">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm">
                            Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function userManager() {
            return {
                modalOpen: false,
                isEdit: false,
                baseUpdateUrl: "{{ url('/admin/users') }}",
                storeUrl: "{{ route('admin.users.store') }}",
                form: {
                    id: null,
                    identitas: '',
                    nama_lengkap: '',
                    unit_organisasi: '',
                    role: 'Peminjam',
                    no_hp: '',
                    jenis_sim: 'SIM A',
                    status_supir: 'Siap Tugas',
                    is_banned: false,
                },

                get formAction() {
                    return this.isEdit ? `${this.baseUpdateUrl}/${this.form.id}` : this.storeUrl;
                },

                openCreate() {
                    this.isEdit = false;
                    this.form = {
                        id: null,
                        identitas: '',
                        nama_lengkap: '',
                        unit_organisasi: '',
                        role: 'Peminjam',
                        no_hp: '',
                        jenis_sim: 'SIM A',
                        status_supir: 'Siap Tugas',
                        is_banned: false,
                    };
                    this.modalOpen = true;
                },

                openEdit(user) {
                    this.isEdit = true;
                    this.form = {
                        id: user.id,
                        identitas: user.identitas || '',
                        nama_lengkap: user.nama_lengkap || '',
                        unit_organisasi: user.unit_organisasi || '',
                        role: user.role || 'Peminjam',
                        no_hp: user.no_hp || '',
                        jenis_sim: user.jenis_sim || 'SIM A',
                        status_supir: user.status_supir || 'Siap Tugas',
                        is_banned: Boolean(user.is_banned),
                    };
                    this.modalOpen = true;
                }
            };
        }
    </script>
</x-app-layout>