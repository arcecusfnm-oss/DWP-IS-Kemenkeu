@extends($layout)

@section('title', 'Halaman Bidang')

@section('content')
<style>
    .hb-kartu{background:#fff;border-radius:16px;margin:16px;padding:24px 28px 32px;box-shadow:0 1px 3px rgba(0,0,0,.08)}
    .hb-remah{font-size:12px;color:#7a6558;margin:0 0 18px}
    .hb-remah a{color:#7a6558;text-decoration:none}
    .hb-remah strong{color:#3b2417}
    .hb-kepala{background:#fdf0e6;border:1px solid #f6e0cf;border-radius:10px;padding:20px 24px;margin-bottom:24px}
    .hb-kepala h1{font-family:Gelasio,serif;font-size:26px;color:#3b2417;margin:0}
    .hb-kepala p{margin:4px 0 0;font-size:12px;color:#7a6558}
    .hb-bagian h2{font-family:Gelasio,serif;font-size:18px;color:#3b2417;margin:24px 0 10px}
    .hb-tabel{width:100%;border-collapse:separate;border-spacing:0;border:1px solid #f1dccb;border-radius:10px;overflow:hidden;font-size:13px}
    .hb-tabel th{background:#fce6d6;color:#3b2417;font-size:11px;letter-spacing:.04em;text-transform:uppercase;text-align:left;padding:13px 16px}
    .hb-tabel td{padding:14px 16px;color:#3b2417;border-top:1px solid #f3e6da}
    .hb-tabel .hb-kanan{text-align:right}
    .hb-kosong{border:1.5px dashed #ecd5c3;background:#fff8f2;border-radius:10px;padding:28px;text-align:center;font-size:12px;color:#7a6558}
    .hb-pil{display:inline-block;padding:3px 12px;border-radius:999px;font-size:11px;font-weight:600;border:1px solid transparent}
    .hb-pil.hijau{background:#d9f7e6;color:#166534;border-color:#a7e8c3}
    .hb-pil.biru{background:#e0e7ff;color:#3730a3;border-color:#c7d2fe}
    .hb-pil.kuning{background:#fef3c7;color:#92400e;border-color:#fde68a}
    .hb-pil.oranye{background:#fdebd8;color:#9a4a12;border-color:#f7cfa6}
    .hb-pil.abu{background:#f3f4f6;color:#4b5563;border-color:#e5e7eb}
    .hb-pil.merah{background:#fee2e2;color:#991b1b;border-color:#fecaca}
    .hb-tt{text-align:center;padding:48px 16px}
    .hb-tt .ikon{width:64px;height:64px;border-radius:50%;background:#fdf0e6;border:1px solid #f6e0cf;display:inline-flex;align-items:center;justify-content:center;color:#8c3a14}
    .hb-tt h2{font-family:Gelasio,serif;font-size:24px;color:#3b2417;margin:16px 0 4px}
    .hb-tt p{font-size:13px;color:#7a6558;margin:0 0 18px}
    .hb-tt a{display:inline-block;background:#8c3a14;color:#fff;text-decoration:none;padding:10px 24px;border-radius:8px;font-size:13px;font-weight:600}
    .hb-tabel-bungkus{overflow-x:auto;-webkit-overflow-scrolling:touch;border:1px solid #f1dccb;border-radius:10px}
    .hb-tabel-bungkus .hb-tabel{border:none;border-radius:0;min-width:420px}
    @media (max-width:640px){
        .hb-kartu{margin:10px;padding:16px 14px 24px}
        .hb-kepala{padding:16px}
        .hb-kepala h1{font-size:22px}
        .hb-tabel th{padding:10px 12px}
        .hb-tabel td{padding:10px 12px;white-space:nowrap}
    }
</style>

<div class="hb-kartu" id="hb"
     data-url="{{ route('api.bidang.show', $idBidang) }}"
     data-dasbor="{{ $urlDasbor }}">
    <nav class="hb-remah" aria-label="Breadcrumb">
        <a href="{{ $urlDasbor }}">Dasbor</a> › <strong>Halaman Bidang</strong>
    </nav>
    <div id="hb-isi"></div>
</div>

<script>
(function () {
    var root = document.getElementById('hb');
    var isi = document.getElementById('hb-isi');
    var fmtTgl = new Intl.DateTimeFormat('id-ID', {day: '2-digit', month: 'short', year: 'numeric'});

    function el(tag, cls, teks) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (teks != null) n.textContent = teks;
        return n;
    }
    function tgl(s) {
        if (!s) return '-';
        var d = new Date(s);
        return isNaN(d) ? '-' : fmtTgl.format(d);
    }
    function pil(status) {
        var peta = {Disetujui: 'hijau', Terkirim: 'biru', Diperiksa: 'kuning', Dikembalikan: 'oranye', Draf: 'abu', Ditolak: 'merah'};
        return el('span', 'hb-pil ' + (peta[status] || 'abu'), status);
    }
    function bagian(judul, kolom, baris, pesan) {
        var s = el('section', 'hb-bagian');
        s.appendChild(el('h2', null, judul));
        if (!baris.length) {
            s.appendChild(el('div', 'hb-kosong', pesan));
            return s;
        }
        var t = el('table', 'hb-tabel');
        var trh = el('tr');
        kolom.forEach(function (k) { trh.appendChild(el('th', k.kanan ? 'hb-kanan' : null, k.label)); });
        t.appendChild(el('thead')).appendChild(trh);
        var tb = el('tbody');
        baris.forEach(function (r) {
            var tr = el('tr');
            kolom.forEach(function (k) {
                var td = el('td', k.kanan ? 'hb-kanan' : null);
                var v = k.isi(r);
                // Draf boleh tanpa judul/tanggal: nilai kosong tampil "-" (bukan membuat halaman gagal).
                if (v == null || v === '') v = '-';
                td.appendChild(typeof v === 'string' ? document.createTextNode(v) : v);
                tr.appendChild(td);
            });
            tb.appendChild(tr);
        });
        t.appendChild(tb);
        var bungkus = el('div', 'hb-tabel-bungkus');
        bungkus.appendChild(t);
        s.appendChild(bungkus);
        return s;
    }
    function tidakDitemukan(pesan) {
        isi.replaceChildren();
        var w = el('div', 'hb-tt');
        w.innerHTML = '<span class="ikon"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .8-1 1.5M12 17h.01"/></svg></span>';
        w.appendChild(el('h2', null, 'Bidang tidak ditemukan'));
        w.appendChild(el('p', null, pesan || 'Bidang yang Anda cari tidak ada.'));
        var a = el('a', null, 'Kembali ke Dasbor');
        a.href = root.dataset.dasbor;
        w.appendChild(a);
        isi.appendChild(w);
    }

    fetch(root.dataset.url, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
        .then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (j) { return {res: res, j: j}; });
        })
        .then(function (o) {
            if (o.res.status === 404) return tidakDitemukan();
            if (!o.res.ok) return tidakDitemukan(o.j.pesan || 'Halaman bidang belum bisa dimuat.');
            var d = o.j;
            isi.replaceChildren();

            var kepala = el('div', 'hb-kepala');
            var namaBidang = /^bidang\s/i.test(d.bidang.nama_bidang) ? d.bidang.nama_bidang : 'Bidang ' + d.bidang.nama_bidang;
            kepala.appendChild(el('h1', null, namaBidang));
            kepala.appendChild(el('p', null, 'Penanggung Jawab: ' + d.penanggung_jawab_sistem));
            isi.appendChild(kepala);

            isi.appendChild(bagian('Program Kerja', [
                {label: 'Nama Program', isi: function (r) { return r.nama_program; }},
                {label: 'Status', kanan: true, isi: function (r) { return pil(r.status); }}
            ], d.program_kerja.data, d.program_kerja.pesan));

            isi.appendChild(bagian('Laporan Kegiatan', [
                {label: 'Kegiatan', isi: function (r) { return r.judul_kegiatan; }},
                {label: 'Tanggal', isi: function (r) { return tgl(r.tanggal_kegiatan); }},
                {label: 'Status', kanan: true, isi: function (r) { return pil(r.status); }}
            ], d.laporan_kegiatan.data, d.laporan_kegiatan.pesan));

            var adaPeran = d.anggota.data.some(function (a) { return a.peran; });
            var kolomAnggota = [{label: 'Nama', isi: function (a) { return a.nama_lengkap; }}];
            if (adaPeran) kolomAnggota.push({label: 'Peran', isi: function (a) { return a.peran || '-'; }});
            isi.appendChild(bagian('Anggota', kolomAnggota, d.anggota.data, d.anggota.pesan));
        })
        .catch(function () { tidakDitemukan('Halaman bidang belum bisa dimuat. Silakan coba lagi.'); });
})();
</script>
@endsection