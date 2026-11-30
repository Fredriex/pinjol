<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use App\Models\KategoriAset;

class AsetController extends Controller
{
    // 1. Tampilkan Daftar Aset (Index)
    public function index(Request $request)
    {
        $kategori = $request->get('kategori');
        $status = $request->get('status');

        $asets = Aset::when($kategori, function ($query) use ($kategori) {
            return $query->where('kategori', $kategori);
        })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                return $query->where('status_aktif', $status);
            })
            ->orderBy('id_aset', 'desc')
            ->get();

        return view('admin.aset.index', compact('asets'));
    }

    // 2. Form Tambah Aset Baru
    public function create()
    {
        return view('admin.aset.create');
    }

    // 3. Simpan Aset Baru (Store)
    public function store(Request $request)
    {
        $request->validate([
            'kode_aset' => 'required|string|unique:aset,kode_aset|max:50',
            'nama_aset' => 'required|string|max:100',
            'kategori' => 'required|in:Fasilitas,Barang',
            'kondisi_saat_ini' => 'required|in:Baik,Rusak Ringan,Rusak Berat',
        ]);

        Aset::create([
            'kode_aset' => $request->kode_aset,
            'nama_aset' => $request->nama_aset,
            'kategori' => $request->kategori,
            'kondisi_saat_ini' => $request->kondisi_saat_ini,
            'status_aktif' => 1,
        ]);

        return redirect()->route('admin.aset.index')->with('success', 'Aset baru berhasil ditambahkan.');
    }

    // 4. Form Edit Aset
    public function edit($id)
    {
        $aset = Aset::findOrFail($id);
        return view('admin.aset.edit', compact('aset'));
    }

    // 5. Update Data Aset
    public function update(Request $request, $id)
    {
        $aset = Aset::findOrFail($id);

        $request->validate([
            'kode_aset' => 'required|string|max:50|unique:aset,kode_aset,' . $aset->id_aset . ',id_aset',
            'nama_aset' => 'required|string|max:100',
            'kategori' => 'required|in:Fasilitas,Barang',
            'kondisi_saat_ini' => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'status_aktif' => 'required|in:0,1',
        ]);

        $aset->update([
            'kode_aset' => $request->kode_aset,
            'nama_aset' => $request->nama_aset,
            'kategori' => $request->kategori,
            'kondisi_saat_ini' => $request->kondisi_saat_ini,
            'status_aktif' => $request->status_aktif,
        ]);

        return redirect()->route('admin.aset.index')->with('success', 'Data aset berhasil diperbarui.');
    }

    // 6. Nonaktifkan / Soft Delete Aset (KF-01-03)
    public function toggleStatus($id)
    {
        $aset = Aset::findOrFail($id);
        $current = $aset->status_aktif;

        if (is_bool($current) || is_numeric($current)) {
            $newStatus = !(bool) $current;
            $isAktif = $newStatus;
        } else {
            $isCurrentlyAktif = strtolower((string) $current) === 'aktif';
            $newStatus = $isCurrentlyAktif ? 'Nonaktif' : 'Aktif';
            $isAktif = !$isCurrentlyAktif;
        }

        $aset->update([
            'status_aktif' => $newStatus,
        ]);

        $statusText = $isAktif ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()->route('admin.aset.index')
            ->with('success', "Aset {$aset->nama_aset} berhasil {$statusText}.");
    }

    public function destroy($id)
    {
        // Cari aset berdasarkan ID
        $aset = Aset::findOrFail($id);

        // Proteksi: Cek apakah aset sedang dalam status dipinjam / pengajuan aktif
        $hasActivePeminjaman = $aset->peminjaman()
            ->whereIn('status_pengajuan', ['Menunggu', 'Disetujui', 'Dipinjam'])
            ->exists();

        if ($hasActivePeminjaman) {
            return redirect()->route('admin.aset.index')
                ->with('error', 'Aset tidak dapat dihapus karena masih terikat dalam transaksi peminjaman aktif!');
        }

        // Hapus data aset
        $aset->delete();

        return redirect()->route('admin.aset.index')
            ->with('success', 'Aset "' . $aset->nama_aset . '" berhasil dihapus dari master data.');
    }

    public function show(KategoriAset $kategoriAset)
    {
        $kategoriAset->load('asets');

        // Ambil daftar aset yang belum masuk ke kategori ini (baik yang belum berkategori maupun dari kategori lain)
        $availableAsets = Aset::with('kategori')
            ->where(function ($q) use ($kategoriAset) {
                $q->whereNull('kategori_aset_id')
                    ->orWhere('kategori_aset_id', '!=', $kategoriAset->id);
            })
            ->orderByRaw('CASE WHEN kategori_aset_id IS NULL THEN 0 ELSE 1 END')
            ->get();

        return view('admin.kategori-aset.show', compact('kategoriAset', 'availableAsets'));
    }

    public function assignAset(Request $request, KategoriAset $kategoriAset)
    {
        $asetKeyName = (new Aset)->getKeyName();

        $validated = $request->validate([
            'aset_ids'   => 'required|array|min:1',
            'aset_ids.*' => "exists:aset,{$asetKeyName}",
        ], [
            'aset_ids.required' => 'Pilih minimal satu aset untuk dimasukkan ke kategori ini.',
            'aset_ids.min'      => 'Pilih minimal satu aset untuk dimasukkan ke kategori ini.',
        ]);

        $jumlah = Aset::whereIn($asetKeyName, $validated['aset_ids'])->update([
            'kategori_aset_id' => $kategoriAset->id,
        ]);

        return redirect()->route('admin.kategori-aset.show', $kategoriAset)
            ->with('success', "{$jumlah} aset berhasil dimasukkan ke kategori {$kategoriAset->nama_kategori}.");
    }

    public function removeAset(KategoriAset $kategoriAset, $asetId)
    {
        $aset = Aset::findOrFail($asetId);

        if ((int) $aset->kategori_aset_id === (int) $kategoriAset->id) {
            $aset->update(['kategori_aset_id' => null]);
        }

        return redirect()->route('admin.kategori-aset.show', $kategoriAset)
            ->with('success', 'Aset berhasil dikeluarkan dari kategori ini.');
    }

    public function log(Request $request, $id)
    {
        $aset = Aset::with('kategoriAset')->findOrFail($id);
        $asetKeyName = $aset->getKeyName();
        $peminjamanKeyName = (new Peminjaman)->getKeyName();

        $baseQuery = Peminjaman::whereHas('aset', function ($q) use ($aset, $asetKeyName) {
            $q->where($asetKeyName, $aset->getKey());
        });

        // Ringkasan statistik khusus aset ini
        $stats = [
            'total'    => (clone $baseQuery)->count(),
            'menunggu' => (clone $baseQuery)->whereIn('status_pengajuan', ['menunggu', 'disetujui'])->count(),
            'dipinjam' => (clone $baseQuery)->where('status_pengajuan', 'dipinjam')->count(),
            'selesai'  => (clone $baseQuery)->whereIn('status_pengajuan', ['selesai', 'selesai_catatan'])->count(),
        ];

        $query = (clone $baseQuery)->with('user');

        // Filter status
        if ($request->filled('status') && $request->status !== 'semua') {
            if ($request->status === 'selesai') {
                $query->whereIn('status_pengajuan', ['selesai', 'selesai_catatan', 'ditolak']);
            } else {
                $query->where('status_pengajuan', $request->status);
            }
        }

        // Pencarian nama peminjam
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($u) use ($search) {
                $u->where('name', 'like', "%{$search}%");
            });
        }

        $peminjamans = $query
            ->orderByDesc($peminjamanKeyName)
            ->paginate(10)
            ->withQueryString();

        return view('admin.aset.log', compact('aset', 'peminjamans', 'stats'));
    }
}
