<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                {{ __('Pengaturan Operasional Peminjaman') }}
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Atur jadwal layanan gudang yang berlaku otomatis pada form pengajuan peminjaman.
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/70 p-4 shadow-sm flex items-center gap-3">
                    <div class="shrink-0 flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <p class="text-xs font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
                </div>
            @endif

            {{-- Kartu Pengaturan Jam Operasional Gudang --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200/80 dark:border-gray-700/80 overflow-hidden"
                 x-data="jamOperasionalForm({
                     buka: '{{ old('jam_buka_gudang', $jamBukaGudang) }}',
                     tutup: '{{ old('jam_tutup_gudang', $jamTutupGudang) }}'
                 })">

                <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-start gap-3.5">
                        <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/60">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                                Jam Operasional Gudang
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Peminjam hanya dapat memilih waktu pengambilan dan pengembalian barang di dalam rentang jam ini.
                            </p>
                        </div>
                    </div>

                    <span class="self-start sm:self-center inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                        Aktif: {{ $jamBukaGudang }} – {{ $jamTutupGudang }}
                    </span>
                </div>

                <form action="{{ route('admin.pengaturan.jam-operasional.update') }}" method="POST" class="p-6 space-y-6">
                    @csrf
                    @method('PUT')

                    {{-- Preset Jam Kerja Cepat --}}
                    <div class="space-y-2">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Pilihan Cepat (Preset)
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="buka = '07:30'; tutup = '16:00'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/60 text-gray-700 dark:text-gray-300 hover:border-indigo-400 transition">
                                07:30 – 16:00
                            </button>
                            <button type="button" @click="buka = '08:00'; tutup = '16:00'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/60 text-gray-700 dark:text-gray-300 hover:border-indigo-400 transition">
                                08:00 – 16:00 (Standar)
                            </button>
                            <button type="button" @click="buka = '08:00'; tutup = '17:00'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/60 text-gray-700 dark:text-gray-300 hover:border-indigo-400 transition">
                                08:00 – 17:00
                            </button>
                            <button type="button" @click="buka = '07:00'; tutup = '20:00'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/60 text-gray-700 dark:text-gray-300 hover:border-indigo-400 transition">
                                07:00 – 20:00 (Shift Malam)
                            </button>
                        </div>
                    </div>

                    {{-- Input Jam Buka & Jam Tutup --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="jam_buka_gudang" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                                Jam Buka Gudang
                            </label>
                            <input id="jam_buka_gudang"
                                   type="time"
                                   name="jam_buka_gudang"
                                   x-model="buka"
                                   required
                                   class="block w-full rounded-xl text-sm bg-gray-50 dark:bg-gray-900/80 text-gray-900 dark:text-gray-100 border-gray-200 dark:border-gray-700 focus:border-indigo-500 focus:ring-indigo-500/20 py-2.5 px-3.5">
                            @error('jam_buka_gudang')
                                <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jam_tutup_gudang" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                                Jam Tutup Gudang
                            </label>
                            <input id="jam_tutup_gudang"
                                   type="time"
                                   name="jam_tutup_gudang"
                                   x-model="tutup"
                                   required
                                   class="block w-full rounded-xl text-sm bg-gray-50 dark:bg-gray-900/80 text-gray-900 dark:text-gray-100 border-gray-200 dark:border-gray-700 focus:border-indigo-500 focus:ring-indigo-500/20 py-2.5 px-3.5">
                            @error('jam_tutup_gudang')
                                <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Pratinjau Durasi Layanan --}}
                    <div class="rounded-xl p-3.5 text-xs border"
                         :class="isValid ? 'bg-gray-50 dark:bg-gray-900/60 border-gray-200/80 dark:border-gray-700 text-gray-700 dark:text-gray-300' : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'">
                        <template x-if="isValid">
                            <p>
                                Total durasi layanan gudang per hari: <strong class="text-indigo-600 dark:text-indigo-400" x-text="durasiLayanan"></strong>
                                (<span x-text="buka"></span> s/d <span x-text="tutup"></span>).
                            </p>
                        </template>
                        <template x-if="!isValid">
                            <p class="font-semibold">Jam tutup gudang harus lebih akhir daripada jam buka gudang.</p>
                        </template>
                    </div>

                    <div class="flex items-center justify-end pt-2 border-t border-gray-100 dark:border-gray-700/70">
                        <button type="submit"
                                :disabled="!isValid"
                                class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold py-2.5 px-6 rounded-xl text-sm shadow-sm shadow-indigo-600/30 transition">
                            Simpan Jam Operasional
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

    <script>
        function jamOperasionalForm({ buka, tutup }) {
            return {
                buka: buka || '08:00',
                tutup: tutup || '16:00',

                parseMenit(str) {
                    if (!str || !str.includes(':')) return null;
                    const [h, m] = str.split(':').map(Number);
                    return h * 60 + m;
                },

                get isValid() {
                    const mBuka = this.parseMenit(this.buka);
                    const mTutup = this.parseMenit(this.tutup);
                    return mBuka !== null && mTutup !== null && mTutup > mBuka;
                },

                get durasiLayanan() {
                    if (!this.isValid) return '-';
                    const diff = this.parseMenit(this.tutup) - this.parseMenit(this.buka);
                    const jam = Math.floor(diff / 60);
                    const menit = diff % 60;
                    return menit > 0 ? `${jam} jam ${menit} menit` : `${jam} jam`;
                }
            };
        }
    </script>
</x-app-layout>