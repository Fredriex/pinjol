<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah atribut kendaraan pada tabel asets
        if (Schema::hasTable('asets')) {
            Schema::table('asets', function (Blueprint $table) {
                if (!Schema::hasColumn('asets', 'plat_nomor')) {
                    $table->string('plat_nomor', 20)->nullable()->after('nama_aset');
                }
                if (!Schema::hasColumn('asets', 'kapasitas_penumpang')) {
                    $table->unsignedTinyInteger('kapasitas_penumpang')->nullable()->after('plat_nomor');
                }
                if (!Schema::hasColumn('asets', 'wajib_sim')) {
                    $table->string('wajib_sim', 15)->nullable()->after('kapasitas_penumpang'); // SIM A / SIM B1
                }
            });
        }

        // 2. Tambah atribut supir pada tabel users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'jenis_sim')) {
                    $table->string('jenis_sim', 15)->nullable()->after('role'); // SIM A / SIM B1
                }
                if (!Schema::hasColumn('users', 'no_hp')) {
                    $table->string('no_hp', 20)->nullable()->after('jenis_sim');
                }
                if (!Schema::hasColumn('users', 'status_supir')) {
                    $table->string('status_supir', 25)->default('Siap Tugas')->after('no_hp'); // Siap Tugas / Libur
                }
            });
        }

        // 3. Tambah kolom penugasan supir & inspeksi kendaraan pada tabel peminjaman
        if (Schema::hasTable('peminjaman')) {
            Schema::table('peminjaman', function (Blueprint $table) {
                if (!Schema::hasColumn('peminjaman', 'butuh_supir')) {
                    $table->boolean('butuh_supir')->default(false)->after('tujuan_penggunaan');
                }
                if (!Schema::hasColumn('peminjaman', 'supir_id')) {
                    $table->unsignedBigInteger('supir_id')->nullable()->after('butuh_supir');
                }
                if (!Schema::hasColumn('peminjaman', 'no_sim_peminjam')) {
                    $table->string('no_sim_peminjam', 30)->nullable()->after('supir_id');
                }
                if (!Schema::hasColumn('peminjaman', 'km_awal')) {
                    $table->unsignedInteger('km_awal')->nullable()->after('no_sim_peminjam');
                }
                if (!Schema::hasColumn('peminjaman', 'km_akhir')) {
                    $table->unsignedInteger('km_akhir')->nullable()->after('km_awal');
                }
                if (!Schema::hasColumn('peminjaman', 'bbm_awal')) {
                    $table->string('bbm_awal', 20)->nullable()->after('km_akhir');
                }
                if (!Schema::hasColumn('peminjaman', 'bbm_akhir')) {
                    $table->string('bbm_akhir', 20)->nullable()->after('bbm_awal');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('peminjaman')) {
            Schema::table('peminjaman', function (Blueprint $table) {
                $cols = array_filter(
                    ['butuh_supir', 'supir_id', 'no_sim_peminjam', 'km_awal', 'km_akhir', 'bbm_awal', 'bbm_akhir'],
                    fn ($col) => Schema::hasColumn('peminjaman', $col)
                );
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = array_filter(
                    ['jenis_sim', 'no_hp', 'status_supir'],
                    fn ($col) => Schema::hasColumn('users', $col)
                );
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('asets')) {
            Schema::table('asets', function (Blueprint $table) {
                $cols = array_filter(
                    ['plat_nomor', 'kapasitas_penumpang', 'wajib_sim'],
                    fn ($col) => Schema::hasColumn('asets', $col)
                );
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
