@extends('layouts.pelanggan')

@section('title', 'Riwayat Pesanan')

@push('head')
<style>
    .rw { --m:var(--maroon,#861b3a); --md:var(--maroon-dk,#5a142d); --ln:var(--line,#ecd9de);
          --soft:#fbeef1; --gray:#e4d3d9;
          max-width:1100px; margin:0 auto; padding:16px 16px 104px; color:#3a1020; }
    .rw *, .rw *::before, .rw *::after { box-sizing:border-box; }

    .rw-title { margin:8px 0 0; font-family:"Playfair Display", Georgia, "Times New Roman", serif; font-size:30px; font-weight:700; line-height:1.15; color:var(--m); }
    .rw-sub { margin:6px 0 0; font-size:12px; line-height:1.5; color:#6b5a60; }
    .rw-flash { margin:14px 0 0; padding:12px 16px; border-radius:14px; font-size:13px; background:#dcf4e1; color:#1f6b36; }
    .rw-flash.err { background:#fde1e5; color:#b3263f; }

    .rw-tabs { display:flex; gap:8px; margin:16px -16px; padding:4px 16px 8px; overflow-x:auto; scrollbar-width:none; }
    .rw-tabs::-webkit-scrollbar { display:none; }
    .rw-cari { display:flex; gap:10px; align-items:center; margin:16px 0 0; }
    .rw-cari input[type=search] { flex:1; min-width:0; padding:11px 18px; border:1.5px solid var(--ln); border-radius:999px; background:#fff; font:inherit; font-size:13px; color:#3a1020; }
    .rw-cari input[type=search]:focus { outline:2px solid var(--m); outline-offset:1px; }
    .rw-cari .rw-btn { flex:none; min-width:0; padding:11px 22px; }
    .rw-tab { flex:none; padding:9px 18px; border-radius:999px; background:#fff; font-size:11.5px; font-weight:700; color:#3a1020; text-decoration:none; box-shadow:0 2px 8px rgba(122,31,61,.08); }
    .rw-tab.on { color:#fff; background:linear-gradient(135deg, #941b43, #64152f); box-shadow:0 6px 14px rgba(90,20,45,.24); }

    .rw-card { margin-bottom:24px; overflow:hidden; border:1px solid rgba(139,35,66,.08); border-radius:24px; background:#fff; box-shadow:0 10px 28px rgba(122,31,61,.10); }
    .rw-head { display:grid; grid-template-columns:1fr auto; align-items:center; gap:8px 12px; padding:15px 18px; background:linear-gradient(105deg,#fbeaf0,#fff5f7); border-bottom:1px solid #f5e2e8; }
    .rw-jenis { font-size:11px; font-weight:850; letter-spacing:.45px; color:#641b37; }
    .rw-meta { grid-column:1 / -1; display:flex; flex-wrap:wrap; gap:5px 18px; font-size:11px; color:#8a7078; }
    .rw-meta strong { color:var(--m); }
    .rw-badge { padding:7px 13px; border-radius:999px; font-size:10px; font-weight:800; white-space:nowrap; }
    .rw-b-warn { background:#fff0bf; color:#855800; }
    .rw-b-ship { background:#eadcf8; color:#5b2a86; }
    .rw-b-info { background:#e2f0fc; color:#1d5f93; }
    .rw-b-ok { background:#dcf4e1; color:#1f6b36; }
    .rw-b-bad { background:#fde1e5; color:#b3263f; }

    .rw-body { display:grid; gap:20px; padding:20px 18px 22px; }
    .rw-row { display:grid; gap:16px; }
    .rw-prod { display:flex; align-items:flex-start; gap:15px; min-width:0; }
    .rw-thumb { flex:none; display:grid; place-items:center; width:88px; height:88px; overflow:hidden; border-radius:18px; background:linear-gradient(135deg,#f7d3de,#f2c4d2); }
    .rw-thumb img { display:block; width:100%; height:100%; object-fit:cover; }
    .rw-name { margin:3px 0 0; font-size:15px; font-weight:850; line-height:1.35; color:#3a1020; }
    .rw-line { margin:6px 0 0; font-size:11px; line-height:1.55; color:#806b73; overflow-wrap:anywhere; }
    .rw-pay { margin:0; padding:0 4px; font-size:11px; font-weight:600; color:#806b73; }
    .rw-chip { display:inline-block; margin-left:4px; padding:3px 10px; border-radius:999px; font-size:10.5px; font-weight:800; }
    .rw-chip.ok { background:#dcf4e1; color:#1f6b36; }
    .rw-chip.wait { background:#fff0bf; color:#855800; }
    .rw-summary { display:grid; gap:10px; align-content:start; align-self:start; min-width:0; padding:14px 16px; border-radius:17px; background:linear-gradient(145deg,#fff3f6,#fbe8ef); }
    .rw-total { display:flex; align-items:baseline; justify-content:space-between; gap:8px; padding:0 0 10px; border-bottom:1px solid #efcbd7; }
    .rw-total span { font-size:11px; color:#806b73; white-space:nowrap; }
    .rw-total strong { font-size:21px; font-weight:850; color:var(--m); white-space:nowrap; }
    .rw-total strong.kasir { color:#3a1020; }
    .rw-total:last-child { padding-bottom:0; border-bottom:0; }
    .rw-rincian { display:grid; gap:7px; padding:0; border-radius:0; background:transparent; font-size:11px; }
    .rw-rincian p { display:flex; justify-content:space-between; gap:12px; margin:0; color:#806b73; }
    .rw-rincian b { color:#3a1020; white-space:nowrap; }
    .rw-rincian .jumlah { padding-top:8px; border-top:1px dashed #e8bdcb; font-weight:800; }
    .rw-rincian .jumlah b { color:var(--m); }

    .rw-timeline { padding:17px 16px; border-radius:18px; background:linear-gradient(110deg,#fbeaf0,#fff2f6); }
    .rw-tl-title { margin:0 0 16px 4px; font-size:12px; font-weight:850; color:#641b37; }
    .rw-steps { display:flex; }
    .rw-step { position:relative; flex:1; display:flex; flex-direction:column; align-items:center; text-align:center; min-width:0; }
    .rw-step + .rw-step::before { content:""; position:absolute; top:12px; left:-50%; width:100%; height:4px; background:#e7cfd7; }
    .rw-step.reach + .rw-step.reach::before { background:var(--m); }
    .rw-dot { position:relative; z-index:1; display:grid; place-items:center; width:27px; height:27px; border:2px solid #fff; border-radius:50%; font-size:11px; font-weight:850; background:#e7d5dc; color:#806b73; box-shadow:0 0 0 1px #e7d5dc; }
    .rw-step.done .rw-dot { background:var(--m); color:#fff; box-shadow:0 0 0 1px var(--m); }
    .rw-step.now .rw-dot { background:#fff; border:4px solid var(--m); box-shadow:0 0 0 6px rgba(134,27,58,.15); }
    .rw-sn { margin-top:9px; padding:0 3px; font-size:10px; font-weight:800; line-height:1.3; color:#3a1020; }
    .rw-st { margin-top:4px; min-height:1.2em; font-size:9px; color:#8a7078; }

    .rw-info { display:grid; gap:6px; padding:12px 14px; border:1px solid var(--ln); border-radius:14px; font-size:10.5px; font-weight:600; line-height:1.5; }
    .rw-info em { font-style:normal; font-weight:800; color:var(--m); }
    .rw-cancel { padding:13px 15px; border-radius:14px; background:#fdecef; color:#b3263f; font-size:11.5px; }

    /* Tombol aksi: hanya tombol, satu baris rapi */
    .rw-actions { display:flex; flex-wrap:wrap; align-items:center; gap:10px; padding-top:2px; }
    .rw-btn { flex:1 1 150px; padding:11px 22px; border:1.5px solid var(--m); border-radius:999px; background:#fff; font-family:inherit; font-size:11.5px; font-weight:850; text-align:center; text-decoration:none; color:var(--m); cursor:pointer; transition:background .2s ease,transform .2s ease; }
    .rw-btn:hover { background:#fff3f6; transform:translateY(-1px); }
    .rw-btn.fill { background:linear-gradient(135deg,#941b43,#64152f); border-color:transparent; color:#fff; }
    .rw-btn.fill:hover { background:linear-gradient(135deg,#811638,#541126); }
    .rw-btn.danger { color:#b3263f; border-color:#b3263f; }
    .rw-btn.danger:hover { background:#fdecef; }
    .rw-btn.danger-fill { background:#b3263f; border-color:#b3263f; color:#fff; }
    .rw-btn.danger-fill:hover { background:#951f34; }

    /* Jendela konfirmasi batal */
    .rw-dialog { width:min(92vw,380px); padding:22px; border:0; border-radius:20px; box-shadow:0 20px 50px rgba(60,10,30,.3); color:#3a1020; }
    .rw-dialog::backdrop { background:rgba(40,10,25,.45); }
    .rw-dialog h3 { margin:0 0 6px; font-size:16px; color:var(--m); }
    .rw-dialog p { margin:0 0 14px; font-size:13px; color:#806b73; }
    .rw-dialog input[type=text] { width:100%; padding:11px 14px; border:1.5px solid var(--ln); border-radius:12px; background:#fff; font:inherit; font-size:13px; color:#3a1020; }
    .rw-ketik { display:flex; align-items:center; gap:8px; }
    .rw-ketik[hidden] { display:none; }
    .rw-ketik input { flex:1; min-width:0; }
    .rw-kembali { flex:none; width:38px; height:38px; border:1.5px solid var(--ln); border-radius:12px; background:#fff; font-size:20px; line-height:1; color:#806b73; cursor:pointer; }
    .rw-kembali:hover { background:#fff3f6; color:var(--m); }
    .rw-dialog select { width:100%; padding:11px 14px; border:1.5px solid var(--ln); border-radius:12px; background:#fff; font:inherit; font-size:13px; color:#3a1020; }
    .rw-dialog .rw-lain { display:block; width:100%; margin-top:10px; padding:11px 14px; border:1.5px solid var(--ln); border-radius:12px; background:#fff; font:inherit; font-size:13px; color:#3a1020; resize:none; }
    .rw-dialog .rw-lain[hidden] { display:none; }
    .rw-dialog-act { display:flex; gap:10px; margin-top:16px; }
    .rw-dialog-act .rw-btn { flex:1; min-width:0; }

    .rw-empty { padding:40px 20px; border-radius:22px; background:#fff; text-align:center; box-shadow:0 6px 18px rgba(122,31,61,.08); }
    .rw-empty b { display:block; font-size:14px; }
    .rw-empty p { margin:6px 0 16px; font-size:11.5px; color:#8a7078; }
    .rw-empty .rw-btn { display:inline-block; flex:none; padding:11px 26px; }
    .rw-pager { display:flex; justify-content:center; gap:8px; margin-top:20px; font-size:11.5px; }
    .rw-pager a { padding:9px 16px; border-radius:999px; background:#fff; color:#3a1020; text-decoration:none; box-shadow:0 2px 8px rgba(122,31,61,.08); }

    .rw-left { display:grid; gap:12px; min-width:0; }
    .rw-addr { display:grid; gap:3px; padding:13px 15px; border:1px solid var(--ln); border-radius:14px; background:#fff; font-size:12px; line-height:1.5; color:#3a1020; }
    .rw-addr-l { font-size:10.5px; font-weight:800; letter-spacing:.06em; color:#806b73; }
    .rw-note { margin-top:16px; padding:12px 14px; border-radius:12px; background:#fff; font-size:12px; line-height:1.5; }

    /* Lihat Detail */
    .rw-detail { padding:16px; border-radius:18px; background:#fff; border:1px solid var(--ln); }
    .rw-detail[hidden] { display:none; }
    .rw-it { display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid #f5e2e8; }
    .rw-it-img { flex:none; display:grid; place-items:center; width:52px; height:52px; overflow:hidden; border-radius:12px; background:linear-gradient(135deg,#f7d3de,#f2c4d2); }
    .rw-it-img img { width:100%; height:100%; object-fit:cover; }
    .rw-it-main { flex:1; min-width:0; display:grid; gap:2px; }
    .rw-it-main b { font-size:13px; color:#3a1020; }
    .rw-it-main span { font-size:12px; color:#806b73; }
    .rw-it-sub { font-size:13px; color:var(--m); white-space:nowrap; }
    .rw-detail-total { display:grid; gap:6px; margin-top:12px; font-size:12.5px; color:#806b73; }
    .rw-detail-total p { display:flex; justify-content:space-between; gap:12px; margin:0; }
    .rw-detail-total .grand { padding-top:8px; border-top:1px dashed #e8bdcb; font-weight:800; color:#3a1020; }

    @media (min-width:768px) {
        .rw { padding:32px 24px 56px; }
        .rw-title { font-size:36px; }
        .rw-sub { font-size:13px; }
        .rw-tabs { margin:20px 0; padding:4px 2px 8px; }
        .rw-head { grid-template-columns:auto minmax(0,1fr) auto; gap:0 22px; padding:16px 26px; }
        .rw-jenis { grid-column:1; grid-row:1; font-size:13px; }
        .rw-meta { grid-column:2; grid-row:1; gap:2px 22px; font-size:12px; }
        .rw-badge { grid-column:3; grid-row:1; font-size:11px; padding:7px 15px; }
        .rw-body { padding:24px 26px 26px; gap:22px; }
        .rw-row { grid-template-columns:minmax(0,1fr) minmax(300px,340px); align-items:start; gap:24px; }
        .rw-thumb { width:104px; height:104px; }
        .rw-name { font-size:17px; }
        .rw-line, .rw-pay { font-size:12px; }
        .rw-total span { font-size:12px; }
        .rw-total strong { font-size:24px; }
        .rw-rincian { font-size:11.5px; }
        .rw-timeline { padding:18px 22px; }
        .rw-dot { width:29px; height:29px; }
        .rw-step + .rw-step::before { top:12px; }
        .rw-sn { font-size:11.5px; }
        .rw-st { font-size:10px; }
        .rw-total strong { font-family:"Playfair Display", Georgia, serif; font-size:30px; }
        .rw-name { font-size:19px; }
        .rw-info { display:flex; align-items:center; justify-content:space-between; font-size:11px; }
        .rw-btn { flex:0 0 auto; min-width:160px; padding:12px 26px; font-size:12px; }

        .rw-tab { font-size:13px; padding:10px 20px; }
        .rw-jenis, .rw-meta, .rw-tl-title, .rw-info, .rw-btn, .rw-total span, .rw-rincian { font-size:13px; }
        .rw-badge { font-size:12.5px; }
        .rw-line, .rw-pay { font-size:13.5px; }
        .rw-chip { font-size:12px; }
        .rw-sn { font-size:13px; }
        .rw-st { font-size:12px; }
        .rw-addr, .rw-note { font-size:13.5px; }
        .rw-addr-l { font-size:12px; }

        .rw-jenis { padding-right:22px; border-right:1px solid #e3c3cd; }
        .rw-meta { gap:2px 16px; }
        .rw-meta span + span::before { content:""; display:inline-block; width:1px; height:14px; margin-right:16px; vertical-align:-2px; background:#e3c3cd; }
    }
    @media (max-width:420px) {
        .rw-head { padding:13px 14px; }
        .rw-body { padding:16px 14px 18px; }
        .rw-thumb { width:68px; height:68px; }
        .rw-name { font-size:13px; }
        .rw-sn { font-size:8.5px; }
        .rw-st { font-size:8px; }
        .rw-dot { width:23px; height:23px; }
        .rw-step + .rw-step::before { top:9px; }
        .rw-actions .rw-btn { flex:1 1 100%; }
    }
</style>
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');

    // Nomor WhatsApp toko untuk tombol "Hubungi Toko".
    // GANTI dengan nomor asli, format 62..., tanpa tanda +, spasi, atau strip.
    $waToko = '6285735896196';

    $statusUi = [
        'menunggu_pembayaran'   => ['Menunggu Pembayaran', 'warn'],
        'menunggu_dikonfirmasi' => ['Menunggu Konfirmasi', 'warn'],
        'dikonfirmasi'          => ['Dikonfirmasi', 'warn'],
        'diproses'              => ['Diproses', 'warn'],
        'dalam_pengiriman'      => ['Dalam Pengiriman', 'ship'],
        'siap_diambil'          => ['Siap Diambil', 'info'],
        'selesai'               => ['Selesai', 'ok'],
        'dibatalkan'            => ['Dibatalkan', 'bad'],
    ];
    $metode = ['bayar_di_toko' => 'Kasir Toko', 'QRIS' => 'QRIS', 'transfer_bank' => 'Transfer Bank'];
    $bayarUi = ['belum_dibayar' => 'Belum Dibayar', 'proses' => 'Menunggu Verifikasi', 'lunas' => 'Lunas'];
    $tabs = ['semua' => 'Semua', 'diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $cari = $cari ?? '';

    $pesanStatus = [
    'menunggu_pembayaran'   => 'Silakan selesaikan pembayaran agar pesanan Anda dapat diproses.',
    'menunggu_dikonfirmasi' => 'Pesanan Anda sedang menunggu konfirmasi dari toko.',
    'dikonfirmasi'          => 'Pesanan Anda sudah dikonfirmasi dan segera dirangkai.',
    'diproses'              => 'Bunga Anda sedang dirangkai oleh florist kami.',
    'dalam_pengiriman'      => 'Pesanan Anda sedang dalam perjalanan menuju alamat tujuan.',
    'siap_diambil'          => 'Pesanan Anda sudah siap. Silakan ambil di toko.',
    'selesai'               => 'Pesanan selesai. Terima kasih telah berbelanja di Royal Florist.',
];

    $ikonBunga = '<svg width="44" height="44" viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="9" r="6" fill="#f4b6c6"/><circle cx="9" cy="17" r="6" fill="#e9a4b8"/><circle cx="23" cy="17" r="6" fill="#f4b6c6"/><circle cx="16" cy="23" r="6" fill="#e9a4b8"/><circle cx="16" cy="16" r="4" fill="#fff"/></svg>';
@endphp

<div class="rw">
    <h1 class="rw-title">Riwayat Pesanan</h1>
    <p class="rw-sub">Pantau status pesanan bunga Anda: diproses, dikirim, atau siap diambil di toko.</p>

    @if (session('success'))<div class="rw-flash">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="rw-flash err">{{ session('error') }}</div>@endif
    @foreach ($errors->all() as $pesan)<div class="rw-flash err">{{ $pesan }}</div>@endforeach

    <form class="rw-cari" method="GET" action="{{ route('pelanggan.riwayat') }}" role="search">
        <input type="hidden" name="status" value="{{ $filter }}">
        <input type="search" name="cari" value="{{ $cari }}" maxlength="40" placeholder="Cari nomor pesanan, contoh: RF-20261203" aria-label="Cari nomor pesanan">
        <button type="submit" class="rw-btn fill">Cari</button>
        @if ($cari !== '')
            <a class="rw-btn" href="{{ route('pelanggan.riwayat', ['status' => $filter]) }}">Hapus</a>
        @endif
    </form>

    <div class="rw-tabs">
        @foreach ($tabs as $kunci => $label)
            <a href="{{ route('pelanggan.riwayat', array_filter(['status' => $kunci, 'cari' => $cari])) }}" class="rw-tab {{ $filter === $kunci ? 'on' : '' }}">{{ $label }} ({{ $jumlah[$kunci] }})</a>
        @endforeach
    </div>

    @forelse ($daftar as $o)
        @php
            $dikirim = $o->jenis_pengambilan === 'dikirim';
            $toko    = $o->metode_pembayaran === 'bayar_di_toko';
            $item    = $o->items->first();
            $produk  = $item?->product;
            $lainnya = $o->items->count() - 1;
            $batal   = $o->status_pesanan === 'dibatalkan';
            [$statusLabel, $statusKelas] = $statusUi[$o->status_pesanan];
            if ($o->status_pesanan === 'selesai' && $o->status_pembayaran === 'lunas') {
                $statusLabel = 'Selesai & Lunas';
            }

            $subtotal = $o->items->sum(fn ($it) => $it->harga_satuan * $it->jumlah);
            $ongkir   = $dikirim ? max(0, $o->total_harga - $subtotal) : 0;

            $foto = $o->foto_buket ? \Illuminate\Support\Facades\Storage::disk('public')->url($o->foto_buket) : $produk?->foto_url;

            $langkah = [
                'dikonfirmasi' => 'Dikonfirmasi',
                'diproses'     => 'Diproses',
                ($dikirim ? 'dalam_pengiriman' : 'siap_diambil') => $dikirim ? 'Dalam Pengiriman' : 'Siap Diambil',
                'selesai'      => 'Selesai',
            ];
            $posisi = array_search($o->status_pesanan, array_keys($langkah), true);
            $posisi = $posisi === false ? -1 : $posisi;
            $tuntas = $o->status_pesanan === 'selesai';

            // Jam tiap tahap diambil dari tabel riwayat status ($o->statusHistory).
            // Kalau suatu tahap tidak punya baris riwayat, jamnya dikosongkan.
            $riwayat = $o->statusHistory->sortBy('diubah_pada')->groupBy('status_pesanan');
            $jam = function ($kunci) use ($riwayat) {
                $baris = $riwayat->get($kunci)?->last();
                return $baris ? \Illuminate\Support\Carbon::parse($baris->diubah_pada)->format('H:i') . ' WIB' : null;
            };
            $ambil = ! $dikirim && $o->jadwal_pengambilan ? \Illuminate\Support\Carbon::parse($o->jadwal_pengambilan) : null;
            $estimasi = $o->estimasi_tiba ? \Illuminate\Support\Carbon::parse($o->estimasi_tiba)->format('H:i') . ' WIB' : null;
            $adaKurirBtn = $dikirim && $o->status_pesanan === 'dalam_pengiriman' && $o->no_hp_kurir;

            // Belum bayar (transfer/QRIS) dan belum upload bukti: boleh bayar sekarang
            $bisaBayar = ! $toko && ! $batal && $o->status_pembayaran === 'belum_dibayar' && ! $o->bukti_pembayaran;
            // Boleh dibatalkan sendiri: belum dibayar dan belum dikonfirmasi toko
            $bisaBatal = in_array($o->status_pesanan, ['menunggu_pembayaran', 'menunggu_dikonfirmasi'], true)
                && $o->status_pembayaran === 'belum_dibayar' && ! $o->bukti_pembayaran;
            $berjalan = ! in_array($o->status_pesanan, ['selesai', 'dibatalkan'], true);

            // Pesan Lagi: hanya produk yang masih aktif dan tersedia. Jumlah dibatasi sisa stok.
            $ulang = $o->items
                ->filter(fn ($it) => $it->product && $it->product->is_active && $it->product->status === 'Tersedia')
                ->map(fn ($it) => [
                    'id'     => $it->product->id_product,
                    'jumlah' => $it->product->pakai_stok ? min((int) $it->jumlah, max(0, (int) $it->product->stok)) : (int) $it->jumlah,
                    'stok'   => $it->product->pakai_stok ? (int) $it->product->stok : null,
                ])
                ->filter(fn ($x) => $x['jumlah'] > 0)
                ->values();
        @endphp

        <article class="rw-card">
            <div class="rw-head">
                <b class="rw-jenis">{{ $dikirim ? 'DIKIRIM KURIR' : 'AMBIL MANDIRI DI TOKO' }}</b>
                <span class="rw-badge rw-b-{{ $statusKelas }}">{{ $statusLabel }}</span>
                <div class="rw-meta">
                    <span>No. Pesanan: <strong>#{{ $o->no_invoice }}</strong></span>
                    <span>
                        @if ($ambil) Tanggal Ambil: {{ $ambil->locale('id')->translatedFormat('d F Y') }}
                        @else Tanggal: {{ $o->dibuat_pada->locale('id')->translatedFormat('d F Y, H:i') }} WIB @endif
                    </span>
                </div>
            </div>

            <div class="rw-body">
                <div class="rw-row">
                    <div class="rw-left">
                        <div class="rw-prod">
                            <div class="rw-thumb">@if ($foto)<img src="{{ $foto }}" alt="Foto pesanan">@else{!! $ikonBunga !!}@endif</div>
                            <div>
                                <p class="rw-name">{{ $produk?->nama_produk ?? 'Produk tidak tersedia' }}@if ($lainnya > 0) (+{{ $lainnya }} Item lainnya)@endif</p>
                                <p class="rw-line">{{ $item?->jumlah ?? 1 }} &times; {{ $rp($item?->harga_satuan ?? 0) }}</p>
                            </div>
                        </div>
                        <div class="rw-addr">
                            <span class="rw-addr-l">{{ $dikirim ? 'ALAMAT PENGIRIMAN' : 'LOKASI AMBIL' }}</span>
                            <span>{{ $dikirim ? ($o->alamat_tujuan ?: '-') : 'Outlet Royal Florist' }}</span>
                        </div>
                        <p class="rw-pay">Pembayaran {{ $metode[$o->metode_pembayaran] }}: <span class="rw-chip {{ $o->status_pembayaran === 'lunas' ? 'ok' : 'wait' }}">{{ $bayarUi[$o->status_pembayaran] }}@if (! $toko && $o->status_pembayaran === 'lunas') &middot; Verified Kasir @endif</span></p>
                    </div>
                    <div class="rw-summary">
                        <div class="rw-total">
                            <span>{{ $toko ? 'Total Tagihan Kasir:' : 'Total Pembayaran:' }}</span>
                            <strong class="{{ $toko ? 'kasir' : '' }}">{{ $rp($o->total_harga) }}</strong>
                        </div>
                        @if ($ongkir > 0)
                            <div class="rw-rincian">
                                <p><span>Subtotal Produk</span><b>{{ $rp($subtotal) }}</b></p>
                                <p><span>Biaya Kurir</span><b>{{ $rp($ongkir) }}</b></p>
                                <p class="jumlah"><span>Total Pembayaran</span><b>{{ $rp($o->total_harga) }}</b></p>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($batal)
                    <div class="rw-cancel"><b>Pesanan dibatalkan.</b> {{ $o->catatan_toko }}</div>
                @else
                    <div class="rw-timeline">
                        <p class="rw-tl-title">Status Pesanan:</p>
                        <div class="rw-steps">
                            @foreach ($langkah as $kunci => $nama)
                                @php
                                    $i = $loop->index;
                                    $keadaan = ($tuntas || $i < $posisi) ? 'done' : ($i === $posisi ? 'now' : 'todo');
                                    $waktu = $jam($kunci);
                                    if (! $waktu && $kunci === 'selesai') {
                                        $waktu = $dikirim ? ($estimasi ? 'Estimasi ' . $estimasi : null) : 'Setelah diambil';
                                    }
                                @endphp
                                <div class="rw-step {{ $keadaan }} {{ ($tuntas || $i <= $posisi) ? 'reach' : '' }}">
                                    <span class="rw-dot">{{ $keadaan === 'done' ? '✓' : ($keadaan === 'now' ? '' : $i + 1) }}</span>
                                    <span class="rw-sn">{{ $nama }}</span>
                                    <span class="rw-st">{{ $waktu ?? '' }}</span>
                                </div>
                            @endforeach
                        </div>
                        @if (isset($pesanStatus[$o->status_pesanan]))<div class="rw-note">{{ $pesanStatus[$o->status_pesanan] }}</div>@endif
                    </div>

                    @if ($o->catatan_toko || ($dikirim && $o->nama_kurir) || ($dikirim && $estimasi) || $ambil)
                        <div class="rw-info">
                            <span>
                                @if ($dikirim && $o->nama_kurir) Kurir: {{ $o->nama_kurir }} &middot; {{ $o->no_hp_kurir }} @endif
                                @if ($dikirim && $o->nama_kurir && $o->catatan_toko) | @endif
                                @if ($o->catatan_toko) Catatan toko: {{ $o->catatan_toko }} @endif
                            </span>
                            @if ($dikirim && $estimasi) <em>Estimasi tiba {{ $estimasi }}</em> @endif
                            @if ($ambil) <em>Ambil sebelum {{ $ambil->format('H:i') }} WIB</em> @endif
                        </div>
                    @endif
                @endif

                <div class="rw-detail" id="detail-{{ $o->id_order }}" hidden>
                    <p class="rw-tl-title">Rincian Pesanan:</p>
                    @foreach ($o->items as $it)
                        @php $p = $it->product; @endphp
                        <div class="rw-it">
                            <div class="rw-it-img">
                                @if ($p?->foto_url)<img src="{{ $p->foto_url }}" alt="{{ $p->nama_produk }}">@else{!! str_replace('width="44" height="44"', 'width="30" height="30"', $ikonBunga) !!}@endif
                            </div>
                            <div class="rw-it-main">
                                <b>{{ $p?->nama_produk ?? 'Produk tidak tersedia' }}</b>
                                <span>{{ $it->jumlah }} &times; {{ $rp($it->harga_satuan) }}</span>
                                @php
                                    // Pilihan produk: ditampilkan hanya kalau datanya tersimpan di order_items
                                    $wrap = $it->getAttribute('wrapping') ?? $it->getAttribute('warna_wrapping');
                                    $catItem = $it->getAttribute('catatan');
                                @endphp
                                @if ($wrap)<span>Warna wrapping: {{ $wrap }}</span>@endif
                                @if ($catItem)<span>Catatan: {{ $catItem }}</span>@endif
                            </div>
                            <b class="rw-it-sub">{{ $rp($it->harga_satuan * $it->jumlah) }}</b>
                        </div>
                    @endforeach
                    <div class="rw-detail-total">
                        <p><span>Subtotal Produk</span><b>{{ $rp($subtotal) }}</b></p>
                        @if ($ongkir > 0)
                            <p><span>Biaya Kurir</span><b>{{ $rp($ongkir) }}</b></p>
                        @endif
                        <p class="grand"><span>Total</span><b>{{ $rp($o->total_harga) }}</b></p>
                        <p><span>Pembayaran</span><b>{{ $metode[$o->metode_pembayaran] }} &middot; {{ $bayarUi[$o->status_pembayaran] }}</b></p>
                    </div>
                </div>

                <div class="rw-actions">
                    <button type="button" class="rw-btn rw-toggle" data-target="detail-{{ $o->id_order }}" aria-expanded="false">Lihat Detail</button>

                    @if ($bisaBayar)
                        <a class="rw-btn fill" href="{{ route('pelanggan.pembayaran.show', $o) }}">Bayar Sekarang</a>
                    @endif

                    @if ($adaKurirBtn)
                        <a class="rw-btn fill" href="tel:{{ preg_replace('/[^0-9+]/', '', $o->no_hp_kurir) }}">Hubungi Kurir</a>
                    @endif

                    @if ($berjalan)
                        <a class="rw-btn {{ ($adaKurirBtn || $bisaBayar) ? '' : 'fill' }}" target="_blank" rel="noopener" href="https://wa.me/{{ $waToko }}?text={{ urlencode('Halo Royal Florist, saya ingin menanyakan pesanan #' . $o->no_invoice) }}">Hubungi Toko</a>
                    @endif

                    @if ($o->bukti_pembayaran)
                        <a class="rw-btn" target="_blank" href="{{ route('pelanggan.riwayat.bukti', $o) }}">Lihat Bukti Bayar</a>
                    @endif

                    @if (! $berjalan)
                        @if ($ulang->isNotEmpty())
                            <button type="button" class="rw-btn fill" data-ulang="{{ $ulang->toJson() }}"
                                    data-keranjang="{{ route('pelanggan.keranjang') }}" data-katalog="{{ route('pelanggan.katalog') }}">Pesan Lagi &rarr;</button>
                        @else
                            <a class="rw-btn fill" href="{{ route('pelanggan.katalog') }}">Pesan Lagi &rarr;</a>
                        @endif
                    @endif

                    @if ($bisaBatal)
                        <button type="button" class="rw-btn danger" data-dialog="batal-{{ $o->id_order }}">Batalkan Pesanan</button>
                    @endif
                </div>

                @if ($bisaBatal)
                    <dialog class="rw-dialog" id="batal-{{ $o->id_order }}">
                        <form method="POST" action="{{ route('pelanggan.riwayat.batal', $o) }}">
                            @csrf
                            <h3>Batalkan pesanan #{{ $o->no_invoice }}?</h3>
                            <p>Tindakan ini tidak bisa dikembalikan.</p>
                            <div class="rw-alasan">
                                <select class="rw-pilih" name="alasan" required aria-label="Alasan pembatalan">
                                    <option value="" disabled selected>Pilih alasan batal...</option>
                                    <option value="Salah memesan produk">Salah memesan produk</option>
                                    <option value="Ingin mengganti produk">Ingin mengganti produk</option>
                                    <option value="Ingin mengganti jadwal">Ingin mengganti jadwal</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                                <div class="rw-ketik" hidden>
                                    <input type="text" maxlength="80" autocomplete="off" placeholder="Tulis alasan Anda..." aria-label="Alasan pembatalan">
                                    <button type="button" class="rw-kembali" aria-label="Kembali ke pilihan">&times;</button>
                                </div>
                            </div>
                            <div class="rw-dialog-act">
                                <button type="button" class="rw-btn" data-tutup>Tidak</button>
                                <button type="submit" class="rw-btn danger-fill">Ya, Batalkan</button>
                            </div>
                        </form>
                    </dialog>
                @endif
            </div>
        </article>
    @empty
        <div class="rw-empty">
            @if ($cari !== '')
                <b>Pesanan tidak ditemukan</b>
                <p>Tidak ada pesanan dengan nomor "{{ $cari }}". Periksa lagi nomornya.</p>
                <a class="rw-btn fill" href="{{ route('pelanggan.riwayat') }}">Lihat Semua Pesanan</a>
            @elseif ($filter === 'dibatalkan')
                <b>Tidak ada pesanan yang dibatalkan</b>
                <p>Pesanan yang Anda batalkan akan muncul di sini.</p>
                <a class="rw-btn fill" href="{{ route('pelanggan.riwayat') }}">Lihat Semua Pesanan</a>
            @else
                <b>Belum ada pesanan</b>
                <p>Pesanan Anda akan muncul di sini setelah Anda berbelanja.</p>
                <a class="rw-btn fill" href="{{ route('pelanggan.katalog') }}">Lihat Katalog</a>
            @endif
        </div>
    @endforelse

    @if ($daftar->hasPages())
        <div class="rw-pager">
            <a href="{{ $daftar->previousPageUrl() ?? '#' }}">&lsaquo; Sebelumnya</a>
            <a href="{{ $daftar->nextPageUrl() ?? '#' }}">Berikutnya &rsaquo;</a>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // Lihat Detail / Sembunyikan Detail
    document.querySelectorAll('.rw-toggle').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var panel = document.getElementById(tombol.dataset.target);
            var buka = panel.hidden;
            panel.hidden = !buka;
            tombol.setAttribute('aria-expanded', buka);
            tombol.textContent = buka ? 'Sembunyikan Detail' : 'Lihat Detail';
        });
    });

    // Pesan Lagi: masukkan item pesanan lama ke keranjang, lalu buka keranjang
    document.querySelectorAll('[data-ulang]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            if (typeof RF === 'undefined') { window.location = tombol.dataset.katalog; return; }
            var items = JSON.parse(tombol.dataset.ulang);
            var masuk = 0;
            items.forEach(function (it) {
                var stok = it.stok === null ? Infinity : it.stok;
                for (var i = 0; i < it.jumlah; i++) {
                    if (!RF.add(it.id, stok, null)) { break; }
                    masuk++;
                }
            });
            if (masuk > 0) { window.location = tombol.dataset.keranjang; }
            else { RF.toast('Produk dari pesanan ini sedang tidak tersedia.'); }
        });
    });

    // Buka dan tutup jendela batal
    document.querySelectorAll('[data-dialog]').forEach(function (b) {
        b.addEventListener('click', function () { document.getElementById(b.dataset.dialog).showModal(); });
    });
    document.querySelectorAll('[data-tutup]').forEach(function (b) {
        b.addEventListener('click', function () { b.closest('dialog').close(); });
    });

    // Alasan batal: pilih "Lainnya" -> dropdown berganti jadi kotak ketik di tempat yang sama
    document.querySelectorAll('.rw-alasan').forEach(function (wadah) {
        var pilih = wadah.querySelector('.rw-pilih');
        var ketik = wadah.querySelector('.rw-ketik');
        var kolom = ketik.querySelector('input');

        function modeKetik(aktif) {
            if (aktif) {
                pilih.hidden = true;
                pilih.required = false;
                pilih.removeAttribute('name');
                kolom.setAttribute('name', 'alasan');
                kolom.required = true;
                ketik.hidden = false;
                kolom.focus();
            } else {
                kolom.value = '';
                kolom.required = false;
                kolom.removeAttribute('name');
                ketik.hidden = true;
                pilih.setAttribute('name', 'alasan');
                pilih.required = true;
                pilih.hidden = false;
                pilih.selectedIndex = 0;
            }
        }

        pilih.addEventListener('change', function () {
            if (pilih.value === 'Lainnya') { modeKetik(true); }
        });
        wadah.querySelector('.rw-kembali').addEventListener('click', function () { modeKetik(false); });
    });
</script>
@endpush
