<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Aset extends Model
{
    protected $table = 'aset';
    protected $primaryKey = 'id_aset';
    public $timestamps = false;

    protected $fillable = [
        'kode_aset',
        'nama_aset',
        'kategori',
        'plat_nomor',
        'kapaitas_penumpang',
        'wajib_sim',
        'kondisi_saat_ini',
        'status_aktif',
        'kategori_aset_id',
    ];

    public function peminjaman()
    {
        return $this->hasMany(Peminjaman::class, 'id_aset', 'id_aset');
    }

    public function kategoriAset()
{
    return $this->belongsTo(KategoriAset::class, 'kategori_aset_id');
}
}
