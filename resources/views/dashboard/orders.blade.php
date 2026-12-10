@extends('layouts.app')

@section('title', 'Pesanan')

@section('content')
    @php($rupiah = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.'))

    <h1 class="text-2xl font-bold mb-4">Pesanan</h1>

    {{-- Filter status --}}
    <div class="flex flex-wrap gap-2 mb-6 text-sm">
        <a href="{{ route('orders.index') }}"
           class="rounded-full px-3 py-1 border {{ ! $status ? 'bg-green-600 text-white border-green-600' : 'bg-white' }}">Semua</a>
        @foreach (\App\Support\OrderStatus::LABELS as $key => $label)
            <a href="{{ route('orders.index', ['status' => $key]) }}"
               class="rounded-full px-3 py-1 border {{ $status === $key ? 'bg-green-600 text-white border-green-600' : 'bg-white' }}">{{ $label }}</a>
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
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($orders as $order)
                    @php($next = \App\Support\OrderStatus::NEXT[$order->status] ?? null)
                    <tr class="align-top">
                        <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $order->code }}</td>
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
                            <span class="rounded-full px-2 py-1 text-xs font-semibold whitespace-nowrap {{ \App\Support\OrderStatus::color($order->status) }}">
                                {{ \App\Support\OrderStatus::label($order->status) }}
                            </span>
                            @if ($order->payment_proof)
                                <div class="mt-1">
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($order->payment_proof) }}" target="_blank"
                                       class="text-xs text-green-700 hover:underline">Lihat bukti transfer</a>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($next)
                                <form method="POST" action="{{ route('orders.status', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="rounded-lg bg-green-600 hover:bg-green-700 text-white px-3 py-1 whitespace-nowrap">{{ $next[1] }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">Belum ada pesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
@endsection