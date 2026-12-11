<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SupirSeeder extends Seeder
{
    public function run(): void
    {
        $daftarSupir = [
            [
                'identitas'       => 'DRV-001',
                'nama_lengkap'    => 'Budi Santoso',
                'unit_organisasi' => 'Pool Kendaraan Sarpras',
                'role'            => 'Supir',
                'jenis_sim'       => 'SIM A',
                'no_hp'           => '081234567801',
                'status_supir'    => 'Siap Tugas',
                'is_banned'       => false,
                'password'        => Hash::make('password123'),
            ],
            [
                'identitas'       => 'DRV-002',
                'nama_lengkap'    => 'Slamet Riyadi',
                'unit_organisasi' => 'Pool Kendaraan Sarpras',
                'role'            => 'Supir',
                'jenis_sim'       => 'SIM B1',
                'no_hp'           => '081234567802',
                'status_supir'    => 'Siap Tugas',
                'is_banned'       => false,
                'password'        => Hash::make('password123'),
            ],
            [
                'identitas'       => 'DRV-003',
                'nama_lengkap'    => 'Hendra Wijaya',
                'unit_organisasi' => 'Pool Kendaraan Sarpras',
                'role'            => 'Supir',
                'jenis_sim'       => 'SIM A',
                'no_hp'           => '081234567803',
                'status_supir'    => 'Libur',
                'is_banned'       => false,
                'password'        => Hash::make('password123'),
            ],
        ];

        foreach ($daftarSupir as $data) {
            User::updateOrCreate(
                ['identitas' => $data['identitas']],
                $data
            );
        }
    }
}
