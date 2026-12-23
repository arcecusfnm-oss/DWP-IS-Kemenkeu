<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LaporanKegiatan extends Model
{
    protected $table = 'laporan_kegiatan';

    protected $primaryKey = 'id_laporan_kegiatan';

    protected $fillable = [
        'id_kegiatan',
        'id_bidang',
        'judul_kegiatan',
        'tanggal_kegiatan',
        'penjelasan_singkat',
        'status',
        'dibuat_oleh',
        'dikirim_pada',
        'dikirim_oleh',
        'diperiksa_pada',
        'diperiksa_oleh',
        'dikembalikan_pada',
        'dikembalikan_oleh',
        'catatan',
        'diarsipkan_pada',
        'laporan_realisasi_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'dikirim_pada' => 'datetime',
            'diperiksa_pada' => 'datetime',
            'dikembalikan_pada' => 'datetime',
            'diarsipkan_pada' => 'datetime',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNull('diarsipkan_pada');
    }
}