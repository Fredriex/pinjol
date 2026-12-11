<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            if (!Schema::hasColumn('aset', 'plat_nomor')) {
                $table->string('plat_nomor', 20)->nullable()->after('nama_aset');
            }
            if (!Schema::hasColumn('aset', 'kapasitas_penumpang')) {
                $table->unsignedTinyInteger('kapasitas_penumpang')->nullable()->after('plat_nomor');
            }
            if (!Schema::hasColumn('aset', 'wajib_sim')) {
                $table->string('wajib_sim', 15)->nullable()->after('kapasitas_penumpang');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $cols = array_filter(
                ['plat_nomor', 'kapasitas_penumpang', 'wajib_sim'],
                fn ($col) => Schema::hasColumn('aset', $col)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
