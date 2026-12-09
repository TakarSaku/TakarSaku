@props([
    'variant' => 'default', // 'default' | 'on-forest'
    'size' => 'md',         // 'sm' | 'md' | 'lg'
    'showText' => true,
])

@php
    $iconSizes = match ($size) {
        'sm' => 'w-8 h-8',
        'lg' => 'w-11 h-11',
        default => 'w-9 h-9',
    };

    $svgSizes = match ($size) {
        'sm' => 'w-4 h-4',
        'lg' => 'w-6 h-6',
        default => 'w-5 h-5',
    };

    $textSizes = match ($size) {
        'sm' => 'text-base',
        'lg' => 'text-2xl',
        default => 'text-lg',
    };

    $circleClass = $variant === 'on-forest'
        ? 'bg-[#0B2615] ring-1 ring-white/15'
        : 'bg-forest';

    $takarClass = $variant === 'on-forest'
        ? 'text-white'
        : 'text-neutral-900 dark:text-white';

    $sakuClass = $variant === 'on-forest'
        ? 'text-lime-accent'
        : 'text-forest dark:text-lime-accent';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <span class="{{ $iconSizes }} shrink-0 rounded-full {{ $circleClass }} flex items-center justify-center">
        <svg class="{{ $svgSizes }} text-lime-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 7V5.5A1.5 1.5 0 0 0 17.5 4H6.5A2.5 2.5 0 0 0 4 6.5V17.5A2.5 2.5 0 0 0 6.5 20H18.5A1.5 1.5 0 0 0 20 18.5V16" />
            <path d="M4 6.5A2.5 2.5 0 0 0 6.5 9H19.5A1.5 1.5 0 0 1 21 10.5V11" />
            <rect x="15.5" y="11" width="5.5" height="4.5" rx="1.25" />
            <circle cx="18" cy="13.25" r="0.6" fill="currentColor" stroke="none" />
        </svg>
    </span>

    @if ($showText)
        <span class="{{ $textSizes }} font-bold tracking-tight leading-none whitespace-nowrap">
            <span class="{{ $takarClass }}">Takar</span><span class="{{ $sakuClass }}">Saku</span>
        </span>
    @endif
</span>