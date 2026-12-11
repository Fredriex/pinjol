<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'id_user';

    protected $fillable = [
        'identitas',
        'nama_lengkap',
        'password',
        'role',
        'unit_organisasi',
        'is_banned',
        'jenis_sim',
        'no_hp',
        'status_supir',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function hasRole(string $role): bool
    {
        return strcasecmp(trim((string) $this->role), trim($role)) === 0;
    }

    public function hasAnyRole(array $roles): bool
    {
        $userRole = strtolower(trim((string) $this->role));
        $normalized = array_map(fn ($r) => strtolower(trim((string) $r)), $roles);

        return in_array($userRole, $normalized, true);
    }

    public function tugasMengemudi()
    {
        $userPk = $this->getKeyName();
        return $this->hasMany(Peminjaman::class, 'supir_id', $userPk);
    }
}
