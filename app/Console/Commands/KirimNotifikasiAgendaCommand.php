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

    protected $description = 'Buat notifikasi pengingat 2 bulan dan 1 bulan sebelum agenda (tanpa email/WA, idempoten)';

    public function handle(): int
    {
        $acuan = $this->option('tanggal')
            ? Carbon::parse($this->option('tanggal'))->startOfDay()
            : Carbon::today();

        $tgl2Bulan = $acuan->copy()->addMonthsNoOverflow(2)->toDateString();
        $tgl1Bulan = $acuan->copy()->addMonthNoOverflow()->toDateString();

        $agendas = DB::table('kegiatan as k')
            ->join('program_kerja as pk', 'pk.id_program_kerja', '=', 'k.id_program_kerja')
            ->whereNull('k.dihapus_pada')
            ->whereDate('k.tanggal_mulai', '>=', $acuan->toDateString())
            ->whereIn(DB::raw('DATE(k.tanggal_mulai)'), [$tgl2Bulan, $tgl1Bulan])
            ->select('k.id_kegiatan', 'k.nama_kegiatan', 'k.tanggal_mulai', 'pk.id_bidang')
            ->get();

        $adminIds = Pengguna::whereNull('dihapus_pada')
            ->whereHas('peran', fn ($q) => $q->whereIn('nama_peran', ['Admin', 'Sekretariat']))
            ->pluck('id_pengguna')
            ->all();

        $dibuat = 0;

        foreach ($agendas as $agenda) {
            $tgl = Carbon::parse($agenda->tanggal_mulai)->toDateString();
            $is2Bulan = $tgl === $tgl2Bulan;
            $jenis = $is2Bulan ? 'pengingat_2_bulan' : 'pengingat_1_bulan';
            $label = $is2Bulan ? '2 bulan' : '1 bulan';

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

        Log::info('notifikasi.agenda_harian', [
            'tanggal_acuan' => $acuan->toDateString(),
            'agenda_cocok' => $agendas->count(),
            'notifikasi_baru' => $dibuat,
        ]);

        $this->info("Selesai: {$dibuat} notifikasi baru dibuat.");

        return self::SUCCESS;
    }
}