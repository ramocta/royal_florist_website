<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Rekening transfer bank toko dipindah dari tabel settings (satu rekening: bank_nama, bank_rekening,
 * bank_atas_nama) ke tabel sendiri, supaya toko bisa punya lebih dari satu rekening.
 *
 * Kenapa bukan tetap di settings? Tabel settings bentuknya "satu kunci = satu nilai". Daftar yang jumlahnya
 * berubah-ubah tidak cocok di situ; pola yang sama dengan banner (tabel banners).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekening_bank', function (Blueprint $table) {
            $table->id('id_rekening');
            $table->string('nama_bank', 50);
            $table->string('nomor_rekening', 30);
            $table->string('atas_nama', 100)->nullable();
            $table->boolean('is_active')->default(true);   // dimatikan = tidak ditawarkan ke pelanggan, tapi tidak dihapus
            $table->foreignId('diubah_oleh')
                ->nullable()
                ->constrained('users', 'id_user')
                ->nullOnDelete();
            $table->timestamps();
        });

        // Rekening lama (kalau admin sudah pernah mengisi) dipindahkan jadi rekening pertama,
        // supaya Transfer Bank tidak tiba-tiba hilang dari checkout setelah migrasi.
        $ambil = fn (string $kunci) => trim((string) DB::table('settings')->where('setting_key', $kunci)->value('setting_value'));

        $nama = $ambil('bank_nama');
        $no   = $ambil('bank_rekening');
        $an   = $ambil('bank_atas_nama');

        if ($nama !== '' && $no !== '') {
            DB::table('rekening_bank')->insert([
                'nama_bank'      => $nama,
                'nomor_rekening' => $no,
                'atas_nama'      => $an !== '' ? $an : null,
                'is_active'      => true,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        // Isian lama di settings sudah tidak dipakai; dihapus supaya tidak ada dua sumber data rekening.
        DB::table('settings')->whereIn('setting_key', ['bank_nama', 'bank_rekening', 'bank_atas_nama'])->delete();
    }

    public function down(): void
    {
        // Kembalikan rekening pertama ke settings (yang lain tidak bisa ditampung di bentuk lama)
        $pertama = DB::table('rekening_bank')->orderBy('id_rekening')->first();

        if ($pertama) {
            foreach ([
                'bank_nama'      => $pertama->nama_bank,
                'bank_rekening'  => $pertama->nomor_rekening,
                'bank_atas_nama' => $pertama->atas_nama,
            ] as $kunci => $nilai) {
                DB::table('settings')->updateOrInsert(['setting_key' => $kunci], ['setting_value' => $nilai]);
            }
        }

        Schema::dropIfExists('rekening_bank');
    }
};
