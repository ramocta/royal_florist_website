<?php

// Use For Admin
use App\Http\Controllers\admin\DashboardController;
use App\Http\Controllers\admin\KaryawanController;
use App\Http\Controllers\admin\KategoriController;
use App\Http\Controllers\admin\LaporanPenjualanController;
use App\Http\Controllers\admin\PelangganController;
use App\Http\Controllers\admin\PesananController;
use App\Http\Controllers\admin\ProdukController;
use App\Http\Controllers\admin\StockController;
use App\Http\Controllers\admin\OrderProgressController;
use App\Http\Controllers\admin\ProfilController;
use App\Http\Controllers\Admin\PengaturanController;

//for auth
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\ResetPasswordController;

// Use For Pelanggan
use App\Http\Controllers\pelanggan\BerandaController;
use App\Http\Controllers\pelanggan\KatalogController;
use App\Http\Controllers\pelanggan\PembayaranController;
use App\Http\Controllers\pelanggan\ProdukDetailController;
use App\Http\Controllers\pelanggan\CheckoutController;
use App\Http\Controllers\pelanggan\KeranjangController;
use App\Http\Controllers\pelanggan\RiwayatPesananController;
use App\Http\Controllers\pelanggan\CustomBuketController;
use App\Http\Controllers\pelanggan\AlamatPengirimanController;
use App\Http\Controllers\pelanggan\ProfileController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman umum
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Menyajikan foto produk lewat Laravel (tidak bergantung pada akses folder publik)
Route::get('/foto-produk/{nama}', function (string $nama) {
    $path = \App\Support\FotoProduk::path($nama);
    abort_unless($path && is_file($path), 404);

    return response()->file($path, ['Cache-Control' => 'public, max-age=86400']);
})->where('nama', '[A-Za-z0-9._-]+');

/*
|--------------------------------------------------------------------------
| Login, Registrasi, Logout
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.proses');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');


Route::get('/forgot-password', [ForgotPasswordController::class, 'showForm'])
    ->name('password.request');

Route::post('/forgot-password', [ForgotPasswordController::class, 'sendLink'])
    ->middleware('throttle:5,1')
    ->name('password.email');

Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showForm'])
    ->name('password.reset');

Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
    ->name('password.update');
/*
|--------------------------------------------------------------------------
| Area Admin & Karyawan -> /admin/*
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', RoleMiddleware::class . ':admin,karyawan'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Laporan Penjualan
        Route::get('laporan-penjualan', [LaporanPenjualanController::class, 'index'])->name('laporan.index');

        // Manajemen Staff
        Route::get('karyawan/export', [KaryawanController::class, 'export'])->name('karyawan.export');
        Route::patch('karyawan/{karyawan}/status', [KaryawanController::class, 'toggleStatus'])->name('karyawan.status');
        Route::resource('karyawan', KaryawanController::class)->except(['show']);

        // Katalog Produk
        Route::get('produk', [ProdukController::class, 'index'])->name('produk.index');
        Route::get('produk/data', [ProdukController::class, 'data'])->name('produk.data');
        Route::get('produk/export', [ProdukController::class, 'export'])->name('produk.export');
        Route::get('produk/create', [ProdukController::class, 'create'])->name('produk.create');
        Route::post('produk', [ProdukController::class, 'store'])->name('produk.store');
        Route::get('produk/{produk}/edit', [ProdukController::class, 'edit'])->name('produk.edit');
        Route::put('produk/{produk}', [ProdukController::class, 'update'])->name('produk.update');
        Route::delete('produk/{produk}', [ProdukController::class, 'destroy'])->name('produk.destroy');

        // Kategori
        Route::get('kategori/data', [KategoriController::class, 'data'])->name('kategori.data');
        Route::post('kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::put('kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
        Route::delete('kategori/{kategori}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

        // Management Stock Produk
        Route::get('/stok', [StockController::class, 'index'])->name('stok.index');
        Route::post('/stok/{id}/adjust', [StockController::class, 'adjust'])->name('stok.adjust');
        Route::delete('/stok/{id}', [StockController::class, 'destroy'])->name('stok.destroy');

        //Rute Untuk Management Order Progress
        Route::get('/progress', [OrderProgressController::class, 'index'])->name('progress.index');
        Route::patch('/progress/{id}/status', [OrderProgressController::class, 'updateStatus'])->name('progress.updateStatus');

        // Manajemen Pelanggan
        Route::get('pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
        Route::get('pelanggan/export', [PelangganController::class, 'export'])->name('pelanggan.export');
        Route::get('pelanggan/create', [PelangganController::class, 'create'])->name('pelanggan.create');
        Route::post('pelanggan', [PelangganController::class, 'store'])->name('pelanggan.store');
        Route::get('pelanggan/{pelanggan}', [PelangganController::class, 'show'])->name('pelanggan.show');
        Route::get('pelanggan/{pelanggan}/edit', [PelangganController::class, 'edit'])->name('pelanggan.edit');
        Route::put('pelanggan/{pelanggan}', [PelangganController::class, 'update'])->name('pelanggan.update');
        Route::delete('pelanggan/{pelanggan}', [PelangganController::class, 'destroy'])->name('pelanggan.destroy');

        // Pesanan
        Route::get('pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('pesanan/export', [PesananController::class, 'export'])->name('pesanan.export');
        Route::get('pesanan/create', [PesananController::class, 'create'])->name('pesanan.create');
        Route::post('pesanan', [PesananController::class, 'store'])->name('pesanan.store');
        Route::get('pesanan/{order}/edit', [PesananController::class, 'edit'])->whereNumber('order')->name('pesanan.edit');
        Route::put('pesanan/{order}', [PesananController::class, 'update'])->whereNumber('order')->name('pesanan.update');
        Route::delete('pesanan/{order}', [PesananController::class, 'destroy'])->whereNumber('order')->name('pesanan.destroy');

        // Admin Profil
        Route::get('profil', [ProfilController::class, 'index'])->name('profil');
        Route::put('profil', [ProfilController::class, 'update'])->name('profil.update');
        Route::put('profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');
        Route::post('profil/foto', [ProfilController::class, 'updatePhoto'])->name('profil.foto.update');
        Route::delete('profil/foto', [ProfilController::class, 'deletePhoto'])->name('profil.foto.delete');

        // Pengaturan
        Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::get('pengaturan/landing', [PengaturanController::class, 'landing'])->name('pengaturan.landing');
        Route::put('pengaturan/landing', [PengaturanController::class, 'updateLanding'])->name('pengaturan.landing.update');
        Route::post('pengaturan/banner', [PengaturanController::class, 'tambahBanner'])->name('pengaturan.banner.tambah');
        Route::patch('pengaturan/banner/{banner}/toggle', [PengaturanController::class, 'toggleBanner'])->name('pengaturan.banner.toggle');
        Route::patch('pengaturan/banner/{banner}/geser', [PengaturanController::class, 'geserBanner'])->name('pengaturan.banner.geser');
        Route::delete('pengaturan/banner/{banner}', [PengaturanController::class, 'hapusBanner'])->name('pengaturan.banner.hapus');
        Route::get('pengaturan/qris', [PengaturanController::class, 'qris'])->name('pengaturan.qris');
        Route::put('pengaturan/qris', [PengaturanController::class, 'updateQris'])->name('pengaturan.qris.update');

        // Rekening transfer bank (tampil di tab Profil Toko)
        Route::post('pengaturan/rekening', [PengaturanController::class, 'tambahRekening'])->name('pengaturan.rekening.tambah');
        Route::put('pengaturan/rekening/{rekening}', [PengaturanController::class, 'ubahRekening'])->name('pengaturan.rekening.ubah');
        Route::patch('pengaturan/rekening/{rekening}/toggle', [PengaturanController::class, 'toggleRekening'])->name('pengaturan.rekening.toggle');
        Route::delete('pengaturan/rekening/{rekening}', [PengaturanController::class, 'hapusRekening'])->name('pengaturan.rekening.hapus');
    });

/*
|--------------------------------------------------------------------------
| Area Pelanggan -> /pelanggan/*
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', RoleMiddleware::class . ':pelanggan'])
    ->prefix('pelanggan')
    ->name('pelanggan.')
    ->group(function () {
        //beranda
        Route::get('beranda', [BerandaController::class, 'index'])->name('beranda');

        // Katalog
        Route::get('katalog', [KatalogController::class, 'index'])->name('katalog');
        Route::get('katalog/data', [KatalogController::class, 'data'])->name('katalog.data');

        //detail pesanan
        Route::get('produk/{produk}', [ProdukDetailController::class, 'show'])->name('produk.show');
        Route::post('produk/{produk}/beli', [ProdukDetailController::class, 'beliLangsung'])->name('produk.beli');
        //pembayaran
        Route::get('pembayaran/{order}', [PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::post('pembayaran/{order}', [PembayaranController::class, 'kirim'])->name('pembayaran.kirim');

        // Keranjang (route statis 'keranjang/data' ditaruh sebelum 'keranjang')
        Route::get('keranjang/data', [KeranjangController::class, 'data'])->name('keranjang.data');
        Route::get('keranjang', [KeranjangController::class, 'index'])->name('keranjang');

        // Riwayat Pesanan
        Route::get('riwayat-pesanan', [RiwayatPesananController::class, 'index'])->name('riwayat');
        Route::get('riwayat-pesanan/{order}/bukti', [RiwayatPesananController::class, 'bukti'])
            ->name('riwayat.bukti');
        Route::post('riwayat-pesanan/{order}/batal', [RiwayatPesananController::class, 'batal'])
            ->name('riwayat.batal');

        // Checkout
        Route::get('checkout', [CheckoutController::class, 'index'])->name('checkout');
        Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        // CRUD Alamat Pengiriman
        Route::post('alamat-pengiriman', [AlamatPengirimanController::class, 'store'])
            ->name('alamat-pengiriman.store');

        Route::put('alamat-pengiriman/{id}', [AlamatPengirimanController::class, 'update'])
            ->name('alamat-pengiriman.update');

        Route::delete('alamat-pengiriman/{id}', [AlamatPengirimanController::class, 'destroy'])
            ->name('alamat-pengiriman.destroy');

        Route::patch('alamat-pengiriman/{id}/utama', [AlamatPengirimanController::class, 'jadikanUtama'])
            ->name('alamat-pengiriman.utama');

        // Detail produk
        // Route::get('produk/{produk}', [KatalogController::class, 'show'])->name('produk.show');
        Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::delete('/profile/photo', [ProfileController::class, 'deleteProfile'])->name('profile.deletePhoto');
    });

// routes/web.php (di dalam group middleware auth + role pelanggan yang sudah ada)
Route::get('/custom-buket',         [CustomBuketController::class, 'index'])->name('custom-buket');
Route::post('/custom-buket/hitung', [CustomBuketController::class, 'hitung'])->name('custom-buket.hitung');
Route::post('/custom-buket',        [CustomBuketController::class, 'store'])->name('custom-buket.store');

/*
|--------------------------------------------------------------------------
| Custom Buket (khusus pelanggan)
|--------------------------------------------------------------------------
*/