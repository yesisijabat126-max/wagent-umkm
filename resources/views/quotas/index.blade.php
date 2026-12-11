@extends('layouts.app')

@section('title', 'Kuota')

@section('content')
    <div class="mb-6">
        <h1 class="text-3xl font-bold">Kuota harian</h1>
        <p class="mt-1 max-w-2xl text-sm text-kayu-muda">
            Batas pesanan per hari untuk 30 hari ke depan. Agen memeriksa angka ini sebelum menawarkan tanggal ke pembeli.
            Isi <span class="font-semibold text-kayu-tua">0</span> untuk menutup toko pada hari tertentu.
        </p>
    </div>

    @if ($missing > 0)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-krem-tua p-5">
            <div>
                <p class="font-display text-lg font-semibold">{{ $missing }} hari belum punya kuota</p>
                <p class="text-sm text-kayu">Buat sekaligus dengan kapasitas yang sama, lalu ubah per hari bila perlu.</p>
            </div>
            <form method="POST" action="{{ route('quotas.generate') }}" class="flex items-center gap-2">
                @csrf
                <label for="generate-capacity" class="sr-only">Kapasitas per hari</label>
                <input id="generate-capacity" type="number" name="capacity" min="1" max="1000" value="30"
                       class="w-24 rounded-xl border border-garis bg-white px-3 py-2.5 text-sm focus:border-kunyit focus:outline-none focus:ring-2 focus:ring-kunyit/40">
                <button type="submit" class="rounded-xl bg-daun px-5 py-2.5 text-sm font-bold text-white hover:bg-daun-tua">
                    Buat kuota
                </button>
            </form>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($days as $day)
            @php
                $date = $day['date'];
                $capacity = $day['capacity'];
                $used = $day['used'];
                $hasQuota = $day['quota'] !== null;
                $closed = $hasQuota && $capacity === 0;
                $full = $hasQuota && $capacity > 0 && $used >= $capacity;
                $remaining = $hasQuota ? max(0, $capacity - $used) : 0;
                $percent = ($hasQuota && $capacity > 0) ? min(100, (int) round($used / $capacity * 100)) : 0;

                if ($date->isToday()) {
                    $dayName = 'Hari ini';
                } elseif ($date->isTomorrow()) {
                    $dayName = 'Besok';
                } else {
                    $dayName = $date->locale('id')->translatedFormat('l');
                }
            @endphp

            <div class="rounded-3xl border border-garis bg-white p-5 {{ $closed ? 'bg-gray-50' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-kayu-muda">{{ $dayName }}</p>
                        <p class="font-display text-2xl font-semibold">{{ $date->locale('id')->translatedFormat('j F') }}</p>
                    </div>

                    @if (! $hasQuota)
                        <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-700">Belum diatur</span>
                    @elseif ($closed)
                        <span class="rounded-full bg-gray-200 px-3 py-1 text-xs font-bold text-kayu">Tutup</span>
                    @elseif ($full)
                        <span class="rounded-full bg-kunyit-muda px-3 py-1 text-xs font-bold text-kunyit-tua">Penuh</span>
                    @else
                        <span class="rounded-full bg-daun-muda px-3 py-1 text-xs font-bold text-daun-tua">Sisa {{ $remaining }}</span>
                    @endif
                </div>

                @if ($hasQuota && ! $closed)
                    <div class="mt-4">
                        <div class="h-2.5 overflow-hidden rounded-full bg-krem-tua">
                            <div class="h-full rounded-full {{ $full ? 'bg-kunyit' : 'bg-daun' }}" style="width: {{ $percent }}%"></div>
                        </div>
                        <p class="mt-1.5 text-xs text-kayu-muda">Terisi {{ $used }} dari {{ $capacity }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('quotas.update', $date->toDateString()) }}" class="mt-4 flex items-center gap-2">
                    @csrf
                    @method('PUT')
                    <label for="capacity-{{ $date->toDateString() }}" class="sr-only">Kapasitas {{ $date->toDateString() }}</label>
                    <input id="capacity-{{ $date->toDateString() }}" type="number" name="capacity" min="0" max="1000"
                           value="{{ $capacity ?? '' }}" placeholder="Kapasitas"
                           class="w-28 rounded-xl border border-garis bg-krem px-3 py-2 text-sm focus:border-kunyit focus:outline-none focus:ring-2 focus:ring-kunyit/40">
                    <button type="submit" class="rounded-xl bg-kayu-tua px-4 py-2 text-sm font-bold text-krem hover:bg-kayu">
                        Simpan
                    </button>
                </form>
            </div>
        @endforeach
    </div>
@endsection