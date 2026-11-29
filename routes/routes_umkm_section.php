
        Route::get('/umkm', [UmkmController::class, 'index'])
            ->name('umkm.index');

        Route::get('/umkm/{umkm}', [UmkmController::class, 'show'])
            ->name('umkm.show');

        Route::post('/umkm/{umkm}/approve', [UmkmController::class, 'approve'])
            ->name('umkm.approve');
        Route::post('/umkm/{umkm}/reject', [UmkmController::class, 'reject'])
            ->name('umkm.reject');

        Route::get('/umkm/{umkm}/edit', [UmkmController::class, 'edit'])
            ->name('umkm.edit');

        Route::put('/umkm/{umkm}', [UmkmController::class, 'update'])
            ->name('umkm.update');

        Route::delete('/umkm/{umkm}', [UmkmController::class, 'destroy'])
            ->name('umkm.destroy');

        // CATATAN: route umkm.create & umkm.store SENGAJA DIHAPUS -- admin
        // tidak lagi membuat akun UMKM manual dari sini. Akun baru masuk
        // lewat pendaftaran di aplikasi mobile (status awal "pending"),
        // admin di sini hanya meninjau & menyetujui/menolak.
