<!DOCTYPE html>
<html lang="id" class="{{ ($currentTheme ?? 'light') === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — TakarSaku</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-neutral-900 dark:bg-surface-dark dark:text-neutral-100 font-sans antialiased transition-colors duration-200">
    <div
        x-data="{
            dark: {{ ($currentTheme ?? 'light') === 'dark' ? 'true' : 'false' }},
            async toggleTheme() {
                const prev = this.dark;
                this.dark = !this.dark;
                document.documentElement.classList.toggle('dark', this.dark);

                try {
                    const res = await fetch('{{ route('preferences.theme') }}', {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({ theme: this.dark ? 'dark' : 'light' })
                    });
                    if (!res.ok) throw new Error();
                } catch {
                    this.dark = prev;
                    document.documentElement.classList.toggle('dark', this.dark);
                }
            }
        }"
        class="min-h-screen grid grid-cols-1 lg:grid-cols-2"
    >
        {{-- Panel Kiri: Editorial Deep Forest + Ilustrasi Kartu Minimalis --}}
        <section class="hidden lg:flex p-4 xl:p-6">
            <div class="relative w-full rounded-3xl bg-forest text-white overflow-hidden p-10 xl:p-14 flex flex-col justify-between">
                {{-- Cahaya Kedalaman Sangat Halus --}}
                <div
                    class="pointer-events-none absolute -top-24 right-0 w-96 h-96 rounded-full opacity-20"
                    style="background: radial-gradient(circle, #357A4A 0%, transparent 70%);"
                    aria-hidden="true"
                ></div>

                {{-- Headline Editorial --}}
                <div class="relative z-10 max-w-md pt-6">
                    <h1 class="text-4xl xl:text-[2.75rem] font-extrabold tracking-tight leading-[1.12] text-white">
                        Kelola uang saku<br>
                        lebih terarah<br>
                        <span class="relative inline-block">
                            setiap bulan.
                            <svg class="absolute -bottom-2.5 left-0 w-full h-3 text-lime-accent" viewBox="0 0 220 14" fill="none" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M2 10.5C68 3.5 152 2.5 218 8.5" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" />
                            </svg>
                        </span>
                    </h1>

                    <p class="mt-7 text-sm xl:text-[15px] leading-relaxed text-white/75 max-w-sm">
                        Catat aktivitas harian dan jaga ritme finansialmu dalam satu ruang kerja yang ringkas.
                    </p>
                </div>

                {{-- Ilustrasi Vektor Kartu Geometris Minimalis --}}
                <div class="relative z-10 h-60 xl:h-68 -mb-10 -mx-4 flex items-end justify-center select-none" aria-hidden="true">
                    <div class="relative w-full max-w-md h-full">
                        {{-- Lingkaran Aksen Latar --}}
                        <div class="absolute right-4 -bottom-10 w-56 h-56 rounded-full bg-lime-accent/10"></div>
                        <div class="absolute right-8 -bottom-16 w-44 h-44 rounded-full border border-lime-accent/30"></div>

                        {{-- Kartu Belakang (Miring Halus) --}}
                        <div class="absolute left-6 bottom-12 w-60 h-38 rounded-2xl border border-white/15 bg-white/[0.04] -rotate-6"></div>

                        {{-- Kartu Depan Utama --}}
                        <div class="absolute left-16 bottom-0 w-68 h-44 rounded-2xl border border-white/20 bg-white/[0.07] backdrop-blur-[2px] p-5 flex flex-col justify-between shadow-lg">
                            <div class="flex items-center justify-between">
                                <span class="w-10 h-7 rounded-md bg-lime-accent"></span>
                                <span class="flex items-center">
                                    <span class="w-5 h-5 rounded-full bg-lime-accent/70"></span>
                                    <span class="w-5 h-5 -ml-2 rounded-full bg-white/25"></span>
                                </span>
                            </div>

                            <div class="flex items-end justify-between">
                                <div class="space-y-2">
                                    <div class="w-28 h-2 rounded-full bg-white/30"></div>
                                    <div class="w-16 h-1.5 rounded-full bg-white/15"></div>
                                </div>
                                <div class="w-14 h-5 rounded-md bg-lime-accent/30"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Panel Kanan: Form Terpusat Bersih --}}
        <section class="relative flex flex-col justify-between px-6 py-8 sm:px-10">
            {{-- Tombol Toggle Tema Minimalis di Pojok Kanan Atas --}}
            <div class="flex justify-end">
                <button
                    type="button"
                    @click="toggleTheme()"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium text-neutral-600 dark:text-neutral-400 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition cursor-pointer"
                    :aria-label="dark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'"
                >
                    <svg x-show="dark" x-cloak class="w-4 h-4 text-lime-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2" /><path d="M12 20v2" />
                        <path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" />
                        <path d="M2 12h2" /><path d="M20 12h2" />
                        <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
                    </svg>
                    <svg x-show="!dark" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                    </svg>
                    <span x-text="dark ? 'Mode Terang' : 'Mode Gelap'"></span>
                </button>
            </div>

            {{-- Kotak Form Utama --}}
            <main class="w-full max-w-[360px] mx-auto my-auto py-8">
                <div class="flex justify-center mb-6">
                    <a href="{{ route('login') }}">
                        <x-brand-logo size="md" />
                    </a>
                </div>

                @yield('content')
            </main>

            <footer class="text-center text-xs text-neutral-400 dark:text-neutral-500">
                TakarSaku &bull; Pengelolaan Uang Saku Bulanan
            </footer>
        </section>
    </div>
</body>
</html>