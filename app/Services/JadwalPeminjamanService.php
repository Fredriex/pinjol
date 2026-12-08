<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Pengaturan;
use App\Notifications\StatusPeminjamanUpdated;
use Carbon\Carbon;

class JadwalPeminjamanService
{
    public const BUFFER_MENIT           = 30;
    public const JAM_BUKA_GUDANG        = '08:00';
    public const JAM_TUTUP_GUDANG       = '16:00';
    public const MAKS_HARI_BOOKING      = 14;
    public const MAKS_DURASI_JAM        = 72; // 3 hari
    public const MAKS_KUOTA_AKTIF       = 2;
    public const TOLERANSI_NOSHOW_MENIT = 60;

    public static function jamBukaGudang(): string
    {
        return Pengaturan::getValue('jam_buka_gudang', self::JAM_BUKA_GUDANG) ?: self::JAM_BUKA_GUDANG;
    }

    public static function jamTutupGudang(): string
    {
        return Pengaturan::getValue('jam_tutup_gudang', self::JAM_TUTUP_GUDANG) ?: self::JAM_TUTUP_GUDANG;
    }

    /**
     * Membersihkan otomatis:
     * 1. Pengajuan 'Menunggu' yang melewati batas_sla_admin (24 jam).
     * 2. Pengajuan 'Disetujui' yang tidak diambil di gudang melewati toleransi no-show (60 menit).
     */
    public static function bersihkanJadwalKedaluwarsa(): array
    {
        $now = Carbon::now();
        $jumlahSla = 0;
        $jumlahNoShow = 0;

        // 1. Auto-cancel pengajuan Menunggu yang melewati SLA Admin
        $expiredSla = Peminjaman::with(['user', 'aset'])
            ->where('status_pengajuan', 'Menunggu')
            ->whereNotNull('batas_sla_admin')
            ->where('batas_sla_admin', '<', $now)
            ->get();

        foreach ($expiredSla as $item) {
            $item->update(['status_pengajuan' => 'Ditolak']);
            $jumlahSla++;

            if ($item->user && $item->aset) {
                $item->user->notify(new StatusPeminjamanUpdated(
                    $item,
                    "Pengajuan peminjaman aset '{$item->aset->nama_aset}' dibatalkan otomatis karena melewati batas waktu verifikasi Admin (24 jam)."
                ));
            }
        }

        // 2. Auto-cancel pengajuan Disetujui yang tidak diambil melewati toleransi no-show
        $batasNoShow = $now->copy()->subMinutes(self::TOLERANSI_NOSHOW_MENIT);

        $expiredNoShow = Peminjaman::with(['user', 'aset'])
            ->where('status_pengajuan', 'Disetujui')
            ->where('waktu_mulai', '<', $batasNoShow)
            ->get();

        foreach ($expiredNoShow as $item) {
            $item->update(['status_pengajuan' => 'Ditolak']);
            $jumlahNoShow++;

            if ($item->user && $item->aset) {
                $item->user->notify(new StatusPeminjamanUpdated(
                    $item,
                    "Peminjaman aset '{$item->aset->nama_aset}' dibatalkan otomatis (No-Show) karena tidak diambil di gudang dalam " . self::TOLERANSI_NOSHOW_MENIT . " menit setelah jadwal mulai."
                ));
            }
        }

        return [
            'sla_expired'    => $jumlahSla,
            'noshow_expired' => $jumlahNoShow,
        ];
    }

    /**
     * Validasi jam operasional gudang, batas hari booking ke depan, dan durasi maksimal.
     */
    public static function validasiAturanWaktu(Carbon $mulai, Carbon $selesai): ?string
    {
        $now = Carbon::now();

        // 1. Cek batas hari pemesanan ke depan (Horizon)
        $batasMaksBooking = $now->copy()->addDays(self::MAKS_HARI_BOOKING)->endOfDay();
        if ($mulai->gt($batasMaksBooking)) {
            return 'Pemesanan hanya dapat dilakukan maksimal ' . self::MAKS_HARI_BOOKING . ' hari ke depan (maksimal tanggal ' . $batasMaksBooking->format('d M Y') . ').';
        }

        // 2. Cek batas durasi maksimal peminjaman
        $durasiMenit = $mulai->diffInMinutes($selesai, false);
        if ($durasiMenit > self::MAKS_DURASI_JAM * 60) {
            $maksHari = intdiv(self::MAKS_DURASI_JAM, 24);
            return "Durasi peminjaman maksimal {$maksHari} hari (" . self::MAKS_DURASI_JAM . ' jam) per transaksi.';
        }

        // 3. Cek jam operasional gudang dinamis dari database
        $jamBuka       = self::jamBukaGudang();
        $jamTutup      = self::jamTutupGudang();
        $jamMulaiStr   = $mulai->format('H:i');
        $jamSelesaiStr = $selesai->format('H:i');

        if ($jamMulaiStr < $jamBuka || $jamMulaiStr > $jamTutup) {
            return "Waktu mulai pinjam ({$jamMulaiStr}) di luar jam operasional gudang ({$jamBuka} – {$jamTutup}).";
        }

        if ($jamSelesaiStr < $jamBuka || $jamSelesaiStr > $jamTutup) {
            return "Waktu pengembalian ({$jamSelesaiStr}) di luar jam operasional gudang ({$jamBuka} – {$jamTutup}).";
        }

        return null;
    }

    public static function hitungKuotaAktifUser(int $idUser): int
    {
        return Peminjaman::where('id_user', $idUser)
            ->whereIn('status_pengajuan', ['Menunggu', 'Disetujui', 'Dipinjam'])
            ->count();
    }

    public static function getConfigForView(int $idUser): array
    {
        $kuotaTerpakai = self::hitungKuotaAktifUser($idUser);

        return [
            'bufferMenit'          => self::BUFFER_MENIT,
            'jamBukaGudang'        => self::jamBukaGudang(),
            'jamTutupGudang'       => self::jamTutupGudang(),
            'maksHariBooking'      => self::MAKS_HARI_BOOKING,
            'maksDurasiJam'        => self::MAKS_DURASI_JAM,
            'maksKuotaAktif'       => self::MAKS_KUOTA_AKTIF,
            'toleransiNoShowMenit' => self::TOLERANSI_NOSHOW_MENIT,
            'kuotaTerpakai'        => $kuotaTerpakai,
            'sisaKuota'            => max(0, self::MAKS_KUOTA_AKTIF - $kuotaTerpakai),
        ];
    }
}