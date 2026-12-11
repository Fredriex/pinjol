@props(['peminjaman' => null])

@php
    $idTrx = $peminjaman?->id_peminjaman ?? $peminjaman?->id;
    $statusRaw = strtolower(trim((string) ($peminjaman?->status_pengajuan ?? $peminjaman?->status ?? '')));
    $isEligible = $idTrx && in_array($statusRaw, ['disetujui', 'dipinjam']);

    $sig = $idTrx ? strtoupper(substr(hash_hmac('sha256', 'TRX|' . $idTrx, (string) config('app.key')), 0, 8)) : '';
    $qrToken = 'TRX-' . $idTrx . '-' . $sig;
    $kodeTiketTabel = '#PMJ-' . str_pad((string) $idTrx, 5, '0', STR_PAD_LEFT);
    $isSedangDipinjam = ($statusRaw === 'dipinjam');
    $isKendaraan = \App\Services\VehicleDispatchService::isKendaraan($peminjaman?->aset);
@endphp

@if ($isEligible)
    <div class="rounded-2xl border border-indigo-200/80 dark:border-indigo-500/30
                bg-gradient-to-br from-white via-indigo-50/40 to-blue-50/60
                dark:from-gray-800 dark:via-indigo-950/40 dark:to-gray-800
                p-5 shadow-md">

        <div class="flex flex-col sm:flex-row items-center gap-5">
            {{-- Kotak QR Code --}}
            <div class="shrink-0 flex flex-col items-center">
                <div class="p-3 bg-white rounded-2xl border-2 border-indigo-100 shadow-sm">
                    <div
                        id="qr-canvas-{{ $idTrx }}"
                        data-qr-token="{{ $qrToken }}"
                        class="w-36 h-36 flex items-center justify-center"
                    ></div>
                </div>
                <span class="mt-2 px-2.5 py-0.5 rounded-md text-[11px] font-mono font-bold tracking-wider
                             bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-600">
                    {{ $qrToken }}
                </span>
            </div>

            {{-- Informasi Tiket E-Pass --}}
            <div class="flex-1 text-center sm:text-left space-y-2">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold
                            {{ $isSedangDipinjam
                                ? 'bg-blue-100 dark:bg-blue-500/20 text-blue-800 dark:text-blue-300'
                                : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $isSedangDipinjam ? 'bg-blue-500' : 'bg-emerald-500' }} animate-pulse"></span>
                    {{ $isSedangDipinjam ? 'Siap Scan Pengembalian' : 'Siap Scan Penyerahan Awal' }}
                </div>

                <h3 class="text-base sm:text-lg font-extrabold text-gray-900 dark:text-white">
                    E-Pass: {{ $peminjaman->aset->nama_aset ?? 'Aset Peminjaman' }}
                </h3>

                <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                    @if ($isKendaraan)
                        @if ($isSedangDipinjam)
                            Tunjukkan QR Code ini kepada <strong>Petugas Pool / Gudang</strong> saat mengembalikan kendaraan untuk pencatatan KM &amp; BBM akhir.
                        @else
                            Tunjukkan QR Code ini kepada <strong>Petugas Pool / Gudang</strong> sebelum keberangkatan untuk validasi unit &amp; inspeksi awal.
                        @endif
                    @else
                        @if ($isSedangDipinjam)
                            Tunjukkan QR Code ini kepada <strong>Petugas Gudang</strong> saat mengembalikan aset untuk menyelesaikan inspeksi.
                        @else
                            Tunjukkan QR Code ini kepada <strong>Petugas Gudang</strong> saat pengambilan kunci ruangan atau barang inventaris.
                        @endif
                    @endif
                </p>

                <div class="pt-1 flex flex-wrap justify-center sm:justify-start gap-2 text-[11px] text-gray-600 dark:text-gray-300">
                    <span class="px-2.5 py-1 rounded-lg bg-white/90 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700 font-mono">
                        Tiket: <strong>{{ $kodeTiketTabel }}</strong>
                    </span>

                    @if ($peminjaman->waktu_mulai && $peminjaman->waktu_selesai)
                        <span class="px-2.5 py-1 rounded-lg bg-white/90 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700">
                            Jadwal: <strong>{{ $peminjaman->waktu_mulai->format('d M Y, H:i') }} – {{ $peminjaman->waktu_selesai->format('H:i') }}</strong>
                        </span>
                    @endif

                    @if (!empty($peminjaman->aset?->plat_nomor))
                        <span class="px-2.5 py-1 rounded-lg bg-gray-900 text-white font-mono">
                            Plat: <strong>{{ $peminjaman->aset->plat_nomor }}</strong>
                        </span>
                    @endif

                    @if (!empty($peminjaman->butuh_supir))
                        @if ($peminjaman->supir)
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/30">
                                Supir: <strong>{{ $peminjaman->supir->nama_lengkap }}</strong>
                                @if (!empty($peminjaman->supir->no_hp))
                                    ({{ $peminjaman->supir->no_hp }})
                                @endif
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30">
                                Supir: <strong>Menunggu Penugasan Admin</strong>
                            </span>
                        @endif
                    @elseif ($isKendaraan)
                        <span class="px-2.5 py-1 rounded-lg bg-gray-500/15 text-gray-700 dark:text-gray-300 border border-gray-500/30">
                            Layanan: <strong>Lepas Kunci (SIM: {{ $peminjaman->no_sim_peminjam ?? '-' }})</strong>
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @once
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-qr-token]').forEach(function (el) {
                    const token = el.getAttribute('data-qr-token');
                    if (token && el.innerHTML.trim() === '') {
                        new QRCode(el, {
                            text: token,
                            width: 144,
                            height: 144,
                            colorDark: '#0f172a',
                            colorLight: '#ffffff',
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    }
                });
            });
        </script>
    @endonce
@endif