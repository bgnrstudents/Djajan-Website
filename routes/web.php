<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\UmkmController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PenarikanSaldoController as AdminPenarikanController;
use App\Models\Umkm;
use App\Models\Produk;
use Illuminate\Support\Facades\File;

$serveUploadImage = function (string $folder, string $filename) {
    abort_unless(in_array($folder, ['produk', 'profil', 'bukti_transfer'], true), 404);

    $path = public_path('uploads/' . $folder . '/' . basename($filename));
    abort_unless(File::isFile($path), 404);

    // Header CORS ditulis eksplisit juga (selain lewat config/cors.php) supaya
    // Flutter Web pasti boleh memuat gambar ini.
    return response()->file($path, [
        'Access-Control-Allow-Origin' => '*',
        'Cache-Control'               => 'public, max-age=3600',
    ]);
};

Route::get('/file_gambar/{folder}/{filename}', $serveUploadImage)
    ->where('filename', '[A-Za-z0-9_.-]+')
    ->name('file.gambar');

// Fallback bila document root hosting (mis. public_html) tidak di-symlink ke
// public/uploads atau public/img milik Laravel: request tetap dilayani dari
// public_path() agar gambar di website publik & admin tampil.
Route::get('/uploads/{folder}/{filename}', $serveUploadImage)
    ->where('filename', '[A-Za-z0-9_.-]+')
    ->name('uploads.gambar');

Route::get('/img/{path}', function (string $path) {
    abort_if(str_contains($path, '..'), 404);

    $baseDir = realpath(public_path('img'));
    $fullPath = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $path) : false;

    abort_unless(
        $baseDir !== false
        && $fullPath !== false
        && str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR)
        && File::isFile($fullPath),
        404
    );

    return response()->file($fullPath, [
        'Cache-Control' => 'public, max-age=3600',
    ]);
})
    ->where('path', '[A-Za-z0-9_./-]+')
    ->name('public.img');

Route::get('/', [HomeController::class, 'index'])
    ->name('public.home');

Route::get('/payment/finish', function () {
    return response(
        '<!doctype html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Pembayaran DJajan</title></head><body style="font-family:Arial,sans-serif;'
        . 'padding:40px;text-align:center"><h1>Pembayaran diproses</h1>'
        . '<p>Status pembayaran sedang disinkronkan. Kamu dapat kembali ke aplikasi DJajan.</p>'
        . '</body></html>'
    );
});

Route::get('/pesanan/{id_pesanan}/struk', [\App\Http\Controllers\Api\CheckoutController::class, 'strukHtml'])
    ->name('pesanan.struk');

Route::middleware(['auth', 'administrator'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/omzet-data', [DashboardController::class, 'data'])->name('omzet.data');
        Route::get('/omzet-laporan.pdf', [DashboardController::class, 'reportPdf'])->name('omzet.report.pdf');
        Route::get('/notifications/pending-verifications', [NotificationController::class, 'pendingVerifications'])
            ->name('notifications.pending-verifications');

        Route::get('/umkm/verifikasi', [UmkmController::class, 'verifikasi'])
            ->name('umkm.verifikasi');

        Route::get('/umkm', [UmkmController::class, 'index'])
            ->name('umkm.index');

        Route::get('/umkm/{umkm}', [UmkmController::class, 'show'])
            ->name('umkm.show');
        Route::get('/umkm/{umkm}/edit', [UmkmController::class, 'edit'])
            ->name('umkm.edit');
        Route::put('/umkm/{umkm}', [UmkmController::class, 'update'])
            ->name('umkm.update');

        Route::post('/umkm/{umkm}/approve', [UmkmController::class, 'approve'])
            ->name('umkm.approve');
        Route::post('/umkm/{umkm}/reject', [UmkmController::class, 'reject'])
            ->name('umkm.reject');


        Route::delete('/umkm/{umkm}', [UmkmController::class, 'destroy'])
            ->name('umkm.destroy');

        // Pencairan saldo UMKM
        Route::get('/penarikan', [AdminPenarikanController::class, 'index'])
            ->name('penarikan.index');
        Route::post('/penarikan/{penarikan}/konfirmasi', [AdminPenarikanController::class, 'konfirmasi'])
            ->name('penarikan.konfirmasi');
        Route::post('/penarikan/{penarikan}/tolak', [AdminPenarikanController::class, 'tolak'])
            ->name('penarikan.tolak');
        Route::post('/penarikan/{penarikan}/proses', [AdminPenarikanController::class, 'proses'])
            ->name('penarikan.proses');
        Route::post('/penarikan/{penarikan}/bukti', [AdminPenarikanController::class, 'uploadBukti'])
            ->name('penarikan.bukti');

        Route::get('/products', [ProductController::class, 'index'])
            ->name('products.index');

        Route::get('/products/{product}', [ProductController::class, 'show'])
            ->name('products.show');
    });

Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware(['auth', 'administrator'])
    ->name('dashboard');

require __DIR__ . '/auth.php';
