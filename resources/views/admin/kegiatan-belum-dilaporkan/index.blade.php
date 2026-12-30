@extends('layouts.admin')

@section('title', 'Kegiatan Belum Dilaporkan')

@section('content')
<div class="content akun-page">
    <div class="bidang-header-card">
        <div class="bidang-header">
            <div>
                <h1>Kegiatan Belum Dilaporkan</h1>
                <p>Daftar kegiatan yang telah selesai tetapi belum memiliki laporan berstatus Terkirim atau Diperiksa.</p>
            </div>
            <a href="{{ route('admin.pemeriksaan-laporan.index') }}"
                style="display:inline-flex;align-items:center;gap:8px;padding:12px 20px;border:1px solid #8C3B14;border-radius:10px;background:#FFF1EC;color:#8C3B14;font-weight:600;text-decoration:none;">
                Pemeriksaan Laporan
            </a>
        </div>
    </div>

    <div class="bidang-card">
        <div class="akun-tabel-wrap">
            <table class="akun-tabel" id="tabelKegiatanBelumDilaporkan">
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>NAMA KEGIATAN</th>
                        <th>TANGGAL MULAI</th>
                        <th>TANGGAL SELESAI</th>
                        <th>BIDANG</th>
                        <th>STATUS LAPORAN</th>
                    </tr>
                </thead>
                <tbody id="bodyKegiatanBelumDilaporkan">
                    <tr>
                        <td colspan="6" style="text-align:center;padding:35px 12px;color:#777;">
                            Memuat data kegiatan...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p id="pesanKegiatanBelumDilaporkan" role="status" style="margin:14px 0 0;color:#777;" hidden></p>
    </div>
</div>

<style>
@media (max-width: 640px) {
    .akun-page #tabelKegiatanBelumDilaporkan {
        min-width: 0;
        width: 100%;
    }
    #tabelKegiatanBelumDilaporkan thead { display: none; }
    #tabelKegiatanBelumDilaporkan tr {
        display: block;
        padding: 10px 0;
        border-bottom: 1px solid #f6ebe5;
    }
    #tabelKegiatanBelumDilaporkan td {
        display: block;
        width: auto;
        padding: 3px 0;
        border: 0;
        text-align: left;
        overflow-wrap: anywhere;
    }
    #tabelKegiatanBelumDilaporkan td:first-child:not([colspan]) {
        display: none;
    }
    #tabelKegiatanBelumDilaporkan td:nth-child(3)::before {
        content: "Mulai: ";
    }
    #tabelKegiatanBelumDilaporkan td:nth-child(4)::before {
        content: "Selesai: ";
    }
    #tabelKegiatanBelumDilaporkan td:nth-child(5)::before {
        content: "Bidang: ";
    }
    #tabelKegiatanBelumDilaporkan td:nth-child(6)::before {
        content: "Status: ";
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('bodyKegiatanBelumDilaporkan');
    const pesan = document.getElementById('pesanKegiatanBelumDilaporkan');
    const url = @json(route('api.pemeriksaan-laporan.kegiatan-belum-terkirim'));

    function escapeHtml(value) {
        return String(value ?? '-').replace(/[&<>"']/g, function (char) {
            return ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[char];
        });
    }

    function formatTanggal(value) {
        if (!value) return '-';
        const tanggal = new Date(value + 'T00:00:00');
        if (Number.isNaN(tanggal.getTime())) return escapeHtml(value);
        return tanggal.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'long',
            year: 'numeric'
        });
    }

    function labelStatus(status) {
        if (!status) return 'Belum ada laporan';
        if (status === 'Draf') return 'Draf';
        if (status === 'Dikembalikan') return 'Dikembalikan';
        return status;
    }

    fetch(url, {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin'
    })
    .then(function (response) {
        if (!response.ok) throw new Error('Gagal memuat data kegiatan.');
        return response.json();
    })
    .then(function (hasil) {
        const data = Array.isArray(hasil.data) ? hasil.data : [];

        if (data.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" style="text-align:center;padding:35px 12px;color:#777;">
                        Data tidak ditemukan
                    </td>
                </tr>`;
            pesan.hidden = true;
            return;
        }

        tbody.innerHTML = data.map(function (item, index) {
            return `
                <tr>
                    <td>${index + 1}</td>
                    <td><strong>${escapeHtml(item.nama_kegiatan)}</strong></td>
                    <td>${formatTanggal(item.tanggal_mulai)}</td>
                    <td>${formatTanggal(item.tanggal_selesai)}</td>
                    <td>${escapeHtml(item.nama_bidang)}</td>
                    <td>${escapeHtml(labelStatus(item.status_laporan))}</td>
                </tr>`;
        }).join('');
    })
    .catch(function () {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" style="text-align:center;padding:35px 12px;color:#777;">
                    Data kegiatan gagal dimuat. Silakan coba lagi.
                </td>
            </tr>`;
    });
});
</script>
@endsection
