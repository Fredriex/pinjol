<?php

namespace App\Services;

use App\Models\Aset;
use App\Models\Peminjaman;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class VehicleDispatchService
{
    /**
     * Deteksi apakah aset termasuk kategori Kendaraan / Mobil.
     */
    public static function isKendaraan(?Aset $aset): bool
    {
        if (!$aset) {
            return false;
        }

        if (!empty($aset->plat_nomor)) {
            return true;
        }

        $namaKategori = '';
        if (method_exists($aset, 'kategoriAset') && $aset->kategoriAset) {
            $namaKategori = $aset->kategoriAset->nama_kategori ?? '';
        } elseif (method_exists($aset, 'kategori') && is_object($aset->kategori)) {
            $namaKategori = $aset->kategori->nama_kategori ?? '';
        } elseif (!empty($aset->kategori)) {
            $namaKategori = (string) $aset->kategori;
        }

        return str_contains(strtolower($namaKategori), 'kendaraan')
            || str_contains(strtolower($namaKategori), 'mobil')
            || str_starts_with(strtoupper((string) $aset->kode_aset), 'KND');
    }

    /**
     * Jeda buffer operasional: 60 menit untuk Kendaraan, 30 menit untuk aset biasa.
     */
    public static function getBufferMinutes(?Aset $aset): int
    {
        return self::isKendaraan($aset) ? 60 : 30;
    }

    /**
     * Cek apakah aset bentrok dengan jadwal Disetujui/Dipinjam lain (termasuk buffer).
     */
    public static function isAsetBentrok(
        int $asetId,
        Carbon $mulai,
        Carbon $selesai,
        int $bufferMenit = 60,
        ?int $ignoreIdPeminjaman = null
    ): bool {
        $pinjamModel = new Peminjaman();
        $fkAset      = Schema::hasColumn($pinjamModel->getTable(), 'aset_id') ? 'aset_id' : (new Aset())->getKeyName();

        $mulaiDenganBuffer   = $mulai->copy()->subMinutes($bufferMenit);
        $selesaiDenganBuffer = $selesai->copy()->addMinutes($bufferMenit);

        return Peminjaman::where($fkAset, $asetId)
            ->when($ignoreIdPeminjaman, fn ($q) => $q->where('id_peminjaman', '!=', $ignoreIdPeminjaman))
            ->whereIn('status_pengajuan', ['Disetujui', 'Dipinjam'])
            ->where('waktu_mulai', '<', $selesaiDenganBuffer)
            ->where('waktu_selesai', '>', $mulaiDenganBuffer)
            ->exists();
    }

    /**
     * Ambil daftar supir yang aktif, SIM-nya memenuhi syarat, dan tidak bentrok pada jam tersebut.
     */
        public static function getAvailableSupirs(
        Carbon $mulai,
        Carbon $selesai,
        ?string $wajibSim = 'SIM A',
        ?int $ignoreIdPeminjaman = null
    ): Collection {
        $userPk = (new User())->getKeyName();

        // Supir yang sudah bertugas pada rentang [mulai - 60m, selesai + 60m]
        $mulaiDenganBuffer   = $mulai->copy()->subMinutes(60);
        $selesaiDenganBuffer = $selesai->copy()->addMinutes(60);

        $busySupirIds = Peminjaman::whereNotNull('supir_id')
            ->when($ignoreIdPeminjaman, fn ($q) => $q->where('id_peminjaman', '!=', $ignoreIdPeminjaman))
            ->whereIn('status_pengajuan', ['Disetujui', 'Dipinjam'])
            ->where('waktu_mulai', '<', $selesaiDenganBuffer)
            ->where('waktu_selesai', '>', $mulaiDenganBuffer)
            ->pluck('supir_id')
            ->unique()
            ->toArray();

        $query = User::whereRaw('LOWER(role) = ?', ['supir'])
            ->where('status_supir', 'Siap Tugas');

        if (Schema::hasColumn('users', 'is_banned')) {
            $query->where('is_banned', false);
        }

        if (!empty($busySupirIds)) {
            $query->whereNotIn($userPk, $busySupirIds);
        }

        // Filter kualifikasi SIM persis sesuai ketentuan kendaraan
        $simTarget = strtoupper(trim((string) $wajibSim));
        if ($simTarget !== '') {
            $query->whereRaw('UPPER(TRIM(jenis_sim)) = ?', [$simTarget]);
        }

        return $query->orderBy('nama_lengkap')->get();
    }


    /**
     * Cek cepat untuk Peminjam (Pola A): apakah minimal ada 1 supir tersedia?
     */
    public static function hasAvailableSupir(
        Carbon $mulai,
        Carbon $selesai,
        ?string $wajibSim = 'SIM A'
    ): bool {
        return self::getAvailableSupirs($mulai, $selesai, $wajibSim)->isNotEmpty();
    }
}
