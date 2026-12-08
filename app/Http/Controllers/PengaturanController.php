<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Services\JadwalPeminjamanService;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function index()
    {
        return view('admin.pengaturan.index', [
            'jamBukaGudang'  => JadwalPeminjamanService::jamBukaGudang(),
            'jamTutupGudang' => JadwalPeminjamanService::jamTutupGudang(),
        ]);
    }

    public function updateJamOperasional(Request $request)
    {
        $validated = $request->validate([
            'jam_buka_gudang'  => ['required', 'date_format:H:i'],
            'jam_tutup_gudang' => ['required', 'date_format:H:i', 'after:jam_buka_gudang'],
        ], [
            'jam_buka_gudang.required'    => 'Jam buka gudang wajib diisi.',
            'jam_buka_gudang.date_format' => 'Format jam buka gudang tidak valid.',
            'jam_tutup_gudang.required'   => 'Jam tutup gudang wajib diisi.',
            'jam_tutup_gudang.date_format'=> 'Format jam tutup gudang tidak valid.',
            'jam_tutup_gudang.after'      => 'Jam tutup gudang harus lebih akhir daripada jam buka gudang.',
        ]);

        Pengaturan::setValue(
            'jam_buka_gudang',
            $validated['jam_buka_gudang'],
            'Jam mulai layanan pengambilan dan pengembalian aset di gudang'
        );

        Pengaturan::setValue(
            'jam_tutup_gudang',
            $validated['jam_tutup_gudang'],
            'Jam tutup layanan pengambilan dan pengembalian aset di gudang'
        );

        return back()->with('success', "Jam operasional gudang berhasil diperbarui menjadi {$validated['jam_buka_gudang']} – {$validated['jam_tutup_gudang']}.");
    }
}