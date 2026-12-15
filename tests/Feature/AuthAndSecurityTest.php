<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('mengarahkan tamu ke halaman login saat mengakses rute terproteksi', function (string $uri): void {
    $this->get($uri)->assertRedirect(route('login'));
})->with([
    'Dashboard' => '/',
    'tambah pos' => '/pos/create',
    'riwayat transaksi' => '/transaksi',
    'export pdf' => '/laporan/pdf',
]);

it('memungkinkan pengguna baru mendaftar dengan password ter-hash dan langsung terautentikasi', function (): void {
    $response = $this->post('/register', [
        'name' => 'Gihan Mahasiswa',
        'email' => 'gihan@takarsaku.test',
        'password' => 'rahasia12345',
        'password_confirmation' => 'rahasia12345',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $user = User::where('email', 'gihan@takarsaku.test')->first();
    expect($user)->not->toBeNull()
        ->and(Hash::check('rahasia12345', $user->password))->toBeTrue();
});

it('mengizinkan login valid, menolak kredensial salah, dan mengakhiri sesi saat logout', function (): void {
    $user = User::factory()->create([
        'email' => 'uji@takarsaku.test',
        'password' => 'password123',
    ]);

    $this->post('/login', [
        'email' => 'uji@takarsaku.test',
        'password' => 'salah-banget',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $this->post('/login', [
        'email' => 'uji@takarsaku.test',
        'password' => 'password123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('menyimpan preferensi tema ke database dan menolak nilai tidak valid', function (): void {
    $user = User::factory()->create(['theme_preference' => 'light']);

    $this->actingAs($user)
        ->patchJson(route('preferences.theme'), ['theme' => 'dark'])
        ->assertOk()
        ->assertJson(['theme' => 'dark']);

    expect($user->fresh()->theme_preference)->toBe('dark');

    $this->actingAs($user)
        ->patchJson(route('preferences.theme'), ['theme' => 'neon-pink'])
        ->assertUnprocessable();
});