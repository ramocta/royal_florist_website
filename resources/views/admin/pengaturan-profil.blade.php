@extends('layouts.admin')

@section('title', 'Pengaturan')

{{-- Di desain Figma halaman Pengaturan berlatar pink dengan kartu putih --}}
@push('styles')
<style>
    .main-content { background: var(--pink-bg); }
</style>
@endpush

@section('content')
    @php
        // Baca nilai tersimpan; kalau belum pernah disimpan, otomatis pakai nilai bawaan dari model Setting
        $s = fn (string $kunci) => \App\Models\Setting::ambil($kunci);

        $input = 'w-full rounded-xl border border-pinkline bg-white px-4 py-2.5 text-sm focus:border-maroon focus:outline-none focus:ring-1 focus:ring-maroon';
        $label = 'mb-1 block text-xs font-semibold text-maroon';
        $err   = 'mt-1 text-xs text-rose-600';
    @endphp

    <h1 class="font-display text-3xl font-semibold text-maroon">Pengaturan Sistem</h1>

    <div class="mt-4">
        @include('admin.pengaturan-tab', ['aktif' => 'profil'])
    </div>

    <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="mt-5">
        @csrf
        @method('PUT')

        <div class="grid items-start gap-5 lg:grid-cols-[1fr_300px]">

            {{-- INFORMASI TOKO --}}
            <section class="rounded-2xl bg-white p-6">
                <h2 class="font-display text-xl font-semibold text-maroon">Informasi Toko</h2>
                <p class="text-xs text-neutral-500">Detail informasi toko yang akan ditampilkan pada website dan landing page.</p>
                <hr class="my-4 border-pinkline">

                <div class="space-y-4">
                    <div>
                        <label for="toko_nama" class="{{ $label }}">Nama Toko</label>
                        <input id="toko_nama" type="text" name="toko_nama" value="{{ old('toko_nama', $s('toko_nama')) }}" class="{{ $input }}">
                        @error('toko_nama') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="toko_email" class="{{ $label }}">Email Toko</label>
                            <input id="toko_email" type="email" name="toko_email" value="{{ old('toko_email', $s('toko_email')) }}" class="{{ $input }}">
                            @error('toko_email') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="toko_whatsapp" class="{{ $label }}">Nomor WhatsApp / HP</label>
                            <input id="toko_whatsapp" type="text" name="toko_whatsapp" value="{{ old('toko_whatsapp', $s('toko_whatsapp')) }}" class="{{ $input }}">
                            @error('toko_whatsapp') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="toko_alamat" class="{{ $label }}">Alamat Lengkap Toko</label>
                        <textarea id="toko_alamat" name="toko_alamat" rows="3" class="{{ $input }}">{{ old('toko_alamat', $s('toko_alamat')) }}</textarea>
                        @error('toko_alamat') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <span class="{{ $label }}">Jam Operasional Toko</span>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <input type="text" name="toko_jam_senin_sabtu" value="{{ old('toko_jam_senin_sabtu', $s('toko_jam_senin_sabtu')) }}"
                                       class="{{ $input }}" aria-label="Jam operasional Senin sampai Sabtu">
                                @error('toko_jam_senin_sabtu') <p class="{{ $err }}">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="text" name="toko_jam_minggu" value="{{ old('toko_jam_minggu', $s('toko_jam_minggu')) }}"
                                       class="{{ $input }}" aria-label="Jam operasional Minggu">
                                @error('toko_jam_minggu') <p class="{{ $err }}">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-6 border-pinkline">
                <div class="flex items-center justify-between">
                    {{-- Batal: muat ulang halaman, jadi perubahan yang belum disimpan dibuang --}}
                    <a href="{{ route('admin.pengaturan.index') }}"
                       class="rounded-xl border border-pinkline bg-white px-6 py-2.5 text-sm font-medium text-maroon hover:bg-pinksoft">Batal</a>
                    <button class="rounded-xl bg-maroon px-6 py-2.5 text-sm font-medium text-white hover:opacity-90">Simpan Perubahan</button>
                </div>
            </section>

            {{-- STATUS TOKO --}}
            <aside class="rounded-2xl bg-white p-6">
                <h2 class="font-display text-xl font-semibold text-maroon">Status Toko</h2>
                <p class="text-xs text-neutral-500">Kontrol visibilitas penerimaan pesanan baru.</p>

                <div class="mt-4 flex items-center justify-between rounded-xl bg-pinksoft px-4 py-3">
                    <div>
                        <p class="text-sm font-semibold text-maroon">Status Toko Buka</p>
                        <p class="text-xs text-neutral-500">Menerima pesanan masuk</p>
                    </div>

                    {{-- Toggle. Input tersembunyi '0' dikirim lebih dulu; kalau dicentang, '1' menimpanya --}}
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="hidden" name="toko_buka" value="0">
                        <input type="checkbox" name="toko_buka" value="1" class="peer sr-only"
                               @checked(old('toko_buka', $s('toko_buka')) == '1')>
                        <span class="h-6 w-11 rounded-full bg-neutral-300 transition
                                     after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition
                                     peer-checked:bg-green-600 peer-checked:after:translate-x-5"></span>
                    </label>
                </div>
                @error('toko_buka') <p class="{{ $err }}">{{ $message }}</p> @enderror
            </aside>
        </div>
    </form>

    {{--
        REKENING TRANSFER BANK
        Sengaja di LUAR form Profil Toko: tiap rekening punya form sendiri (simpan / aktif-nonaktif / hapus),
        dan HTML tidak membolehkan form di dalam form.
    --}}
    <section class="mt-5 rounded-2xl bg-white p-6">
        <h2 class="font-display text-xl font-semibold text-maroon">Rekening Transfer Bank</h2>
        <p class="text-xs text-neutral-500">Semua rekening yang aktif ditampilkan ke pelanggan yang memilih Transfer Bank, dan pelanggan bebas memilih salah satunya. Pilihan Transfer Bank disembunyikan selama belum ada rekening aktif.</p>
        <hr class="my-4 border-pinkline">

        <div class="space-y-4">
            @forelse ($daftarRekening as $r)
                @php
                    // Nama "kantong" error milik baris ini (sama dengan yang dipakai controller)
                    $bag = 'rekening_' . $r->id_rekening;
                    // Kalau baris INI yang gagal validasi, isi ulang dari old() supaya ketikan admin tidak hilang;
                    // kalau tidak, tampilkan nilai dari database
                    $isi = fn (string $kolom) => $errors->hasBag($bag) ? old($kolom) : $r->$kolom;
                @endphp

                <div class="rounded-xl border border-pinkline p-4 {{ $r->is_active ? '' : 'bg-neutral-50' }}">
                    <div class="mb-3 flex items-center justify-between">
                        <span class="rounded-full px-3 py-0.5 text-xs font-semibold {{ $r->is_active ? 'bg-green-100 text-green-700' : 'bg-neutral-200 text-neutral-600' }}">
                            {{ $r->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('admin.pengaturan.rekening.ubah', $r) }}">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="nama_bank_{{ $r->id_rekening }}" class="{{ $label }}">Nama Bank</label>
                                <input id="nama_bank_{{ $r->id_rekening }}" type="text" name="nama_bank" value="{{ $isi('nama_bank') }}" maxlength="50" class="{{ $input }}">
                                @error('nama_bank', $bag) <p class="{{ $err }}">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="nomor_rekening_{{ $r->id_rekening }}" class="{{ $label }}">Nomor Rekening</label>
                                <input id="nomor_rekening_{{ $r->id_rekening }}" type="text" name="nomor_rekening" value="{{ $isi('nomor_rekening') }}" maxlength="30" inputmode="numeric" class="{{ $input }}">
                                @error('nomor_rekening', $bag) <p class="{{ $err }}">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="atas_nama_{{ $r->id_rekening }}" class="{{ $label }}">Atas Nama</label>
                                <input id="atas_nama_{{ $r->id_rekening }}" type="text" name="atas_nama" value="{{ $isi('atas_nama') }}" maxlength="100" class="{{ $input }}">
                                @error('atas_nama', $bag) <p class="{{ $err }}">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <button class="mt-3 rounded-xl bg-maroon px-5 py-2 text-sm font-medium text-white hover:opacity-90">Simpan</button>
                    </form>

                    {{-- Aktif/nonaktif dan hapus: form terpisah (bukan di dalam form simpan di atas) --}}
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.pengaturan.rekening.toggle', $r) }}">
                            @csrf
                            @method('PATCH')
                            <button class="rounded-xl border border-pinkline bg-white px-4 py-2 text-sm font-medium text-maroon hover:bg-pinksoft">
                                {{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.pengaturan.rekening.hapus', $r) }}"
                              onsubmit="return confirm('Hapus rekening {{ e($r->nama_bank) }} ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="rounded-xl bg-pinksoft px-4 py-3 text-sm text-neutral-600">Belum ada rekening. Tambahkan di bawah.</p>
            @endforelse
        </div>

        <hr class="my-6 border-pinkline">

        {{-- Tambah rekening baru --}}
        @php $adaGalatTambah = $errors->hasBag('tambahRekening'); @endphp
        <form method="POST" action="{{ route('admin.pengaturan.rekening.tambah') }}">
            @csrf
            <h3 class="text-sm font-semibold text-maroon">Tambah Rekening</h3>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <div>
                    <label for="tambah_nama_bank" class="{{ $label }}">Nama Bank</label>
                    <input id="tambah_nama_bank" type="text" name="nama_bank" value="{{ $adaGalatTambah ? old('nama_bank') : '' }}" maxlength="50" placeholder="Contoh: BCA" class="{{ $input }}">
                    @error('nama_bank', 'tambahRekening') <p class="{{ $err }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tambah_nomor_rekening" class="{{ $label }}">Nomor Rekening</label>
                    <input id="tambah_nomor_rekening" type="text" name="nomor_rekening" value="{{ $adaGalatTambah ? old('nomor_rekening') : '' }}" maxlength="30" inputmode="numeric" class="{{ $input }}">
                    @error('nomor_rekening', 'tambahRekening') <p class="{{ $err }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tambah_atas_nama" class="{{ $label }}">Atas Nama</label>
                    <input id="tambah_atas_nama" type="text" name="atas_nama" value="{{ $adaGalatTambah ? old('atas_nama') : '' }}" maxlength="100" class="{{ $input }}">
                    @error('atas_nama', 'tambahRekening') <p class="{{ $err }}">{{ $message }}</p> @enderror
                </div>
            </div>
            <button class="mt-3 rounded-xl bg-maroon px-5 py-2 text-sm font-medium text-white hover:opacity-90">Tambah Rekening</button>
        </form>
    </section>
@endsection
