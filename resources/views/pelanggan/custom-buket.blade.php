@extends('layouts.pelanggan')

@section('title', 'Custom Buket - Royal Florist')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/custom-buket.css') }}">
    <style>
        /* Tambahan untuk elemen baru. Class lama (cb-*) tetap memakai css/custom-buket.css */
        .cb2-sizes { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
        .cb2-size { border:1px solid #e9c3cd; border-radius:12px; background:#fff; padding:12px 14px;
                    text-align:left; cursor:pointer; font:inherit; color:#2a1a1e; }
        .cb2-size.active { border:2px solid #8a1f43; background:#fdeef1; padding:11px 13px; }
        .cb2-size b { display:block; font-size:14px; margin-bottom:2px; }
        .cb2-size small { display:block; color:#7a5a62; font-size:11px; line-height:1.55; }
        .cb2-photo { width:58px; height:58px; border-radius:50%; object-fit:cover; display:block; margin:0 auto 6px; }
        .cb2-photo.ph { background:#f4a9be; }
        .cb-flower.cb2-off { opacity:.5; }
        .cb-qty button:disabled { opacity:.35; cursor:not-allowed; }
        .cb2-hint { font-size:12px; margin-top:12px; color:#7a5a62; }
        .cb2-hint.err { color:#b3261e; }
        .cb2-toggle { display:flex; align-items:center; gap:10px; font-weight:600; cursor:pointer; margin-bottom:12px; }
        .cb2-toggle input { accent-color:#8a1f43; width:16px; height:16px; }
        .cb2-card-fields { display:none; }
        .cb2-card-fields.show { display:block; }
        .cb2-notes { width:100%; min-height:70px; padding:11px; border:1px solid #e9c3cd; border-radius:8px;
                     font:inherit; resize:vertical; }
        .cb2-count { text-align:right; font-size:11px; color:#7a5a62; margin-top:4px; }
        .cb-btn-cart:disabled { opacity:.5; cursor:not-allowed; }
        @media (max-width:600px) { .cb2-sizes { grid-template-columns:1fr; } }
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
    <div class="cb-layout">
        {{-- ============ KIRI: LIVE PREVIEW ============ --}}
        <aside class="cb-preview-card">
            <div class="cb-preview-badge">💐 LIVE PREVIEW BUKET</div>

            <div class="cb-preview-stage">
                <svg id="bouquetSvg" viewBox="0 0 260 300" xmlns="http://www.w3.org/2000/svg" aria-label="Preview buket"></svg>
            </div>

            <div class="cb-summary">
                <h4>Ringkasan Komponen:</h4>
                <ul>
                    <li>Ukuran: <span id="sumSize">-</span></li>
                    <li>Bunga: <span id="sumFlowers">-</span></li>
                    <li>Wrapping: <span id="sumWrap">-</span></li>
                    <li>Pita: <span id="sumRibbon">-</span></li>
                    <li>Kartu Ucapan: <span id="sumCard">-</span></li>
                    <li>Catatan: <span id="sumNotes">-</span></li>
                </ul>
            </div>
        </aside>

        {{-- ============ KANAN: FORM ============ --}}
        <section class="cb-form">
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
                        <div class="cb-flower {{ $b['ada'] ? '' : 'cb2-off' }}" data-id="{{ $b['id'] }}">
                            @if ($b['foto'])
                                <img class="cb2-photo" src="{{ $b['foto'] }}" alt="{{ $b['nama'] }}" loading="lazy">
                            @else
                                <div class="cb2-photo ph"></div>
                            @endif
                            <div class="cb-flower-name">{{ $b['nama'] }}</div>
                            <div class="cb-flower-price">
                                Rp {{ number_format($b['harga'], 0, ',', '.') }} / {{ $b['satuan'] ?? 'tangkai' }}
                                @unless ($b['ada']) · Habis @endunless
                            </div>
                            <div class="cb-qty">
                                <button type="button" class="qty-minus" aria-label="Kurangi {{ $b['nama'] }}">-</button>
                                <span class="qty-value">0</span>
                                <button type="button" class="qty-plus" aria-label="Tambah {{ $b['nama'] }}">+</button>
                            </div>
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
                        <p class="cb-label">Warna Kertas Pembungkus:</p>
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
                        <p class="cb-label">Warna Pita:</p>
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

            {{-- Total --}}
            <div class="cb-total">
                <div>
                    <span class="cb-total-label">Total Estimasi Harga Custom:</span>
                    <div class="cb-total-row">
                        <strong id="totalPrice">Rp 0</strong>
                        <small>*Sudah termasuk wrapping, jasa rakit &amp; pita</small>
                    </div>
                </div>
                <button type="button" class="cb-btn-cart" id="btnSubmit" disabled>Lanjut ke Checkout</button>
            </div>

            <p class="cb-error" id="formError" style="display:none"></p>
        </section>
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

    const size = () => D.sizes.find(s => s.id_size == S.sizeId);
    const wrap = () => D.wrappings.find(w => w.id_wrapping == S.wrapId);
    const ribbon = () => D.ribbons.find(r => r.id_ribbon == S.ribbonId);
    const q = b => S.qty[b.id] || 0;
    const slot = () => D.bunga.reduce((n, b) => n + q(b) * b.bobot, 0);
    const hargaBunga = () => D.bunga.reduce((n, b) => n + q(b) * b.harga, 0);
    const total = () => hargaBunga() + size().harga_wrapping + size().biaya_pengerjaan;
    const valid = () => slot() >= size().min_bunga && slot() <= size().max_bunga;

    // ---------- Preview (foto produk di dalam wrapping) ----------
    const NS = 'http://www.w3.org/2000/svg';
    function el(name, attrs, parent) {
        const e = document.createElementNS(NS, name);
        Object.entries(attrs).forEach(([k, v]) => e.setAttribute(k, v));
        if (parent) parent.appendChild(e);
        return e;
    }

    function daftarFoto() {
        // Maksimal 24 foto di preview; kalau lebih, jumlahnya diperkecil proporsional dan diselang-seling
        const dipilih = D.bunga.filter(b => q(b) > 0);
        const totalUnit = dipilih.reduce((n, b) => n + q(b), 0);
        const batas = 24;
        const antrian = dipilih.map(b => ({
            foto: b.foto,
            sisa: totalUnit > batas ? Math.max(1, Math.round(q(b) * batas / totalUnit)) : q(b),
        }));
        const hasil = [];
        let masihAda = true;
        while (masihAda && hasil.length < batas) {
            masihAda = false;
            antrian.forEach(a => {
                if (a.sisa > 0 && hasil.length < batas) {
                    hasil.push(a.foto);
                    a.sisa--;
                    masihAda = true;
                }
            });
        }
        return hasil;
    }

    function drawPreview() {
        const svg = $('bouquetSvg');
        svg.innerHTML = '';
        const warna = wrap().kode_hex;
        const pita = ribbon().kode_hex;
        const defs = el('defs', {}, svg);

        // Belakang wrapping
        el('polygon', { points: '40,110 220,110 165,288 95,288', fill: warna, stroke: 'rgba(0,0,0,.12)' }, svg);

        // Bunga: sebaran melingkar (sunflower), pusat di dalam wrapping
        const fotos = daftarFoto();
        const n = fotos.length;
        const rad = Math.max(11, Math.min(26, 70 / Math.sqrt(Math.max(n, 1)) * 1.15));
        for (let i = n - 1; i >= 0; i--) {
            const r = 62 * Math.sqrt((i + 0.5) / n);
            const t = i * 2.399963;
            const x = 130 + r * Math.cos(t);
            const y = 100 + r * Math.sin(t) * 0.8;
            if (fotos[i]) {
                const id = 'clip' + i;
                const cp = el('clipPath', { id }, defs);
                el('circle', { cx: x, cy: y, r: rad }, cp);
                el('image', {
                    href: fotos[i], x: x - rad, y: y - rad, width: rad * 2, height: rad * 2,
                    'clip-path': 'url(#' + id + ')', preserveAspectRatio: 'xMidYMid slice',
                }, svg);
                el('circle', { cx: x, cy: y, r: rad, fill: 'none', stroke: '#fff', 'stroke-width': 1.5 }, svg);
            } else {
                el('circle', { cx: x, cy: y, r: rad, fill: '#f4a9be', stroke: '#fff', 'stroke-width': 1.5 }, svg);
            }
        }

        // Depan wrapping menutupi pangkal tangkai
        el('polygon', { points: '58,150 202,150 160,288 100,288', fill: warna, stroke: 'rgba(0,0,0,.18)' }, svg);

        // Pita: ikatan + simpul
        el('polygon', { points: '73.2,200 186.8,200 181.9,216 78.1,216', fill: pita, stroke: 'rgba(0,0,0,.15)' }, svg);
        el('ellipse', { cx: 112, cy: 206, rx: 17, ry: 9, fill: pita, stroke: 'rgba(0,0,0,.15)', transform: 'rotate(-20 112 206)' }, svg);
        el('ellipse', { cx: 148, cy: 206, rx: 17, ry: 9, fill: pita, stroke: 'rgba(0,0,0,.15)', transform: 'rotate(20 148 206)' }, svg);
        el('circle', { cx: 130, cy: 208, r: 6.5, fill: pita, stroke: 'rgba(0,0,0,.2)' }, svg);
    }

    // ---------- Render semua dari state ----------
    function render() {
        const sz = size();

        document.querySelectorAll('#sizeList .cb2-size').forEach(b =>
            b.classList.toggle('active', b.dataset.size == S.sizeId));
        document.querySelectorAll('#wrapList .cb-swatch').forEach(b =>
            b.classList.toggle('active', b.dataset.wrap == S.wrapId));
        document.querySelectorAll('#ribbonList .cb-swatch').forEach(b =>
            b.classList.toggle('active', b.dataset.ribbon == S.ribbonId));

        const sisaSlot = sz.max_bunga - slot();
        D.bunga.forEach(b => {
            const card = document.querySelector('#flowerList [data-id="' + b.id + '"]');
            card.querySelector('.qty-value').textContent = q(b);
            card.querySelector('.qty-minus').disabled = q(b) <= 0;
            card.querySelector('.qty-plus').disabled = !b.ada || q(b) >= b.maks || b.bobot > sisaSlot;
        });

        const hint = $('slotHint');
        const s = slot();
        if (s > sz.max_bunga) {
            hint.className = 'cb2-hint err';
            hint.textContent = 'Ukuran ' + sz.nama + ' maksimal ' + sz.max_bunga + ' bunga. Kurangi ' + (s - sz.max_bunga) + ' atau pilih ukuran lebih besar.';
        } else if (s < sz.min_bunga) {
            hint.className = 'cb2-hint';
            hint.textContent = 'Ukuran ' + sz.nama + ' berisi ' + sz.min_bunga + '–' + sz.max_bunga + ' bunga. Terpilih ' + s + ', tambah minimal ' + (sz.min_bunga - s) + ' lagi.';
        } else {
            hint.className = 'cb2-hint';
            hint.textContent = 'Terpilih ' + s + ' dari maksimal ' + sz.max_bunga + ' bunga.';
        }

        // Ringkasan (textContent: aman dari HTML)
        $('sumSize').textContent = sz.nama + ' (' + sz.min_bunga + '–' + sz.max_bunga + ' bunga)';
        const isi = D.bunga.filter(b => q(b) > 0).map(b => q(b) + ' ' + b.nama);
        $('sumFlowers').textContent = isi.length ? isi.join(', ') : '-';
        $('sumWrap').textContent = wrap().nama;
        $('sumRibbon').textContent = ribbon().nama;
        $('sumCard').textContent = $('pakaiKartu').checked
            ? ($('isiKartu').value.trim() || 'Ya (belum ditulis)')
            : 'Tidak';
        $('sumNotes').textContent = $('catatan').value.trim() || '-';

        $('totalPrice').textContent = rp(total());
        $('btnSubmit').disabled = !valid() || ($('pakaiKartu').checked && !$('isiKartu').value.trim());

        drawPreview();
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
        if (btn.classList.contains('qty-plus')) S.qty[b.id] = q(b) + 1;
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