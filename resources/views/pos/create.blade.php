@extends('layouts.app')

@section('title', 'Tambah Pos Pengeluaran')

@php
    [$backTahun, $backBulan] = explode('-', $activePeriode ?? now()->format('Y-m'));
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
        <span class="text-neutral-800 dark:text-neutral-200 font-medium">Tambah Pos Baru</span>
    </nav>

    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-neutral-100">
        Tambah Pos Pengeluaran
    </h1>

    @include('pos._form', [
        'action' => route('pos.store'),
        'submitLabel' => 'Simpan Pos Pengeluaran',
    ])
@endsection