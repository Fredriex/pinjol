<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';
    protected $primaryKey = 'id_peminjaman';
    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'id_aset',
        'id_admin_approval',
        'waktu_pengajuan',
        'waktu_mulai',
        'waktu_selesai',
        'tujuan_penggunaan',
        'butuh_supir',
        'supir_id',
        'no_sim_peminjam',
        'km_awal',
        'km_akhir',
        'bbm_awal',
        'bbm_akhir',
        'status_pengajuan',
        'batas_sla_admin',
    ];

    protected $casts = [
        'waktu_pengajuan' => 'datetime',
        'waktu_mulai'     => 'datetime',
        'waktu_selesai'   => 'datetime',
        'batas_sla_admin' => 'datetime',
        'butuh_supir'     => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function aset()
    {
        return $this->belongsTo(Aset::class, 'id_aset', 'id_aset');
    }

    public function inspeksi()
    {
        return $this->hasOne(InspeksiAset::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function supir()
    {
        return $this->belongsTo(User::class, 'supir_id', 'id_user');
    }
}