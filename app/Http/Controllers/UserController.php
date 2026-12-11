<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $role   = trim((string) $request->query('role', ''));

        $users = User::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('identitas', 'like', "%{$search}%")
                        ->orWhere('unit_organisasi', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%");
                });
            })
            ->when($role !== '' && $role !== 'Semua', function ($q) use ($role) {
                $r = strtolower($role);
                if ($r === 'peminjam') {
                    $q->whereNotIn(DB::raw('LOWER(role)'), ['admin', 'petugas', 'supir', 'pimpinan']);
                } else {
                    $q->whereRaw('LOWER(role) = ?', [$r]);
                }
            })
            ->orderByRaw("CASE LOWER(role)
                WHEN 'admin' THEN 1
                WHEN 'petugas' THEN 2
                WHEN 'supir' THEN 3
                WHEN 'pimpinan' THEN 4
                ELSE 5 END")
            ->orderBy('nama_lengkap')
            ->get();

        return view('admin.users.index', compact('users', 'search', 'role'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'identitas'       => ['required', 'string', 'max:50', 'unique:users,identitas'],
            'nama_lengkap'    => ['required', 'string', 'max:120'],
            'unit_organisasi' => ['nullable', 'string', 'max:120'],
            'role'            => ['required', 'in:Peminjam,Supir,Petugas,Admin,Pimpinan'],
            'no_hp'           => ['nullable', 'string', 'max:25'],
            'jenis_sim'       => ['nullable', 'required_if:role,Supir', 'in:SIM A,SIM B1,SIM B2'],
            'status_supir'    => ['nullable', 'required_if:role,Supir', 'in:Siap Tugas,Libur'],
            'password'        => ['required', 'string', 'min:6'],
        ]);

        $isSupir = $validated['role'] === 'Supir';

        User::create([
            'identitas'       => trim($validated['identitas']),
            'nama_lengkap'    => trim($validated['nama_lengkap']),
            'unit_organisasi' => trim((string) ($validated['unit_organisasi'] ?? '')) ?: ($isSupir ? 'Pool Kendaraan Sarpras' : '-'),
            'role'            => $validated['role'],
            'no_hp'           => trim((string) ($validated['no_hp'] ?? '')) ?: null,
            'jenis_sim'       => $isSupir ? $validated['jenis_sim'] : null,
            'status_supir'    => $isSupir ? ($validated['status_supir'] ?? 'Siap Tugas') : 'Siap Tugas',
            'is_banned'       => false,
            'password'        => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Data pengguna baru (' . $validated['nama_lengkap'] . ') berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'identitas'       => ['required', 'string', 'max:50', Rule::unique('users', 'identitas')->ignore($user->id_user, 'id_user')],
            'nama_lengkap'    => ['required', 'string', 'max:120'],
            'unit_organisasi' => ['nullable', 'string', 'max:120'],
            'role'            => ['required', 'in:Peminjam,Supir,Petugas,Admin,Pimpinan'],
            'no_hp'           => ['nullable', 'string', 'max:25'],
            'jenis_sim'       => ['nullable', 'required_if:role,Supir', 'in:SIM A,SIM B1,SIM B2'],
            'status_supir'    => ['nullable', 'required_if:role,Supir', 'in:Siap Tugas,Libur'],
            'password'        => ['nullable', 'string', 'min:6'],
            'is_banned'       => ['nullable', 'boolean'],
        ]);

        $isSupir = $validated['role'] === 'Supir';

        $user->identitas       = trim($validated['identitas']);
        $user->nama_lengkap    = trim($validated['nama_lengkap']);
        $user->unit_organisasi = trim((string) ($validated['unit_organisasi'] ?? '')) ?: ($isSupir ? 'Pool Kendaraan Sarpras' : '-');
        $user->role            = $validated['role'];
        $user->no_hp           = trim((string) ($validated['no_hp'] ?? '')) ?: null;
        $user->jenis_sim       = $isSupir ? $validated['jenis_sim'] : null;
        $user->status_supir    = $isSupir ? ($validated['status_supir'] ?? 'Siap Tugas') : 'Siap Tugas';

        if ((int) $user->id_user !== (int) Auth::id()) {
            $user->is_banned = $request->boolean('is_banned');
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('success', 'Data ' . $user->nama_lengkap . ' berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id_user === (int) Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $nama = $user->nama_lengkap;
        $user->delete();

        return back()->with('success', "Akun {$nama} berhasil dihapus.");
    }
}