@extends('layouts.app')

@section('title', 'Ubah ' . $pos->kode)

@php
    [$backTahun, $backBulan] = explode('-', $pos->periode);
@endphp

@section('content')
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400">
        <a href="{{ route('dashboard', ['tab' => 'ringkasan', 'tahun' => $backTahun, 'bulan' => $backBulan]) }}" class="hover:text-forest dark:hover:text-lime-accent transition">
            Dashboard
        </a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('dashboard', ['tab' => 'rincian', 'tahun' => $backTahun, 'bulan' => $backBulan]) }}" class="hover:text-forest dark:hover:text-lime-accent transition">
            Rincian Alokasi
        </a>
        <span aria-hidden="true">/</span>
        <span class="text-neutral-800 dark:text-neutral-200 font-medium">Ubah {{ $pos->kode }}</span>
    </nav>

    <div class="mt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-neutral-100">
            Ubah Pos Pengeluaran
        </h1>

        <button
            type="button"
            @click="$dispatch('open-delete-modal', { url: @js(route('pos.destroy', $pos->id)), label: @js($pos->kode . ' — ' . $pos->nama_pos) })"
            class="self-start sm:self-auto px-3.5 py-2 rounded-xl text-xs font-semibold border border-rose-500/35 text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 transition cursor-pointer"
        >
            Hapus Pos Ini
        </button>
    </div>

    @include('pos._form', [
        'action' => route('pos.update', $pos->id),
        'submitLabel' => 'Perbarui Pos Pengeluaran',
        'pos' => $pos,
    ])
@endsection