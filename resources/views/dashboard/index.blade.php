@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    @php
        $rupiah = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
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

    <h1 class="text-2xl font-bold mb-1">Halo, {{ auth()->user()->name }}</h1>
    <p class="text-gray-500 mb-6">Agen melayani pembeli, keputusan tetap di tanganmu.</p>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl border p-4">
            <p class="text-sm text-gray-500">Pesanan hari ini</p>
            <p class="text-2xl font-bold">{{ $stats['pesanan_hari_ini'] }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4 {{ $stats['menunggu_persetujuan'] > 0 ? 'border-red-300 bg-red-50' : '' }}">
            <p class="text-sm text-gray-500">Menunggu keputusan</p>
            <p class="text-2xl font-bold {{ $stats['menunggu_persetujuan'] > 0 ? 'text-red-600' : '' }}">{{ $stats['menunggu_persetujuan'] }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
            <p class="text-sm text-gray-500">Omzet lunas bulan ini</p>
            <p class="text-2xl font-bold text-green-700">{{ $rupiah($stats['omzet_bulan_ini']) }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
            <p class="text-sm text-gray-500">Jumlah pembeli</p>
            <p class="text-2xl font-bold">{{ $stats['jumlah_pembeli'] }}</p>
        </div>
    </div>

    {{-- Antrian persetujuan --}}
    <h2 class="text-lg font-bold mb-3">Menunggu Keputusan</h2>

    @forelse ($approvals as $approval)
        @php
            $order = $approval->order;
            $isPayment = $approval->action === 'konfirmasi_lunas';
            $check = $approval->payload['check'] ?? [];
            $image = $approval->payload['image'] ?? null;
        @endphp

        <div class="bg-white rounded-xl border {{ $isPayment ? 'border-orange-300' : 'border-yellow-300' }} p-5 mb-4">
            <div class="flex flex-wrap justify-between gap-2 mb-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide {{ $isPayment ? 'text-orange-600' : 'text-yellow-700' }}">
                        {{ $isPayment ? 'Konfirmasi pembayaran' : 'Pesanan baru' }}
                    </p>
                    <p class="font-bold text-lg">{{ $order?->code ?? '-' }}</p>
                    <p class="text-sm text-gray-500">
                        {{ $order?->customer?->name ?? 'Pembeli' }} · {{ $order?->customer?->phone }}
                        · {{ $approval->created_at->diffForHumans() }}
                    </p>
                </div>
            </div>

            @if ($isPayment)
                <div class="grid md:grid-cols-3 gap-4 mb-4">
                    <div>
                        @if ($image)
                            <a href="{{ \Illuminate\Support\Facades\Storage::url($image) }}" target="_blank">
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($image) }}" alt="Bukti transfer"
                                     class="rounded-lg border max-h-56 w-full object-contain bg-gray-50">
                            </a>
                            <p class="text-xs text-gray-500 mt-1">Klik untuk memperbesar</p>
                        @endif
                    </div>
                    <div class="md:col-span-2 text-sm">
                        <table class="w-full">
                            <tr><td class="py-1 text-gray-500 w-40">Tagihan</td><td class="font-bold">{{ $rupiah($check['tagihan'] ?? $order?->total) }}</td></tr>
                            <tr><td class="py-1 text-gray-500">Nominal terbaca</td><td class="font-bold">{{ isset($check['nominal']) ? $rupiah($check['nominal']) : '-' }}</td></tr>
                            <tr><td class="py-1 text-gray-500">Tanggal transfer</td><td>{{ ($check['tanggal'] ?? '') ?: '-' }}</td></tr>
                            <tr><td class="py-1 text-gray-500">Bank / e-wallet</td><td>{{ ($check['bank'] ?? '') ?: '-' }}</td></tr>
                            <tr><td class="py-1 text-gray-500">Penerima</td><td>{{ ($check['penerima'] ?? '') ?: '-' }}</td></tr>
                        </table>

                        @if ($check['cocok'] ?? false)
                            <div class="mt-3 rounded-lg bg-green-50 border border-green-200 text-green-800 px-3 py-2">
                                Nominal sesuai tagihan. Tetap periksa mutasi rekening sebelum konfirmasi.
                            </div>
                        @else
                            <div class="mt-3 rounded-lg bg-red-50 border border-red-200 text-red-800 px-3 py-2">
                                <p class="font-semibold">Perlu dicek</p>
                                <ul class="list-disc list-inside">
                                    @foreach ($check['peringatan'] ?? [] as $warning)
                                        <li>{{ $warning }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            @elseif ($order)
                <ul class="text-sm mb-3 space-y-1">
                    @foreach ($order->items as $item)
                        <li>{{ $item->quantity }} {{ $item->menu?->unit }} {{ $item->menu?->name }}
                            <span class="text-gray-500">({{ $rupiah($item->subtotal) }})</span></li>
                    @endforeach
                </ul>
                <div class="grid md:grid-cols-3 gap-2 text-sm bg-gray-50 rounded-lg p-3 mb-4">
                    <p><span class="text-gray-500">Tanggal:</span> {{ $order->delivery_date->locale('id')->translatedFormat('l, d F Y') }}</p>
                    <p><span class="text-gray-500">Pengiriman:</span> {{ $order->address ?: 'Ambil sendiri' }}</p>
                    <p><span class="text-gray-500">Total:</span> <span class="font-bold">{{ $rupiah($order->total) }}</span>
                        @if ($order->shipping_fee > 0)
                            <span class="text-gray-500">(termasuk ongkir {{ $rupiah($order->shipping_fee) }})</span>
                        @endif
                    </p>
                </div>
            @else
                <p class="text-sm mb-4">{{ $approval->summary }}</p>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('approvals.approve', $approval) }}">
                    @csrf
                    <button class="bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg px-5 py-2">
                        {{ $isPayment ? 'Konfirmasi lunas' : 'Setujui pesanan' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('approvals.reject', $approval) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="alasan" placeholder="Alasan (opsional)"
                           class="rounded-lg border border-gray-300 px-3 py-2 text-sm w-64">
                    <button class="bg-white border border-red-300 text-red-600 hover:bg-red-50 font-semibold rounded-lg px-5 py-2">
                        {{ $isPayment ? 'Tolak bukti' : 'Tolak pesanan' }}
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-xl border p-6 text-center text-gray-500 mb-4">
            Tidak ada yang menunggu keputusan.
        </div>
    @endforelse

    {{-- Aktivitas agen terbaru --}}
    <div class="flex items-center justify-between mt-8 mb-3">
        <h2 class="text-lg font-bold">Aktivitas Agen Terbaru</h2>
        <a href="{{ route('logs.index') }}" class="text-sm text-green-700 hover:underline">Lihat semua</a>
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