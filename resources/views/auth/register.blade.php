@extends('layouts.guest')

@section('title', 'Daftar Akun')

@section('content')
    <div class="text-center mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-neutral-100">
            Buat Akun Baru
        </h1>
        <p class="mt-1.5 text-sm text-neutral-500 dark:text-neutral-400">
            Mulai kelola alokasi uang saku secara mandiri
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-3.5" x-data="{ showPassword: false, showConfirm: false }">
        @csrf

        <div>
            <label for="name" class="sr-only">Nama Lengkap</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                placeholder="Nama Lengkap"
                class="w-full px-4 py-3 rounded-xl text-sm bg-neutral-100 dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 placeholder:text-neutral-400 border @error('name') border-rose-500 @else border-transparent focus:border-forest dark:focus:border-lime-accent @enderror focus:bg-white dark:focus:bg-surface-dark-card focus:outline-none transition"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="sr-only">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autocomplete="email"
                placeholder="Email"
                class="w-full px-4 py-3 rounded-xl text-sm bg-neutral-100 dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 placeholder:text-neutral-400 border @error('email') border-rose-500 @else border-transparent focus:border-forest dark:focus:border-lime-accent @enderror focus:bg-white dark:focus:bg-surface-dark-card focus:outline-none transition"
            >
            @error('email')
                <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="sr-only">Kata Sandi</label>
            <div class="relative">
                <input
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="new-password"
                    placeholder="Password (minimal 8 karakter)"
                    class="w-full pl-4 pr-11 py-3 rounded-xl text-sm bg-neutral-100 dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 placeholder:text-neutral-400 border @error('password') border-rose-500 @else border-transparent focus:border-forest dark:focus:border-lime-accent @enderror focus:bg-white dark:focus:bg-surface-dark-card focus:outline-none transition"
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 cursor-pointer"
                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                >
                    <svg x-show="!showPassword" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg x-show="showPassword" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                        <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                        <line x1="2" x2="22" y1="2" y2="22" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="sr-only">Konfirmasi Kata Sandi</label>
            <div class="relative">
                <input
                    id="password_confirmation"
                    :type="showConfirm ? 'text' : 'password'"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Konfirmasi Password"
                    class="w-full pl-4 pr-11 py-3 rounded-xl text-sm bg-neutral-100 dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 placeholder:text-neutral-400 border border-transparent focus:border-forest dark:focus:border-lime-accent focus:bg-white dark:focus:bg-surface-dark-card focus:outline-none transition"
                >
                <button
                    type="button"
                    @click="showConfirm = !showConfirm"
                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 cursor-pointer"
                    :aria-label="showConfirm ? 'Sembunyikan konfirmasi password' : 'Tampilkan konfirmasi password'"
                >
                    <svg x-show="!showConfirm" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg x-show="showConfirm" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                        <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                        <line x1="2" x2="22" y1="2" y2="22" />
                    </svg>
                </button>
            </div>
        </div>

        <button
            type="submit"
            class="w-full mt-1 py-3 px-4 rounded-xl text-sm font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
        >
            Daftar
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-neutral-500 dark:text-neutral-400">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-forest dark:text-lime-accent hover:underline">
            Masuk di sini
        </a>
    </p>
@endsection