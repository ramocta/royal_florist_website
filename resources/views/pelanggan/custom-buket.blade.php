@extends('layouts.pelanggan')

@section('title', 'Custom Buket - Royal Florist')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/custom-buket.css') }}">
    <style>
        /* ===== Tata letak: form kiri, ringkasan kanan ===== */
        .cb-page .cb3-layout { display:grid; grid-template-columns:minmax(0,1fr) 380px; gap:28px; align-items:start; }
        .cb3-main { min-width:0; }
        .cb3-side { position:sticky; top:90px; }
        @media (max-width:960px) {
            .cb-page .cb3-layout { grid-template-columns:1fr; }
            .cb3-side { position:static; }
        }

        /* ===== Kartu ringkasan ===== */
        .cb3-card { background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 4px 18px rgba(138,31,67,.08); }
        .cb3-head { background:linear-gradient(#8a2347,#651529); color:#fff; padding:18px 22px;
                    font:600 17px 'Playfair Display',serif; }
        .cb3-body { padding:8px 22px 22px; }
        .cb3-list { margin:0; }
        .cb3-row { display:grid; grid-template-columns:76px 1fr; gap:10px; padding:10px 0;
                   border-bottom:1px dashed #ecd0d8; font-size:13px; }
        .cb3-row dt { color:#7a5a62; }
        .cb3-row dd { margin:0; color:#2a1a1e; min-width:0; overflow-wrap:anywhere; }
        .cb3-flowers { list-style:none; margin:0; padding:0; display:grid; gap:5px; }
        .cb3-flowers li { display:flex; justify-content:space-between; gap:10px; }
        .cb3-flowers li span:last-child { color:#7a5a62; white-space:nowrap; }
        .cb3-empty { color:#a58791; }
        .cb3-dot { display:inline-block; width:12px; height:12px; border-radius:50%; margin-right:7px;
                   vertical-align:-1px; box-shadow:0 0 0 1px rgba(0,0,0,.18); }
        .cb3-clamp { display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }

        .cb3-meter { margin-top:14px; }
        .cb3-meter-top { display:flex; justify-content:space-between; font-size:12px; color:#7a5a62; margin-bottom:6px; }
        .cb2-bar { height:8px; border-radius:99px; background:#f3d9e0; overflow:hidden; }
        .cb2-bar i { display:block; height:100%; width:0; border-radius:99px; background:#8a1f43;
                     transition:width .4s cubic-bezier(.3,1,.4,1), background .3s; }
        .cb2-bar i.low { background:#d9a441; }
        .cb2-bar i.over { background:#c0392b; }

        .cb3-price { margin-top:16px; display:grid; gap:7px; font-size:13px; }
        .cb3-price div { display:flex; justify-content:space-between; gap:10px; color:#7a5a62; }
        .cb3-price b { color:#2a1a1e; font-weight:600; }
        .cb3-total { display:flex; justify-content:space-between; align-items:baseline; gap:10px;
                     margin:14px 0; padding-top:14px; border-top:1px solid #e9c3cd; }
        .cb3-total span { font-weight:600; }
        .cb3-total strong { font:700 28px 'Playfair Display',serif; color:#8a1f43; }
        .cb3-submit { width:100%; height:50px; border:0; border-radius:999px; color:#fff; cursor:pointer;
                      font:600 14px 'Inter',sans-serif; background:linear-gradient(#9a2750,#6b1630);
                      transition:transform .15s, box-shadow .2s; }
        .cb3-submit:hover:not(:disabled) { transform:translateY(-1px); box-shadow:0 6px 16px rgba(107,22,48,.3); }
        .cb3-submit:disabled { opacity:.5; cursor:not-allowed; }
        .cb3-note { text-align:center; font-size:11px; color:#6f5a5f; margin-top:10px; line-height:1.5; }

        /* ===== Ukuran ===== */
        .cb2-sizes { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
        .cb2-size { border:1px solid #e9c3cd; border-radius:14px; background:#fff; padding:12px 14px; text-align:left;
                    cursor:pointer; font:inherit; color:#2a1a1e;
                    transition:transform .2s, box-shadow .2s, border-color .2s, background .2s; }
        .cb2-size:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(138,31,67,.12); }
        .cb2-size.active { border-color:#8a1f43; background:#fdeef1; box-shadow:0 0 0 2px #8a1f43 inset; }
        .cb2-size b { display:block; font-size:14px; margin-bottom:2px; }
        .cb2-size small { display:block; color:#7a5a62; font-size:11px; line-height:1.55; }
        @media (max-width:600px) { .cb2-sizes { grid-template-columns:1fr; } }

        /* ===== Kartu bunga ===== */
        .cb-page .cb-flowers { display:grid; grid-template-columns:repeat(auto-fill,minmax(132px,1fr)); gap:12px; }
        .cb-page .cb-flower { position:relative; border:1px solid #e9c3cd; border-radius:14px; background:#fff;
                              padding:12px 8px 10px; text-align:center;
                              transition:transform .2s, box-shadow .2s, border-color .2s, background .2s; }
        .cb-page .cb-flower:hover { transform:translateY(-3px); box-shadow:0 8px 18px rgba(138,31,67,.14); }
        .cb-page .cb-flower.sel { border-color:#8a1f43; background:#fdf4f6; box-shadow:0 0 0 2px #8a1f43 inset; }
        .cb-page .cb-flower.cb2-off { opacity:.5; }
        .cb2-photo { width:68px; height:68px; border-radius:50%; object-fit:cover; display:block; margin:0 auto 8px;
                     box-shadow:0 3px 8px rgba(0,0,0,.18); transition:transform .25s; }
        .cb-flower:hover .cb2-photo { transform:scale(1.07) rotate(-3deg); }
        .cb2-photo.ph { background:#f4a9be; }
        .cb2-badge { position:absolute; top:8px; right:8px; min-width:24px; padding:2px 7px; border-radius:99px;
                     background:#8a1f43; color:#fff; font-size:11px; font-weight:700;
                     transform:scale(0); transition:transform .3s cubic-bezier(.34,1.56,.64,1); }
        .cb-flower.sel .cb2-badge { transform:scale(1); }
        .cb-qty button { transition:transform .15s, opacity .2s; }
        .cb-qty button:active:not(:disabled) { transform:scale(.88); }
        .cb-qty button:disabled { opacity:.35; cursor:not-allowed; }
        .qty-value.bump { animation:cb2bump .3s ease; }
        @keyframes cb2bump { 50% { transform:scale(1.5); } }

        /* ===== Stok & Out of Stock ===== */
        .cb2-photo-wrap { position:relative; width:68px; margin:0 auto 8px; }
        .cb2-photo-wrap .cb2-photo { margin:0; }
        .cb2-stok { font-size:11px; color:#7a5a62; margin:-2px 0 6px; }
        .cb2-stok.zero { color:#b3261e; font-weight:600; }
        .cb2-msg { display:none; margin-top:8px; padding:6px 8px; border-radius:8px; background:#fdecea;
                   color:#8a1c14; font-size:11px; line-height:1.4; }
        .cb2-msg.show { display:block; animation:cb2fade .25s ease; }
        .cb-flower.shake { animation:cb2shake .35s ease; }
        @keyframes cb2shake { 20%,60% { transform:translateX(-4px); } 40%,80% { transform:translateX(4px); } }
        .cb-page .cb-flower.cb2-oos { background:#f6f1f2; border-style:dashed; }
        .cb-page .cb-flower.cb2-oos:hover { transform:none; box-shadow:none; }
        .cb2-oos .cb2-photo { filter:grayscale(1); opacity:.55; }
        .cb2-oos .cb-flower-name, .cb2-oos .cb-flower-price { color:#9a8a8f; }
        .cb2-oos .cb-qty { display:none; }
        .cb2-oos-tag { position:absolute; left:-10px; right:-10px; top:50%; transform:translateY(-50%) rotate(-10deg);
                       background:rgba(42,26,30,.88); color:#fff; font:700 8.5px 'Inter',sans-serif;
                       letter-spacing:.05em; text-align:center; padding:3px 0; text-transform:uppercase; }
        .cb2-oos-label { margin-top:8px; padding:6px 0; border-radius:99px; background:#e9dde0; color:#6f5a5f;
                         font:700 11px 'Inter',sans-serif; text-transform:uppercase; letter-spacing:.04em; }

        /* ===== Swatch warna ===== */
        .cb-page .cb-swatches { display:flex; flex-wrap:wrap; gap:12px; padding:4px 2px; }
        .cb-page .cb-swatch { width:38px; height:38px; border-radius:50%; border:2px solid #fff; cursor:pointer;
                              box-shadow:0 0 0 1px #dfb6c2, 0 3px 8px rgba(0,0,0,.15);
                              transition:transform .2s cubic-bezier(.34,1.56,.64,1), box-shadow .2s; }
        .cb-page .cb-swatch:hover { transform:scale(1.15); }
        .cb-page .cb-swatch.active { transform:scale(1.15); box-shadow:0 0 0 3px #8a1f43, 0 4px 10px rgba(0,0,0,.2); }
        .cb2-pilih { color:#8a1f43; font-weight:700; }

        /* ===== Form lain ===== */
        .cb2-hint { font-size:12px; margin-top:12px; color:#7a5a62; }
        .cb2-hint.err { color:#b3261e; }
        .cb2-toggle { display:flex; align-items:center; gap:10px; font-weight:600; cursor:pointer; margin-bottom:12px; }
        .cb2-toggle input { accent-color:#8a1f43; width:16px; height:16px; }
        .cb2-card-fields { display:none; }
        .cb2-card-fields.show { display:block; animation:cb2fade .3s ease; }
        @keyframes cb2fade { from { opacity:0; transform:translateY(-6px); } }
        .cb2-notes { width:100%; min-height:70px; padding:11px; border:1px solid #e9c3cd; border-radius:8px;
                     font:inherit; resize:vertical; }
        .cb2-count { text-align:right; font-size:11px; color:#7a5a62; margin-top:4px; }
        .cb-page .cb-error { margin-top:12px; color:#b3261e; font-size:12.5px; line-height:1.5; }

        @media (prefers-reduced-motion:reduce) {
            .cb2-size, .cb-flower, .cb-swatch, .cb2-photo, .cb2-badge, .cb3-submit { transition:none; }
        }
    </style>
@endpush

@section('content')
<div class="cb-page">
    <header class="cb-header">
        <h1>Custom Buket</h1>
        <p>Rakit buket impian Anda sendiri: pilih ukuran, bunga, warna wrapping, hingga kartu ucapan</p>
    </header>

    @if ($sizes->isEmpty() || $wrappings->isEmpty() || $ribbons->isEmpty() || count($bunga) === 0)
        <div class="cb-box">
            <p class="cb-label">Custom buket belum tersedia saat ini. Silakan coba lagi nanti.</p>
        </div>
    @else
    <div class="cb-layout cb3-layout">

        {{-- ============ KIRI: FORM ============ --}}
        <section class="cb-form cb3-main">

            {{-- 1. Ukuran --}}
            <div class="cb-box">
                <h3 class="cb-title">Pilih Ukuran</h3>
                <div class="cb2-sizes" id="sizeList">
                    @foreach ($sizes as $s)
                        <button type="button" class="cb2-size {{ $loop->first ? 'active' : '' }}" data-size="{{ $s->id_size }}">
                            <b>{{ $s->nama }}</b>
                            <small>
                                {{ $s->min_bunga }}–{{ $s->max_bunga }} bunga<br>
                                Wrapping Rp {{ number_format($s->harga_wrapping, 0, ',', '.') }}<br>
                                Jasa rakit Rp {{ number_format($s->biaya_pengerjaan, 0, ',', '.') }}
                            </small>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- 2. Bunga (dari tabel products, bisa_custom = 1) --}}
            <div class="cb-box">
                <h3 class="cb-title">Pilih Komposisi Bunga</h3>
                <div class="cb-flowers" id="flowerList">
                    @foreach ($bunga as $b)
                        <div class="cb-flower {{ $b['ada'] ? '' : 'cb2-oos' }}" data-id="{{ $b['id'] }}">
                            <span class="cb2-badge">×0</span>
                            <div class="cb2-photo-wrap">
                                @if ($b['foto'])
                                    <img class="cb2-photo" src="{{ $b['foto'] }}" alt="{{ $b['nama'] }}" loading="lazy">
                                @else
                                    <div class="cb2-photo ph"></div>
                                @endif
                                @unless ($b['ada'])
                                    <span class="cb2-oos-tag">Out of Stock</span>
                                @endunless
                            </div>
                            <div class="cb-flower-name">{{ $b['nama'] }}</div>
                            <div class="cb-flower-price">
                                Rp {{ number_format($b['harga'], 0, ',', '.') }} / {{ $b['satuan'] ?? 'tangkai' }}
                            </div>
                            @if ($b['ada'] && ($b['stok_terbatas'] ?? true))
                            @endif
                            @unless ($b['ada'])
                                <div class="cb2-oos-label">Out of Stock</div>
                            @endunless
                            <div class="cb-qty">
                                <button type="button" class="qty-minus" aria-label="Kurangi {{ $b['nama'] }}">-</button>
                                <span class="qty-value">0</span>
                                <button type="button" class="qty-plus" aria-label="Tambah {{ $b['nama'] }}">+</button>
                            </div>
                            <div class="cb2-msg" role="alert"></div>
                        </div>
                    @endforeach
                </div>
                <p class="cb2-hint" id="slotHint"></p>
            </div>

            {{-- 3. Wrapping & pita --}}
            <div class="cb-box">
                <h3 class="cb-title">Tema Warna Wrapping &amp; Pita</h3>
                <div class="cb-theme">
                    <div>
                        <p class="cb-label">Warna Kertas Pembungkus: <span class="cb2-pilih" id="wrapName"></span></p>
                        <div class="cb-swatches" id="wrapList">
                            @foreach ($wrappings as $w)
                                <button type="button" class="cb-swatch {{ $loop->first ? 'active' : '' }}"
                                        data-wrap="{{ $w->id_wrapping }}"
                                        style="background: {{ $w->kode_hex }}"
                                        title="{{ $w->nama }}" aria-label="Wrapping {{ $w->nama }}"></button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="cb-label">Warna Pita: <span class="cb2-pilih" id="ribbonName"></span></p>
                        <div class="cb-swatches" id="ribbonList">
                            @foreach ($ribbons as $r)
                                <button type="button" class="cb-swatch {{ $loop->first ? 'active' : '' }}"
                                        data-ribbon="{{ $r->id_ribbon }}"
                                        style="background: {{ $r->kode_hex }}"
                                        title="{{ $r->nama }}" aria-label="Pita {{ $r->nama }}"></button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. Kartu ucapan (opsional) --}}
            <div class="cb-box">
                <h3 class="cb-title">Kartu Ucapan (Gratis)</h3>
                <label class="cb2-toggle">
                    <input type="checkbox" id="pakaiKartu">
                    Sertakan kartu ucapan
                </label>
                <div class="cb2-card-fields" id="cardFields">
                    <div class="cb-card-input">
                        <textarea id="isiKartu" rows="2" maxlength="200" placeholder="Tulis ucapan Anda di sini..."></textarea>
                        <input type="text" id="pengirimKartu" maxlength="80" placeholder="Dari ..."
                               value="{{ auth()->user()->nama ?? '' }}">
                    </div>
                    <div class="cb2-count"><span id="kartuCount">0</span>/200</div>
                </div>
            </div>

            {{-- 5. Catatan --}}
            <div class="cb-box">
                <h3 class="cb-title">Catatan Tambahan</h3>
                <textarea class="cb2-notes" id="catatan" maxlength="500"
                          placeholder="Contoh: bunga jangan terlalu rapat, kirim sebelum jam 10 pagi (opsional)"></textarea>
            </div>
        </section>

        {{-- ============ KANAN: RINGKASAN KOMPONEN ============ --}}
        <aside class="cb3-side">
            <div class="cb3-card">
                <div class="cb3-head">Ringkasan Komponen</div>
                <div class="cb3-body">
                    <dl class="cb3-list">
                        <div class="cb3-row">
                            <dt>Ukuran</dt>
                            <dd id="sumSize">-</dd>
                        </div>
                        <div class="cb3-row">
                            <dt>Bunga</dt>
                            <dd><ul class="cb3-flowers" id="sumFlowers"></ul></dd>
                        </div>
                        <div class="cb3-row">
                            <dt>Wrapping</dt>
                            <dd><span class="cb3-dot" id="dotWrap"></span><span id="sumWrap">-</span></dd>
                        </div>
                        <div class="cb3-row">
                            <dt>Pita</dt>
                            <dd><span class="cb3-dot" id="dotRibbon"></span><span id="sumRibbon">-</span></dd>
                        </div>
                        <div class="cb3-row">
                            <dt>Kartu</dt>
                            <dd class="cb3-clamp" id="sumCard">-</dd>
                        </div>
                        <div class="cb3-row">
                            <dt>Catatan</dt>
                            <dd class="cb3-clamp" id="sumNotes">-</dd>
                        </div>
                    </dl>

                    <div class="cb3-meter">
                        <div class="cb3-meter-top">
                            <span>Kapasitas bunga</span>
                            <span id="slotText">0 bunga</span>
                        </div>
                        <div class="cb2-bar"><i id="slotBar"></i></div>
                    </div>

                    <div class="cb3-price">
                        <div><span>Harga bunga</span><b id="sumHargaBunga">Rp 0</b></div>
                        <div><span>Wrapping</span><b id="sumHargaWrap">Rp 0</b></div>
                        <div><span>Jasa rakit</span><b id="sumHargaRakit">Rp 0</b></div>
                    </div>

                    <div class="cb3-total">
                        <span>Total Estimasi</span>
                        <strong id="totalPrice">Rp 0</strong>
                    </div>

                    <button type="button" class="cb3-submit" id="btnSubmit" disabled>Lanjut ke Checkout</button>
                    <p class="cb3-note">Harga akhir dihitung ulang oleh toko saat checkout.<br>Pita dan kartu ucapan tidak dikenakan biaya.</p>
                    <p class="cb-error" id="formError" style="display:none"></p>
                </div>
            </div>
        </aside>
    </div>
    @endif
</div>
@endsection

@push('scripts')
@unless ($sizes->isEmpty() || $wrappings->isEmpty() || $ribbons->isEmpty() || count($bunga) === 0)
@php
    $cbData = [
        'sizes'     => $sizes,
        'bunga'     => $bunga,
        'wrappings' => $wrappings,
        'ribbons'   => $ribbons,
    ];
@endphp
<script>
(function () {
function mulai() {
try {
    const D = @json($cbData);
    // Jaga-jaga: koleksi yang indeksnya tidak berurutan terkirim sebagai objek, bukan array
    ['sizes', 'bunga', 'wrappings', 'ribbons'].forEach(k => { D[k] = Object.values(D[k]); });
    const STORE_URL = @json(route('custom-buket.store'));
    const CSRF = @json(csrf_token());

    const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
    const $ = id => document.getElementById(id);

    const S = {
        sizeId: D.sizes[0].id_size,
        wrapId: D.wrappings[0].id_wrapping,
        ribbonId: D.ribbons[0].id_ribbon,
        qty: {},
    };
    const prevQty = {};

    const size = () => D.sizes.find(s => s.id_size == S.sizeId);
    const wrap = () => D.wrappings.find(w => w.id_wrapping == S.wrapId);
    const ribbon = () => D.ribbons.find(r => r.id_ribbon == S.ribbonId);
    const q = b => S.qty[b.id] || 0;
    const slot = () => D.bunga.reduce((n, b) => n + q(b) * b.bobot, 0);
    const hargaBunga = () => D.bunga.reduce((n, b) => n + q(b) * b.harga, 0);
    const total = () => hargaBunga() + size().harga_wrapping + size().biaya_pengerjaan;
    const valid = () => slot() >= size().min_bunga && slot() <= size().max_bunga;

    // ---------- Render semua dari state ----------
    function render() {
        const sz = size();

        document.querySelectorAll('#sizeList .cb2-size').forEach(b =>
            b.classList.toggle('active', b.dataset.size == S.sizeId));
        document.querySelectorAll('#wrapList .cb-swatch').forEach(b =>
            b.classList.toggle('active', b.dataset.wrap == S.wrapId));
        document.querySelectorAll('#ribbonList .cb-swatch').forEach(b =>
            b.classList.toggle('active', b.dataset.ribbon == S.ribbonId));
        $('wrapName').textContent = wrap().nama;
        $('ribbonName').textContent = ribbon().nama;

        // Kartu bunga: jumlah, badge, tombol +/-
        const sisaSlot = sz.max_bunga - slot();
        D.bunga.forEach(b => {
            const card = document.querySelector('#flowerList [data-id="' + b.id + '"]');
            const val = card.querySelector('.qty-value');
            val.textContent = q(b);
            if (prevQty[b.id] !== undefined && prevQty[b.id] !== q(b)) {
                val.classList.remove('bump');
                void val.offsetWidth;
                val.classList.add('bump');
            }
            prevQty[b.id] = q(b);

            card.classList.toggle('sel', q(b) > 0);
            card.querySelector('.cb2-badge').textContent = '×' + q(b);
            card.querySelector('.qty-minus').disabled = q(b) <= 0;
            // Batas stok tidak menonaktifkan tombol: klik tetap diterima agar pesan "melebihi stok" bisa tampil
            card.querySelector('.qty-plus').disabled = !b.ada || b.bobot > sisaSlot;

            const stok = card.querySelector('.cb2-stok');
            if (stok) {
                const sisa = Math.max(0, b.maks - q(b));
                stok.textContent = 'Sisa stok: ' + sisa;
                stok.classList.toggle('zero', sisa === 0);
            }
        });

        // Petunjuk kapasitas di bawah daftar bunga
        const s = slot();
        const hint = $('slotHint');
        if (s > sz.max_bunga) {
            hint.className = 'cb2-hint err';
            hint.textContent = 'Ukuran ' + sz.nama + ' maksimal ' + sz.max_bunga + ' bunga. Kurangi ' + (s - sz.max_bunga) + ' atau pilih ukuran lebih besar.';
        } else if (s < sz.min_bunga) {
            hint.className = 'cb2-hint';
            hint.textContent = 'Ukuran ' + sz.nama + ' berisi ' + sz.min_bunga + '–' + sz.max_bunga + ' bunga. Tambah minimal ' + (sz.min_bunga - s) + ' lagi.';
        } else {
            hint.className = 'cb2-hint';
            hint.textContent = '✓ Jumlah bunga sudah sesuai. Anda masih bisa menambah hingga ' + (sz.max_bunga - s) + ' lagi.';
        }

        // ---------- Ringkasan Komponen (textContent: aman dari HTML) ----------
        $('sumSize').textContent = sz.nama + ' (' + sz.min_bunga + '–' + sz.max_bunga + ' bunga)';

        const ul = $('sumFlowers');
        ul.innerHTML = '';
        const dipilih = D.bunga.filter(b => q(b) > 0);
        if (dipilih.length === 0) {
            const li = document.createElement('li');
            li.className = 'cb3-empty';
            li.textContent = 'Belum ada bunga dipilih';
            ul.appendChild(li);
        } else {
            dipilih.forEach(b => {
                const li = document.createElement('li');
                const kiri = document.createElement('span');
                kiri.textContent = q(b) + ' × ' + b.nama;
                const kanan = document.createElement('span');
                kanan.textContent = rp(q(b) * b.harga);
                li.appendChild(kiri);
                li.appendChild(kanan);
                ul.appendChild(li);
            });
        }

        $('sumWrap').textContent = wrap().nama;
        $('dotWrap').style.background = wrap().kode_hex;
        $('sumRibbon').textContent = ribbon().nama;
        $('dotRibbon').style.background = ribbon().kode_hex;

        const kartuOn = $('pakaiKartu').checked;
        $('sumCard').textContent = kartuOn ? ($('isiKartu').value.trim() || 'Ya (belum ditulis)') : 'Tidak';
        $('sumNotes').textContent = $('catatan').value.trim() || '-';

        // Kapasitas
        const bar = $('slotBar');
        bar.style.width = Math.min(100, (s / sz.max_bunga) * 100) + '%';
        bar.className = s > sz.max_bunga ? 'over' : (s < sz.min_bunga ? 'low' : '');
        $('slotText').textContent = s + ' / ' + sz.max_bunga + ' (min. ' + sz.min_bunga + ')';

        // Rincian harga
        $('sumHargaBunga').textContent = rp(hargaBunga());
        $('sumHargaWrap').textContent = rp(sz.harga_wrapping);
        $('sumHargaRakit').textContent = rp(sz.biaya_pengerjaan);
        $('totalPrice').textContent = rp(total());

        $('btnSubmit').disabled = !valid() || (kartuOn && !$('isiKartu').value.trim());
    }

    // Pesan di kartu bunga saat jumlah akan melebihi stok
    function tampilPesanStok(card, b) {
        const msg = card.querySelector('.cb2-msg');
        msg.textContent = b.stok_terbatas === false
            ? 'Maksimal ' + b.maks + ' per pesanan.'
            : 'Melebihi jumlah stok. Stok tersedia: ' + b.maks + '.';
        msg.classList.add('show');

        card.classList.remove('shake');
        void card.offsetWidth;   // mulai ulang animasi goyang
        card.classList.add('shake');

        clearTimeout(card._pesanTimer);
        card._pesanTimer = setTimeout(() => msg.classList.remove('show'), 3000);
    }

    // ---------- Event ----------
    $('sizeList').addEventListener('click', e => {
        const b = e.target.closest('[data-size]');
        if (b) { S.sizeId = b.dataset.size; render(); }
    });
    $('wrapList').addEventListener('click', e => {
        const b = e.target.closest('[data-wrap]');
        if (b) { S.wrapId = b.dataset.wrap; render(); }
    });
    $('ribbonList').addEventListener('click', e => {
        const b = e.target.closest('[data-ribbon]');
        if (b) { S.ribbonId = b.dataset.ribbon; render(); }
    });
    $('flowerList').addEventListener('click', e => {
        const btn = e.target.closest('button');
        if (!btn || btn.disabled) return;
        const card = btn.closest('[data-id]');
        const b = D.bunga.find(x => x.id == card.dataset.id);
        if (btn.classList.contains('qty-plus')) {
            if (q(b) >= b.maks) { tampilPesanStok(card, b); return; }   // melebihi stok: tolak
            S.qty[b.id] = q(b) + 1;
        }
        if (btn.classList.contains('qty-minus')) S.qty[b.id] = Math.max(0, q(b) - 1);
        render();
    });

    $('pakaiKartu').addEventListener('change', () => {
        $('cardFields').classList.toggle('show', $('pakaiKartu').checked);
        render();
    });
    $('isiKartu').addEventListener('input', () => {
        $('kartuCount').textContent = $('isiKartu').value.length;
        render();
    });
    $('catatan').addEventListener('input', render);

    // ---------- Kirim ke server, lalu ke checkout ----------
    $('btnSubmit').addEventListener('click', async function () {
        const btn = this;
        const err = $('formError');
        err.style.display = 'none';
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        const kartu = $('pakaiKartu').checked;
        const payload = {
            id_size: S.sizeId,
            id_wrapping: S.wrapId,
            id_ribbon: S.ribbonId,
            items: D.bunga.filter(b => q(b) > 0).map(b => ({ id_product: b.id, jumlah: q(b) })),
            pakai_kartu: kartu,
            isi_kartu: kartu ? $('isiKartu').value.trim() : null,
            pengirim_kartu: kartu ? $('pengirimKartu').value.trim() : null,
            catatan: $('catatan').value.trim() || null,
        };

        try {
            const res = await fetch(STORE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                },
                body: JSON.stringify(payload),
            });
            const json = await res.json().catch(() => ({}));

            if (res.ok && json.redirect) {
                window.location = json.redirect;
                return;
            }

            const pesan = json.errors
                ? Object.values(json.errors)[0][0]
                : (json.message || 'Gagal menyimpan rancangan. Silakan coba lagi.');
            err.textContent = pesan;
            err.style.display = 'block';
        } catch (e) {
            err.textContent = 'Koneksi bermasalah. Silakan coba lagi.';
            err.style.display = 'block';
        }

        btn.textContent = 'Lanjut ke Checkout';
        render();   // mengatur ulang status tombol sesuai validasi
    });

    render();
} catch (e) {
    console.error('Custom Buket error:', e);
    const err = document.getElementById('formError');
    if (err) {
        err.textContent = 'Terjadi kesalahan di halaman: ' + e.message;
        err.style.display = 'block';
    }
}
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mulai);
} else {
    mulai();
}
})();
</script>
@endunless
@endpush