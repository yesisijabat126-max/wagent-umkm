@extends('layouts.app')

@section('title', 'Pesanan')

@section('content')
    @php
        $rupiah = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
        $statuses = [
            'menunggu_persetujuan' => 'bg-yellow-100 text-yellow-800',
            'menunggu_pembayaran' => 'bg-blue-100 text-blue-800',
            'lunas' => 'bg-green-100 text-green-800',
            'diproduksi' => 'bg-purple-100 text-purple-800',
            'selesai' => 'bg-gray-200 text-gray-800',
            'ditolak' => 'bg-red-100 text-red-800',
            'dibatalkan' => 'bg-red-100 text-red-800',
        ];
    @endphp

    <h1 class="text-2xl font-bold mb-4">📦 Pesanan</h1>

    {{-- Filter status --}}
    <div class="flex flex-wrap gap-2 mb-6 text-sm">
        <a href="{{ route('orders.index') }}"
           class="rounded-full px-3 py-1 border {{ ! $status ? 'bg-green-600 text-white border-green-600' : 'bg-white' }}">Semua</a>
        @foreach ($statuses as $key => $color)
            <a href="{{ route('orders.index', ['status' => $key]) }}"
               class="rounded-full px-3 py-1 border {{ $status === $key ? 'bg-green-600 text-white border-green-600' : 'bg-white' }}">
                {{ \App\Services\AgentTools::statusLabel($key) }}
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-xl border overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-gray-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Pembeli</th>
                    <th class="px-4 py-3">Isi pesanan</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $order->code }}</td>
                        <td class="px-4 py-3">
                            {{ $order->customer?->name ?? '-' }}
                            <div class="text-xs text-gray-500">{{ $order->customer?->phone }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @foreach ($order->items as $item)
                                <div>{{ $item->quantity }} {{ $item->menu?->unit }} {{ $item->menu?->name }}</div>
                            @endforeach
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ $order->delivery_date->format('d-m-Y') }}
                            <div class="text-xs text-gray-500">{{ $order->address ? 'Diantar' : 'Ambil sendiri' }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap font-semibold">{{ $rupiah($order->total) }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $statuses[$order->status] ?? 'bg-gray-100' }}">
                                {{ \App\Services\AgentTools::statusLabel($order->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada pesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
@endsection