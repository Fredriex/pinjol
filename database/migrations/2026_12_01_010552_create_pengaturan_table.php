<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('value')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        // Isi nilai default Jam Operasional Gudang
        DB::table('pengaturan')->insert([
            [
                'key'        => 'jam_buka_gudang',
                'value'      => '08:00',
                'keterangan' => 'Jam mulai layanan pengambilan dan pengembalian aset di gudang',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key'        => 'jam_tutup_gudang',
                'value'      => '16:00',
                'keterangan' => 'Jam tutup layanan pengambilan dan pengembalian aset di gudang',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};