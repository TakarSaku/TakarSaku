<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendapatan_bulanan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->char('periode', 7);
            $table->decimal('nominal', 15, 2)->unsigned();
            $table->string('catatan', 150)->nullable();

            $table->timestamps();

            // 1 plafon pendapatan per user per bulan (sekaligus menopang FK user_id & query tahunan)
            $table->unique(['user_id', 'periode'], 'pendapatan_user_periode_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendapatan_bulanan');
    }
};