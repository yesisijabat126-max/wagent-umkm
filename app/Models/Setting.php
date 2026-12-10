<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan toko yang bisa diubah pemilik dari dashboard.
 * Disimpan sebagai pasangan key -> value.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    // Ambil semua pengaturan sebagai array ['store_name' => '...', ...]
    public static function allAsArray(): array
    {
        return static::pluck('value', 'key')->all();
    }

    // Simpan banyak pengaturan sekaligus
    public static function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}