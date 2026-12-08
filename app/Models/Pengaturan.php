<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'key',
        'value',
        'keterangan',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            return Cache::rememberForever("pengaturan.{$key}", function () use ($key, $default) {
                $record = static::where('key', $key)->first();
                return $record ? $record->value : $default;
            });
        } catch (Throwable $e) {
            return $default;
        }
    }

    public static function setValue(string $key, ?string $value, ?string $keterangan = null): void
    {
        $data = ['value' => $value];
        if ($keterangan !== null) {
            $data['keterangan'] = $keterangan;
        }

        static::updateOrCreate(['key' => $key], $data);
        Cache::forget("pengaturan.{$key}");
    }
}