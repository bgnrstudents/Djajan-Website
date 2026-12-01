<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pesanan') && Schema::hasColumn('pesanan', 'id_checkout')) {
            // Amankan referensi transaksi Midtrans lama (CHK-...) ke kolom midtrans_order_id
            // sebelum kolom id_checkout dihapus agar callback/sync status tetap berjalan.
            DB::table('pesanan')
                ->whereNotNull('id_checkout')
                ->where(function ($query): void {
                    $query->whereNull('midtrans_order_id')
                        ->orWhere('midtrans_order_id', '');
                })
                ->update(['midtrans_order_id' => DB::raw('id_checkout')]);

            Schema::table('pesanan', function (Blueprint $table): void {
                $table->dropForeign(['id_checkout']);
                $table->dropColumn('id_checkout');
            });
        }

        Schema::dropIfExists('checkout_groups');
    }

    public function down(): void
    {
        if (!Schema::hasTable('checkout_groups')) {
            Schema::create('checkout_groups', function (Blueprint $table): void {
                $table->string('id_checkout', 64)->primary();
                $table->unsignedBigInteger('id_pelanggan');
                $table->string('metode_pembayaran', 32);
                $table->string('skema_po', 24)->nullable();
                $table->unsignedInteger('total_harga');
                $table->unsignedInteger('nominal_dp')->default(0);
                $table->unsignedInteger('sisa_bayar')->default(0);
                $table->string('payment_status', 32)->default('pending');
                $table->string('midtrans_order_id', 100)->nullable();
                $table->text('snap_token')->nullable();
                $table->text('payment_url')->nullable();
                $table->dateTime('dibayar_pada')->nullable();

                $table->index('midtrans_order_id', 'idx_checkout_midtrans');
                $table->foreign('id_pelanggan')
                    ->references('id_pelanggan')
                    ->on('pelanggan')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasTable('pesanan') && !Schema::hasColumn('pesanan', 'id_checkout')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                $table->string('id_checkout', 64)->nullable()->after('id_pesanan');
                $table->foreign('id_checkout')
                    ->references('id_checkout')
                    ->on('checkout_groups')
                    ->nullOnDelete();
            });
        }
    }
};
