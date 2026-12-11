<?php

namespace App\Services;

use App\Models\Aset;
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

    public static function bufferMenit(): int
    {
        $val = Pengaturan::getValue('buffer_menit', self::BUFFER_MENIT);
        return is_numeric($val) ? (int) $val : self::BUFFER_MENIT;
    }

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

    /**
     * Mengecek apakah aset bentrok dengan jadwal aktif lain (termasuk buffer inspeksi).
     * Mengembalikan detail jadwal yang bentrok, atau null jika aman.
     */
    public static function cekBentrokAset(int $idAset, Carbon $mulaiBaru, Carbon $selesaiBaru): ?array
    {
        $buffer = self::bufferMenit();
        $now    = Carbon::now();

        $jadwalAktif = Peminjaman::where('id_aset', $idAset)
            ->whereIn('status_pengajuan', ['Menunggu', 'Disetujui', 'Dipinjam'])
            ->orderBy('waktu_mulai', 'asc')
            ->get();

        foreach ($jadwalAktif as $jadwal) {
            if ($jadwal->status_pengajuan === 'Dipinjam') {
                $blokMulai       = $now->copy();
                $estimasiKembali = $jadwal->waktu_selesai->greaterThan($now)
                    ? $jadwal->waktu_selesai
                    : $now->copy();
                $blokSelesai     = $estimasiKembali->copy()->addMinutes($buffer);
            } else {
                $blokMulai   = $jadwal->waktu_mulai->copy()->subMinutes($buffer);
                $blokSelesai = $jadwal->waktu_selesai->copy()->addMinutes($buffer);
            }

            if ($mulaiBaru->lt($blokSelesai) && $selesaiBaru->gt($blokMulai)) {
                return [
                    'jadwal'       => $jadwal,
                    'blok_mulai'   => $blokMulai,
                    'blok_selesai' => $blokSelesai,
                    'info_slot'    => $jadwal->waktu_mulai->format('d M Y H:i') . ' – ' . $jadwal->waktu_selesai->format('d M Y H:i'),
                ];
            }
        }

        return null;
    }

    /**
     * Mencari alternatif slot waktu kosong terdekat dengan durasi yang sama
     * pada hari yang diminta atau hari berikutnya.
     */
    public static function cariSlotAlternatif(int $idAset, Carbon $mulaiDiminta, Carbon $selesaiDiminta, int $limit = 3): array
    {
        $durasiMenit = max(30, $mulaiDiminta->diffInMinutes($selesaiDiminta));
        $now         = Carbon::now();
        $kandidat    = [];

        for ($offsetHari = 0; $offsetHari <= 1; $offsetHari++) {
            $tanggal = $mulaiDiminta->copy()->addDays($offsetHari);
            $buka    = Carbon::parse($tanggal->format('Y-m-d') . ' ' . self::jamBukaGudang());
            $tutup   = Carbon::parse($tanggal->format('Y-m-d') . ' ' . self::jamTutupGudang());

            $cursor = $buka->copy();
            while ($cursor->copy()->addMinutes($durasiMenit)->lte($tutup)) {
                $kandidatMulai   = $cursor->copy();
                $kandidatSelesai = $cursor->copy()->addMinutes($durasiMenit);

                if (
                    $kandidatMulai->gt($now) &&
                    self::validasiAturanWaktu($kandidatMulai, $kandidatSelesai) === null &&
                    self::cekBentrokAset($idAset, $kandidatMulai, $kandidatSelesai) === null
                ) {
                    $kandidat[] = [
                        'jarak_menit'   => abs($mulaiDiminta->diffInMinutes($kandidatMulai, false)),
                        'waktu_mulai'   => $kandidatMulai->format('Y-m-d\TH:i'),
                        'waktu_selesai' => $kandidatSelesai->format('Y-m-d\TH:i'),
                        'label_tanggal' => $kandidatMulai->format('d M Y'),
                        'label_jam'     => $kandidatMulai->format('H:i') . ' – ' . $kandidatSelesai->format('H:i'),
                    ];
                }

                $cursor->addMinutes(30);
            }
        }

        usort($kandidat, fn ($a, $b) => $a['jarak_menit'] <=> $b['jarak_menit']);

        return array_slice($kandidat, 0, $limit);
    }

    /**
     * Mencari aset alternatif dalam kategori yang sama yang bebas jadwal
     * pada rentang waktu yang diminta.
     */
    public static function cariAsetAlternatif(Aset $asetAsal, Carbon $mulaiDiminta, Carbon $selesaiDiminta, int $limit = 3): array
    {
        $query = Aset::where('id_aset', '!=', $asetAsal->id_aset)
            ->where('status_aktif', 1)
            ->where('kondisi_saat_ini', '!=', 'Rusak Berat');

        if (!empty($asetAsal->kategori_aset_id)) {
            $query->where('kategori_aset_id', $asetAsal->kategori_aset_id);
        } else {
            $query->where('kategori', $asetAsal->kategori);
        }

        $kandidatAset = $query
            ->orderByRaw("CASE WHEN kondisi_saat_ini = 'Baik' THEN 0 ELSE 1 END")
            ->orderBy('nama_aset', 'asc')
            ->get();

        $rekomendasi = [];
        foreach ($kandidatAset as $item) {
            if (self::cekBentrokAset($item->id_aset, $mulaiDiminta, $selesaiDiminta) === null) {
                $rekomendasi[] = [
                    'id_aset'          => $item->id_aset,
                    'kode_aset'        => $item->kode_aset,
                    'nama_aset'        => $item->nama_aset,
                    'kategori'         => $item->kategori,
                    'kondisi_saat_ini' => $item->kondisi_saat_ini,
                ];

                if (count($rekomendasi) >= $limit) {
                    break;
                }
            }
        }

        return $rekomendasi;
    }

    /**
     * Paket lengkap rekomendasi cerdas saat pengajuan bentrok.
     */
    public static function buatRekomendasiCerdas(Aset $aset, Carbon $mulaiDiminta, Carbon $selesaiDiminta): array
    {
        return [
            'slot_alternatif' => self::cariSlotAlternatif($aset->id_aset, $mulaiDiminta, $selesaiDiminta),
            'aset_alternatif' => self::cariAsetAlternatif($aset, $mulaiDiminta, $selesaiDiminta),
        ];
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
            'bufferMenit'          => self::bufferMenit(),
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