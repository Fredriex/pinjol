<?php

namespace App\Http\Controllers;

use App\Models\KategoriAset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Aset;

class KategoriAsetController extends Controller
{
    public function index(Request $request)
    {
        $query = KategoriAset::withCount('asets');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_kategori', 'like', "%{$search}%")
                    ->orWhere('kode_kategori', 'like', "%{$search}%");
            });
        }

        $kategoris = $query->latest()->paginate(10)->withQueryString();
        $nextKode = KategoriAset::generateKode();

        return view('admin.kategori-aset.index', compact('kategoris', 'nextKode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:100',
            'deskripsi'     => 'nullable|string|max:500',
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
        ]);

        $kategori = DB::transaction(function () use ($validated) {
            return KategoriAset::create([
                'kode_kategori' => KategoriAset::generateKode(),
                'nama_kategori' => $validated['nama_kategori'],
                'deskripsi'     => $validated['deskripsi'] ?? null,
                'is_active'     => true,
            ]);
        });

        return redirect()->route('admin.kategori-aset.index')
            ->with('success', "Kategori {$kategori->nama_kategori} ({$kategori->kode_kategori}) berhasil ditambahkan.");
    }

    public function update(Request $request, KategoriAset $kategoriAset)
    {
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:100',
            'deskripsi'     => 'nullable|string|max:500',
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
        ]);

        $kategoriAset->update($validated);

        return redirect()->route('admin.kategori-aset.index')
            ->with('success', 'Perubahan kategori aset berhasil disimpan.');
    }

    public function toggleStatus(KategoriAset $kategoriAset)
    {
        $kategoriAset->update([
            'is_active' => !$kategoriAset->is_active,
        ]);

        $statusText = $kategoriAset->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.kategori-aset.index')
            ->with('success', "Kategori {$kategoriAset->nama_kategori} berhasil {$statusText}.");
    }

    public function destroy(KategoriAset $kategoriAset)
    {
        if ($kategoriAset->asets()->exists()) {
            return redirect()->route('admin.kategori-aset.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh data aset. Silakan nonaktifkan statusnya.');
        }

        $kategoriAset->delete();

        return redirect()->route('admin.kategori-aset.index')
            ->with('success', 'Kategori aset berhasil dihapus permanen.');
    }

    public function show(KategoriAset $kategoriAset)
    {
        $kategoriAset->load('asets');

        // Ambil daftar aset yang belum masuk ke kategori ini (baik yang belum berkategori maupun dari kategori lain)
        $availableAsets = Aset::with('kategoriAset')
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
}
