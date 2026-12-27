<?php

namespace App\Console\Commands;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class KirimNotifikasiAgendaCommand extends Command
{
    protected $signature = 'notifikasi:agenda-harian {--tanggal=}';

    protected $description = 'Buat notifikasi pengingat agenda dan laporan kegiatan (tanpa email/WA, idempoten)';

    public function handle(): int
    {
        $acuan = $this->option('tanggal')
            ? Carbon::parse($this->option('tanggal'))->startOfDay()
            : Carbon::today();

        // Hitung mundur dari tanggal_mulai. Kalau dihitung maju dari tanggal acuan,
        // agenda akhir bulan terlewat (28 Feb + 2 bulan = 28 Apr, bukan 30 Apr).
        $jenisPengingat = function (string $tanggalMulai) use ($acuan): ?array {
            foreach ([2, 1] as $bulan) {
                if (Carbon::parse($tanggalMulai)->startOfDay()->subMonthsNoOverflow($bulan)->isSameDay($acuan)) {
                    return ["pengingat_{$bulan}_bulan", "{$bulan} bulan"];
                }
            }

            return null;
        };

        $agendas = DB::table('kegiatan as k')
            ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'k.id_program_kerja')
            ->whereNull('k.dihapus_pada')
            ->whereDate('k.tanggal_mulai', '>=', $acuan->copy()->addMonthNoOverflow()->toDateString())
            ->whereDate('k.tanggal_mulai', '<=', $acuan->copy()->addMonthsNoOverflow(2)->endOfMonth()->toDateString())
            ->select('k.id_kegiatan', 'k.nama_kegiatan', 'k.tanggal_mulai', 'pk.id_bidang')
            ->get()
            ->filter(fn ($agenda) => $jenisPengingat($agenda->tanggal_mulai) !== null);

        $adminIds = Pengguna::whereNull('dihapus_pada')
            ->whereHas('peran', fn ($q) => $q->whereIn('nama_peran', ['Admin', 'Sekretariat']))
            ->pluck('id_pengguna')
            ->all();

        $dibuat = 0;

        foreach ($agendas as $agenda) {
            $tgl = Carbon::parse($agenda->tanggal_mulai)->toDateString();
            [$jenis, $label] = $jenisPengingat($agenda->tanggal_mulai);

            $bidangUserIds = Pengguna::whereNull('dihapus_pada')
                ->where('id_bidang', $agenda->id_bidang)
                ->whereHas('peran', fn ($q) => $q->whereIn('nama_peran', ['Pimpinan Bidang', 'Anggota Bidang']))
                ->pluck('id_pengguna')
                ->all();

            $penerimaIds = array_unique(array_merge($adminIds, $bidangUserIds));

            foreach ($penerimaIds as $idPengguna) {
                $notif = Notifikasi::firstOrCreate(
                    [
                        'id_pengguna' => $idPengguna,
                        'id_kegiatan' => $agenda->id_kegiatan,
                        'jenis' => $jenis,
                        'tanggal_target' => $tgl,
                    ],
                    [
                        'judul' => "Pengingat Agenda ({$label} lagi): {$agenda->nama_kegiatan}",
                        'pesan' => "Agenda {$agenda->nama_kegiatan} akan dilaksanakan pada {$tgl} ({$label} lagi).",
                        'dibuat_pada' => now(),
                    ]
                );

                if ($notif->wasRecentlyCreated) {
                    $dibuat++;
                }
            }
        }

        // T-013 (B-115): pengingat laporan pada hari ke-7 setelah kegiatan.
        // Batas pengumpulan laporan adalah hari ke-14 setelah tanggal kegiatan.
        $tglKegiatanTujuhHariLalu = $acuan->copy()->subDays(7)->toDateString();

        $kegiatanBelumTerkirim = DB::table('kegiatan as k')
            ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'k.id_program_kerja')
            ->whereNull('k.dihapus_pada')
            ->whereDate('k.tanggal_mulai', $tglKegiatanTujuhHariLalu)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('laporan_kegiatan as lk')
                    ->whereColumn('lk.id_kegiatan', 'k.id_kegiatan')
                    ->whereIn('lk.status', ['Terkirim', 'Diperiksa']);
            })
            ->select(
                'k.id_kegiatan',
                'k.nama_kegiatan',
                'k.tanggal_mulai',
                'pk.id_bidang'
            )
            ->get();

        $pengingatLaporanDibuat = 0;

        foreach ($kegiatanBelumTerkirim as $kegiatan) {
            $tglKegiatan = Carbon::parse($kegiatan->tanggal_mulai)->toDateString();
            $tglBatasLaporan = Carbon::parse($tglKegiatan)->addDays(14)->toDateString();

            $penerimaLaporanIds = Pengguna::whereNull('dihapus_pada')
                ->where('id_bidang', $kegiatan->id_bidang)
                ->whereHas('peran', fn ($q) => $q->whereIn(
                    'nama_peran',
                    ['Pimpinan Bidang', 'Anggota Bidang']
                ))
                ->pluck('id_pengguna')
                ->all();

            foreach ($penerimaLaporanIds as $idPengguna) {
                $notif = Notifikasi::firstOrCreate(
                    [
                        'id_pengguna' => $idPengguna,
                        'id_kegiatan' => $kegiatan->id_kegiatan,
                        'jenis' => 'pengingat_laporan_hari_7',
                        'tanggal_target' => $tglBatasLaporan,
                    ],
                    [
                        'judul' => "Pengingat Laporan: {$kegiatan->nama_kegiatan}",
                        'pesan' => "Laporan kegiatan {$kegiatan->nama_kegiatan} belum berstatus Terkirim. Batas pengumpulan laporan adalah {$tglBatasLaporan} (hari ke-14 setelah kegiatan), sisa 7 hari saat pengingat ini dibuat.",
                        'dibuat_pada' => now(),
                    ]
                );

                if ($notif->wasRecentlyCreated) {
                    $pengingatLaporanDibuat++;
                }
            }
        }

        Log::info('notifikasi.pengingat_laporan_hari_7', [
            'tanggal_acuan' => $acuan->toDateString(),
            'tanggal_kegiatan_yang_diperiksa' => $tglKegiatanTujuhHariLalu,
            'kegiatan_belum_terkirim' => $kegiatanBelumTerkirim->count(),
            'notifikasi_baru' => $pengingatLaporanDibuat,
        ]);

        Log::info('notifikasi.agenda_harian', [
            'tanggal_acuan' => $acuan->toDateString(),
            'agenda_cocok' => $agendas->count(),
            'notifikasi_baru' => $dibuat,
        ]);

        $this->info("Selesai: {$dibuat} notifikasi baru dibuat.");

        return self::SUCCESS;
    }
}