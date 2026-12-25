<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuktiTransaksi extends Model
{
    protected $table = 'bukti_transaksi';

    protected $primaryKey = 'id_bukti_transaksi';

    protected $fillable = [
        'id_transaksi_keuangan',
        'nama_asli',
        'path_penyimpanan',
        'mime_type',
        'ukuran_byte',
        'diunggah_oleh',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(
            TransaksiKeuangan::class,
            'id_transaksi_keuangan',
            'id_transaksi_keuangan'
        );
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(
            Pengguna::class,
            'diunggah_oleh',
            'id_pengguna'
        );
    }
}
