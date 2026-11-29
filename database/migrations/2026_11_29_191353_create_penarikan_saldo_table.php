<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penarikan_saldo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_umkm');
            $table->unsignedBigInteger('nominal');           // nominal yang diminta UMKM
            $table->enum('status', ['menunggu', 'diproses', 'selesai', 'ditolak'])->default('menunggu');
            $table->string('catatan_umkm')->nullable();      // alasan/pesan dari UMKM
            $table->string('catatan_admin')->nullable();     // catatan balasan dari admin
            $table->string('bukti_transfer')->nullable();    // path file bukti transfer (opsional)
            // Snapshot rekening saat request (bisa berubah nanti)
            $table->string('bank_kode')->nullable();
            $table->string('bank_nama')->nullable();
            $table->string('no_rekening')->nullable();
            $table->string('atas_nama')->nullable();
            $table->timestamp('dikonfirmasi_pada')->nullable(); // kapan admin konfirmasi
            $table->timestamps();

            $table->foreign('id_umkm')->references('id_umkm')->on('umkm')->onDelete('cascade');
            $table->index(['id_umkm', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penarikan_saldo');
    }
};
