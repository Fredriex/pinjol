<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $stats = [
            'menunggu'  => Peminjaman::where('status_pengajuan', 'menunggu')->count(),
            'disetujui' => Peminjaman::where('status_pengajuan', 'disetujui')->count(),
            'dipinjam'  => Peminjaman::where('status_pengajuan', 'dipinjam')->count(),
            'selesai'   => Peminjaman::whereIn('status_pengajuan', ['selesai', 'selesai_catatan'])->count(),
        ];

        $query = Peminjaman::with(['user', 'aset.kategoriAset']);

        if ($request->filled('status') && $request->status !== 'semua') {
            if ($request->status === 'selesai') {
                $query->whereIn('status_pengajuan', ['selesai', 'selesai_catatan', 'ditolak']);
            } else {
                $query->where('status_pengajuan', $request->status);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn($u) => $u->where('nama_lengkap', 'like', "%{$search}%"))
                    ->orWhereHas('aset', fn($a) => $a->where('nama_aset', 'like', "%{$search}%"));
            });
        }

        $peminjamans = $query
            ->orderByRaw("CASE WHEN status_pengajuan = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc((new Peminjaman)->getKeyName())
            ->paginate(10)
            ->withQueryString();

        // Data jadwal peminjaman yang sedang berlangsung / terjadwal untuk Kalender
        // Ambil jadwal waktu peminjaman sesuai tanggal & jam yang diinput peminjam
        $calendarQuery = Peminjaman::with(['user', 'aset.kategoriAset'])
            ->whereNotIn('status_pengajuan', ['ditolak']);

        if ($request->filled('search')) {
            $search = $request->search;
            $calendarQuery->where(function ($q) use ($search) {
                $q->whereHas('user', fn($u) => $u->where('nama_lengkap', 'like', "%{$search}%"))
                    ->orWhereHas('aset', fn($a) => $a->where('nama_aset', 'like', "%{$search}%"));
            });
        }

        $calendarEvents = $calendarQuery->get()->map(function ($item) {
            // Prioritas ambil jadwal waktu yang diinput peminjam saat form pengajuan
            $rawStart = $item->tanggal_pinjam ?? $item->tgl_mulai ?? $item->waktu_mulai ?? null;
            $rawEnd   = $item->tanggal_kembali ?? $item->tgl_selesai ?? $item->waktu_selesai ?? $rawStart;

            $startCarbon = $rawStart ? \Carbon\Carbon::parse($rawStart) : now();
            $endCarbon   = $rawEnd ? \Carbon\Carbon::parse($rawEnd) : $startCarbon;

            return [
                'id'          => $item->getKey(),
                'kode'        => $item->kode_peminjaman ?? 'PMJ-' . str_pad($item->getKey(), 4, '0', STR_PAD_LEFT),
                'aset'        => $item->aset->nama_aset ?? $item->aset->nama ?? 'Fasilitas / Aset',
                'kode_aset'   => $item->aset->kode_aset ?? $item->aset->kode ?? '-',
                'kategori'    => $item->aset?->kategoriAset?->nama_kategori ?? 'Umum',
                'peminjam'    => $item->user->nama_lengkap ?? $item->user->name ?? 'Civitas Akademika',
                'status'      => strtolower($item->status_pengajuan ?? 'menunggu'),
                'start_date'  => $startCarbon->format('Y-m-d'),
                'end_date'    => $endCarbon->format('Y-m-d'),
                'time_range'  => $startCarbon->format('H:i') . ' - ' . $endCarbon->format('H:i'),
                'start_label' => $startCarbon-dmin>format('d M Y, H:i'),
                'end_label'   => $endCarbon->format('d M Y, H:i'),
                'keperluan'   => $item->keperluan ?? $item->tujuan ?? '-',
                'detail_url'  => route('admin.peminjaman.show', $item->getKey()),
            ];
        })->values();

        return view('admin.peminjaman.index', compact('stats', 'peminjamans', 'calendarEvents'));
    }

    public function show($id)
    {
        $peminjaman = Peminjaman::with(['user', 'aset.kategoriAset'])->findOrFail($id);

        return view('admin.peminjaman.show', compact('peminjaman'));
    }
}
