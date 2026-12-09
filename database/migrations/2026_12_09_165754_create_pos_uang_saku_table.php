<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_uang_saku', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('kode', 10);
            $table->string('nama_pos', 80);
            $table->string('kategori', 30);

            $table->decimal('jatah_anggaran', 15, 2)->unsigned();
            $table->decimal('terpakai', 15, 2)->unsigned()->default(0);
            $table->unsignedInteger('frekuensi_transaksi')->default(0);
            $table->json('metode_bayar');

            $table->timestamps();

            // Menjamin kode pos unik per user, bukan global
            $table->unique(['user_id', 'kode'], 'pos_user_kode_unique');

            // Mempercepat filter kategori dan agregasi dashboard per user
            $table->index(['user_id', 'kategori'], 'pos_user_kategori_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_uang_saku');
    }
};