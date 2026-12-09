@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    @php
        $rupiah = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
        $logColors = [
            'pesan_masuk' => 'bg-blue-100 text-blue-800',
            'tool_call' => 'bg-purple-100 text-purple-800',
            'tool_result' => 'bg-indigo-100 text-indigo-800',
            'balasan' => 'bg-green-100 text-green-800',
            'persetujuan' => 'bg-yellow-100 text-yellow-800',
            'notifikasi' => 'bg-teal-100 text-teal-800',
            'eskalasi' => 'bg-red-100 text-red-800',
        ];
    @endphp

    <h1 class="text-2xl font-bold mb-1">Halo, {{ auth()->user()->name }} 👋</h1>
    <p class="text-gray-500 mb-6">Agen AI melayani pembeli, kamu yang memutuskan.</p>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl border p-4">
            <p class="text-sm text-gray-500">Pesanan hari ini</p>
            <p class="text-2xl font-bold">{{ $stats['pesanan_hari_ini'] }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4 {{ $stats['menunggu_persetujuan'] > 0 ? 'border-red-300 bg-red-50' : '' }}">
            <p class="text-sm text-gray-500">Menunggu persetujuan</p>
            <p class="text-2xl font-bold {{ $stats['menunggu_persetujuan'] > 0 ? 'text-red-600' : '' }}">{{ $stats['menunggu_persetujuan'] }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
            <p class="text-sm text-gray-500">Omzet bulan ini</p>
            <p class="text-2xl font-bold text-green-700">{{ $rupiah($stats['omzet_bulan_ini']) }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
            <p class="text-sm text-gray-500">Jumlah pembeli</p>
            <p class="text-2xl font-bold">{{ $stats['jumlah_pembeli'] }}</p>
        </div>
    </div>

    {{-- Antrian persetujuan (HUMAN-IN-THE-LOOP) --}}
    <h2 class="text-lg font-bold mb-3">⏸ Antrian Persetujuan</h2>

    @forelse ($approvals as $approval)
        @php($order = $approval->order)
        <div class="bg-white rounded-xl border border-yellow-300 p-5 mb-4">
            <div class="flex flex-wrap justify-between gap-2 mb-3">
                <div>
                    <p class="font-bold text-lg">{{ $order?->code ?? 'Tanpa pesanan' }}</p>
                    <p class="text-sm text-gray-500">
                        {{ $order?->customer?->name ?? 'Pembeli' }} · {{ $order?->customer?->phone }}
                        · dibuat agen {{ $approval->created_at->diffForHumans() }}
                    </p>
                </div>
                <span class="self-start bg-yellow-100 text-yellow-800 text-xs font-semibold rounded-full px-3 py-1">Menunggu keputusanmu</span>
            </div>

            @if ($order)
                <ul class="text-sm mb-3 space-y-1">
                    @foreach ($order->items as $item)
                        <li>• {{ $item->quantity }} {{ $item->menu?->unit }} {{ $item->menu?->name }}
                            <span class="text-gray-500">({{ $rupiah($item->subtotal) }})</span></li>
                    @endforeach
                </ul>
                <div class="grid md:grid-cols-3 gap-2 text-sm bg-gray-50 rounded-lg p-3 mb-4">
                    <p>📅 {{ $order->delivery_date->locale('id')->translatedFormat('l, d F Y') }}</p>
                    <p>📍 {{ $order->address ?: 'Ambil sendiri' }}</p>
                    <p>💰 <span class="font-bold">{{ $rupiah($order->total) }}</span>
                        @if ($order->shipping_fee > 0)
                            <span class="text-gray-500">(ongkir {{ $rupiah($order->shipping_fee) }})</span>
                        @endif
                    </p>
                </div>
            @else
                <p class="text-sm mb-4">{{ $approval->summary }}</p>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('approvals.approve', $approval) }}">
                    @csrf
                    <button class="bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg px-5 py-2">✅ Setujui</button>
                </form>
                <form method="POST" action="{{ route('approvals.reject', $approval) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="alasan" placeholder="Alasan menolak (opsional)"
                           class="rounded-lg border border-gray-300 px-3 py-2 text-sm w-64">
                    <button class="bg-white border border-red-300 text-red-600 hover:bg-red-50 font-semibold rounded-lg px-5 py-2">❌ Tolak</button>
                </form>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-xl border p-6 text-center text-gray-500 mb-4">
            🎉 Tidak ada yang menunggu. Agen sedang melayani pembeli.
        </div>
    @endforelse

    {{-- Aktivitas agen terbaru --}}
    <div class="flex items-center justify-between mt-8 mb-3">
        <h2 class="text-lg font-bold">🤖 Aktivitas Agen Terbaru</h2>
        <a href="{{ route('logs.index') }}" class="text-sm text-green-700 hover:underline">Lihat semua →</a>
    </div>
    <div class="bg-white rounded-xl border divide-y">
        @forelse ($logs as $log)
            <div class="px-4 py-3 flex flex-wrap items-start gap-3 text-sm">
                <span class="text-gray-400 w-14">{{ $log->created_at->format('H:i') }}</span>
                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $logColors[$log->type] ?? 'bg-gray-100 text-gray-700' }}">{{ $log->type }}</span>
                @if ($log->tool_name)
                    <code class="text-purple-700">{{ $log->tool_name }}()</code>
                @endif
                <span class="text-gray-600 flex-1">{{ \Illuminate\Support\Str::limit($log->message ?? '', 120) }}</span>
            </div>
        @empty
            <p class="px-4 py-6 text-center text-gray-500">Belum ada aktivitas.</p>
        @endforelse
    </div>
@endsection