<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('umkm', function (Blueprint $table) {
            if (!Schema::hasColumn('umkm', 'tarif_per_km')) {
                $table->unsignedInteger('tarif_per_km')
                    ->nullable()
                    ->default(null)
                    ->after('biaya_pengantaran');
            }
        });
    }

    public function down(): void
    {
        Schema::table('umkm', function (Blueprint $table) {
            if (Schema::hasColumn('umkm', 'tarif_per_km')) {
                $table->dropColumn('tarif_per_km');
            }
        });
    }
};
