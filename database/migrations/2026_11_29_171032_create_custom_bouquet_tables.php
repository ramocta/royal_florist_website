<?php

// database/migrations/2026_11_29_000001_create_custom_bouquet_tables.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->boolean('bisa_custom')->default(false)->after('is_active');
            $t->unsignedTinyInteger('bobot_kapasitas')->default(1)->after('bisa_custom');
        });

        Schema::create('bouquet_sizes', function (Blueprint $t) {
            $t->id('id_size');
            $t->string('nama', 20);                       // Kecil, Sedang, Besar
            $t->unsignedSmallInteger('min_bunga');
            $t->unsignedSmallInteger('max_bunga');
            $t->unsignedInteger('harga_wrapping');
            $t->unsignedInteger('biaya_pengerjaan');
            $t->unsignedTinyInteger('urutan')->default(0);
            $t->boolean('is_active')->default(true);
        });

        Schema::create('wrapping_colors', function (Blueprint $t) {
            $t->id('id_wrapping');
            $t->string('nama', 40);
            $t->char('kode_hex', 7);
            $t->boolean('is_active')->default(true);
        });

        Schema::create('ribbon_colors', function (Blueprint $t) {
            $t->id('id_ribbon');
            $t->string('nama', 40);
            $t->char('kode_hex', 7);
            $t->boolean('is_active')->default(true);
        });

        Schema::create('custom_bouquets', function (Blueprint $t) {
            $t->id('id_custom_bouquet');
            $t->unsignedBigInteger('id_user');
            $t->unsignedBigInteger('id_size');
            $t->unsignedBigInteger('id_wrapping');
            $t->unsignedBigInteger('id_ribbon');
            $t->boolean('pakai_kartu')->default(false);
            $t->string('isi_kartu', 200)->nullable();
            $t->string('pengirim_kartu', 80)->nullable();
            $t->text('catatan')->nullable();
            // snapshot harga
            $t->unsignedInteger('harga_bunga');
            $t->unsignedInteger('harga_wrapping');
            $t->unsignedInteger('biaya_pengerjaan');
            $t->unsignedInteger('total_harga');
            $t->enum('status', ['draft', 'di_keranjang', 'dipesan'])->default('draft');
            $t->timestamps();

            $t->foreign('id_size')->references('id_size')->on('bouquet_sizes');
            $t->foreign('id_wrapping')->references('id_wrapping')->on('wrapping_colors');
            $t->foreign('id_ribbon')->references('id_ribbon')->on('ribbon_colors');
        });

        Schema::create('custom_bouquet_items', function (Blueprint $t) {
            $t->id('id_cb_item');
            $t->unsignedBigInteger('id_custom_bouquet');
            $t->unsignedBigInteger('id_product');          // samakan tipe dengan products.id_product
            $t->unsignedSmallInteger('jumlah');
            $t->unsignedTinyInteger('bobot_kapasitas');    // snapshot
            $t->unsignedInteger('harga_satuan');           // snapshot

            $t->foreign('id_custom_bouquet')->references('id_custom_bouquet')
              ->on('custom_bouquets')->cascadeOnDelete();
            $t->foreign('id_product')->references('id_product')->on('products');
        });

        Schema::table('order_items', function (Blueprint $t) {
            $t->unsignedBigInteger('id_custom_bouquet')->nullable()->after('id_product');
            $t->foreign('id_custom_bouquet')->references('id_custom_bouquet')->on('custom_bouquets');
        });
        // id_product jadi nullable (lepas FK dulu bila ada, atau pakai doctrine/dbal)
        DB::statement('ALTER TABLE order_items MODIFY id_product BIGINT UNSIGNED NULL');
    }
};
