<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'id_pengguna',
        'id_kegiatan',
        'jenis',
        'tanggal_target',
        'judul',
        'pesan',
        'dibaca_pada',
        'dibuat_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_target' => 'date',
            'dibaca_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}