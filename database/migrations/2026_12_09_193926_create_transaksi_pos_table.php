<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_pos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('pos_uang_saku_id')
                ->constrained('pos_uang_saku')
                ->cascadeOnDelete();

            $table->date('tanggal');
            $table->decimal('nominal', 15, 2)->unsigned();
            $table->string('metode_bayar', 30);
            $table->string('catatan', 150)->nullable();

            $table->timestamps();

            $table->index(['user_id', 'tanggal'], 'trx_user_tanggal_index');
            $table->index(['pos_uang_saku_id', 'tanggal'], 'trx_pos_tanggal_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_pos');
    }
};