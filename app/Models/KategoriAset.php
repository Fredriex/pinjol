<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KategoriAset extends Model
{
    use HasFactory;

    protected $table = 'kategori_asets';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'deskripsi',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (KategoriAset $kategori) {
            if (empty($kategori->kode_kategori)) {
                $kategori->kode_kategori = static::generateKode();
            }
        });
    }

    public static function generateKode(): string
    {
        $lastNumber = static::where('kode_kategori', 'like', 'KAT-%')
            ->lockForUpdate()
            ->pluck('kode_kategori')
            ->map(fn ($kode) => (int) preg_replace('/^KAT-/', '', $kode))
            ->max() ?? 0;

        $nextNumber = $lastNumber + 1;

        return 'KAT-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function asets()
    {
        return $this->hasMany(Aset::class, 'kategori_aset_id');
    }
}