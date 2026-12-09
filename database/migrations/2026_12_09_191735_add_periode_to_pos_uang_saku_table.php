<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $defaultPeriode = now()->format('Y-m');

        Schema::table('pos_uang_saku', function (Blueprint $table) use ($defaultPeriode): void {
            $table->char('periode', 7)
                ->default($defaultPeriode)
                ->after('user_id');

            // Buat index baru yang diawali user_id LEBIH DULU sebelum menghapus index lama
            // agar MySQL tidak menolak penghapusan index yang dipakai Foreign Key user_id.
            $table->unique(['user_id', 'periode', 'kode'], 'pos_user_periode_kode_unique');
            $table->index(['user_id', 'periode', 'kategori'], 'pos_user_periode_kategori_index');
        });

        Schema::table('pos_uang_saku', function (Blueprint $table): void {
            $table->dropUnique('pos_user_kode_unique');
            $table->dropIndex('pos_user_kategori_index');
        });
    }

    public function down(): void
    {
        Schema::table('pos_uang_saku', function (Blueprint $table): void {
            $table->unique(['user_id', 'kode'], 'pos_user_kode_unique');
            $table->index(['user_id', 'kategori'], 'pos_user_kategori_index');
        });

        Schema::table('pos_uang_saku', function (Blueprint $table): void {
            $table->dropUnique('pos_user_periode_kode_unique');
            $table->dropIndex('pos_user_periode_kategori_index');
            $table->dropColumn('periode');
        });
    }
};