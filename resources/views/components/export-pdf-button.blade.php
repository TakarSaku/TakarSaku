@props([
    'params' => [],
])

@php
    $cleanParams = array_filter(
        $params,
        static fn ($value): bool => $value !== null && $value !== ''
    );
    $downloadUrl = route('laporan.pdf', [...$cleanParams, 'mode' => 'download']);
    $streamUrl = route('laporan.pdf', [...$cleanParams, 'mode' => 'stream']);
@endphp

<div
    x-data="{ open: false }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="relative inline-block text-left"
>
    <button
        type="button"
        @click="open = !open"
        :aria-expanded="open.toString()"
        aria-haspopup="menu"
        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-700 text-neutral-800 dark:text-neutral-200 hover:border-forest dark:hover:border-lime-accent hover:text-forest dark:hover:text-lime-accent transition cursor-pointer"
    >
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z" />
            <polyline points="14 2 14 8 20 8" />
            <path d="M12 18v-6" />
            <path d="m9 15 3 3 3-3" />
        </svg>
        <span>Export PDF</span>
        <svg class="w-3 h-3 opacity-60 transition-transform duration-150" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6" />
        </svg>
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        role="menu"
        class="absolute right-0 mt-2 w-48 origin-top-right rounded-xl bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800 shadow-lg p-1.5 z-40"
    >
        <a
            href="{{ $downloadUrl }}"
            @click="open = false"
            role="menuitem"
            class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-neutral-800 dark:text-neutral-200 hover:bg-surface-light dark:hover:bg-white/5 transition"
        >
            <svg class="w-3.5 h-3.5 text-forest dark:text-lime-accent shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" x2="12" y1="15" y2="3" />
            </svg>
            <span>Unduh File PDF</span>
        </a>
        <a
            href="{{ $streamUrl }}"
            target="_blank"
            rel="noopener"
            @click="open = false"
            role="menuitem"
            class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-neutral-800 dark:text-neutral-200 hover:bg-surface-light dark:hover:bg-white/5 transition"
        >
            <svg class="w-3.5 h-3.5 text-neutral-500 dark:text-neutral-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
            <span>Pratinjau di Tab Baru</span>
        </a>
    </div>
</div>