<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $table->foreignId('kategori_aset_id')
                  ->nullable()
                  ->constrained('kategori_asets', 'id_aset', 'fk_aset_kategori')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $table->dropForeign('fk_aset_kategori');
            $table->dropColumn('kategori_aset_id');
        });
    }
};