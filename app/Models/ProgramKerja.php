<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProgramKerja extends Model
{
    protected $table = 'program_kerja';

    protected $primaryKey = 'id_program_kerja';

    protected $fillable = [
        'id_bidang',
        'nama_program',
        'tujuan',
        'sasaran_peserta',
        'metode',
        'tanggal_mulai',
        'tanggal_selesai',
        'tempat',
        'anggaran',
        'keterangan',
        'status',
        'tanggal_persetujuan',
        'disetujui_oleh',
        'catatan_revisi',
        'dihapus_pada',
        'diarsipkan_pada',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_persetujuan' => 'datetime',
            'dihapus_pada' => 'datetime',
            'diarsipkan_pada' => 'datetime',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNull('diarsipkan_pada');
    }
}