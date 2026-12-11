<div>
    {{-- Tombol Pemicu Scanner QR --}}
    <button
        type="button"
        id="openQrScannerBtn"
        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white
               bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700
               shadow-lg shadow-indigo-600/25 active:scale-[.98] transition-all duration-150"
    >
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2" />
            <rect x="7" y="7" width="4" height="4" rx="0.5" />
            <rect x="13" y="7" width="4" height="4" rx="0.5" />
            <rect x="7" y="13" width="4" height="4" rx="0.5" />
            <path stroke-linecap="round" d="M13 13h4v4h-4" />
        </svg>
        <span>Scan QR E-Pass</span>
    </button>

    {{-- Modal Scanner Kamera & Input Manual --}}
    <div id="qrScannerModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">

            {{-- Header Modal --}}
            <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold">Scanner Tiket E-Pass</h3>
                    <p class="text-[11px] text-blue-100">Arahkan kamera ke QR Code pada layar HP peminjam</p>
                </div>
                <button type="button" id="closeQrScannerBtn"
                        class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 flex items-center justify-center transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-4">
                {{-- Alert Status Scan --}}
                <div id="qrScanAlert" class="hidden rounded-xl p-3 text-xs font-semibold"></div>

                {{-- Area Preview Kamera --}}
                <div class="relative rounded-2xl overflow-hidden bg-slate-950 border border-slate-200 dark:border-slate-800 min-h-[250px] flex items-center justify-center">
                    <div id="qrReaderViewport" class="w-full"></div>
                    <p id="qrCameraPlaceholder" class="text-xs text-slate-400 px-4 text-center">
                        Menyiapkan kamera perangkat...
                    </p>
                </div>

                {{-- Pembatas --}}
                <div class="relative flex items-center py-1">
                    <div class="flex-grow border-t border-slate-200 dark:border-slate-800"></div>
                    <span class="shrink mx-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Atau Input Manual
                    </span>
                    <div class="flex-grow border-t border-slate-200 dark:border-slate-800"></div>
                </div>

                {{-- Form Cadangan Input Kode Tiket --}}
                <form id="manualQrForm" class="flex items-center gap-2">
                    <input
                        type="text"
                        id="manualQrInput"
                        placeholder="Contoh: TRX-12-A9F3B21C atau 12"
                        class="flex-1 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-mono uppercase
                               bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700
                               text-slate-800 dark:text-slate-100 focus:outline-none focus:border-indigo-500"
                    >
                    <button type="submit"
                            class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white
                                   bg-indigo-600 hover:bg-indigo-700 transition shrink-0">
                        Proses
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@once
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.9/html5-qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const openBtn       = document.getElementById('openQrScannerBtn');
            const closeBtn      = document.getElementById('closeQrScannerBtn');
            const modal         = document.getElementById('qrScannerModal');
            const alertBox      = document.getElementById('qrScanAlert');
            const placeholder   = document.getElementById('qrCameraPlaceholder');
            const manualForm    = document.getElementById('manualQrForm');
            const manualInput   = document.getElementById('manualQrInput');

            let html5QrCode     = null;
            let isScanning      = false;
            let isVerifying     = false;

            function showScanAlert(message, type = 'error') {
                if (!alertBox) return;
                alertBox.classList.remove(
                    'hidden',
                    'bg-rose-50', 'text-rose-700', 'border', 'border-rose-200',
                    'bg-emerald-50', 'text-emerald-700', 'border-emerald-200'
                );

                if (type === 'success') {
                    alertBox.classList.add('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
                } else {
                    alertBox.classList.add('bg-rose-50', 'text-rose-700', 'border', 'border-rose-200');
                }
                alertBox.textContent = message;
            }

            async function verifyTicketCode(code) {
                if (isVerifying) return;
                isVerifying = true;
                showScanAlert('Memverifikasi tiket ' + code + '...', 'success');

                try {
                    const response = await fetch("{{ route('petugas.scan_qr.verify') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        body: JSON.stringify({ code: code })
                    });

                    const data = await response.json();

                    if (response.ok && data.success && data.redirect_url) {
                        showScanAlert(data.action_label || 'Tiket valid! Mengalihkan...', 'success');
                        await stopCamera();
                        window.location.href = data.redirect_url;
                        return;
                    }

                    showScanAlert(data.message || 'Tiket tidak valid.', 'error');
                } catch (err) {
                    showScanAlert('Gagal menghubungi server. Periksa koneksi internet Anda.', 'error');
                } finally {
                    setTimeout(() => { isVerifying = false; }, 1200);
                }
            }

            async function startCamera() {
                if (!window.Html5Qrcode) {
                    if (placeholder) placeholder.textContent = 'Library scanner gagal dimuat. Gunakan input manual di bawah.';
                    return;
                }

                try {
                    html5QrCode = new Html5Qrcode('qrReaderViewport');
                    await html5QrCode.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 210, height: 210 } },
                        (decodedText) => {
                            verifyTicketCode(decodedText);
                        },
                        () => {}
                    );
                    isScanning = true;
                    if (placeholder) placeholder.classList.add('hidden');
                } catch (err) {
                    if (placeholder) {
                        placeholder.classList.remove('hidden');
                        placeholder.textContent = 'Kamera tidak tersedia atau izin ditolak. Silakan ketik kode tiket di bawah.';
                    }
                }
            }

            async function stopCamera() {
                if (html5QrCode && isScanning) {
                    try {
                        await html5QrCode.stop();
                        html5QrCode.clear();
                    } catch (e) {}
                    isScanning = false;
                }
            }

            if (openBtn && modal) {
                openBtn.addEventListener('click', function () {
                    modal.classList.remove('hidden');
                    if (alertBox) alertBox.classList.add('hidden');
                    startCamera();
                });
            }

            if (closeBtn && modal) {
                closeBtn.addEventListener('click', async function () {
                    await stopCamera();
                    modal.classList.add('hidden');
                });
            }

            if (manualForm && manualInput) {
                manualForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const val = manualInput.value.trim();
                    if (val) verifyTicketCode(val);
                });
            }
        });
    </script>
@endonce
