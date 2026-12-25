<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransaksiKeuangan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'transaksi_keuangan';

    protected $primaryKey = 'id_transaksi_keuangan';

    public const DELETED_AT = 'dihapus_pada';

    protected $fillable = [
        'tanggal',
        'id_rekening',
        'jenis',
        'keterangan',
        'nominal',
        'status_pembayaran',
        'id_bidang',
        'id_kategori_keuangan',
        'id_program_kerja',
        'nomor_nota',
        'status_posting',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'      => 'date',
            'nominal'      => 'decimal:2',
            'dihapus_pada' => 'datetime',
            'diposting_pada' => 'datetime',
        ];
    }

    public function pemosting(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diposting_oleh', 'id_pengguna');
    }

    public function rekening(): BelongsTo
    {
        return $this->belongsTo(Rekening::class, 'id_rekening', 'id_rekening');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'id_bidang', 'id_bidang');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriKeuangan::class, 'id_kategori_keuangan', 'id_kategori_keuangan');
    }

    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id_program_kerja');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh', 'id_pengguna');
    }

    public function buktiTransaksi(): HasMany
    {
        return $this->hasMany(
            BuktiTransaksi::class,
            'id_transaksi_keuangan',
            'id_transaksi_keuangan'
        );
    }
}