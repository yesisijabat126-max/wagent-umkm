@extends('layouts.app')

@section('title', 'Jadwal Produksi')

@section('content')
    @php($dateLabel = $date->locale('id')->translatedFormat('l, d F Y'))

    <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold">Jadwal Produksi</h1>
            <p class="text-gray-500">{{ $dateLabel }}</p>
        </div>
        <div class="flex items-center gap-2 print:hidden">
            <form method="GET" action="{{ route('production.index') }}" class="flex items-center gap-2">
                <input type="date" name="date" value="{{ $date->toDateString() }}"
                       class="rounded-lg border border-gray-300 px-3 py-2 text-sm" onchange="this.form.submit()">
            </form>
            <button onclick="window.print()" class="rounded-lg border px-4 py-2 text-sm hover:bg-gray-50">Cetak</button>
        </div>
    </div>

    {{-- Tujuh hari ke depan --}}
    <div class="grid grid-cols-7 gap-2 mb-8 print:hidden">
        @foreach ($week as $day)
            @php($active = $day['date']->isSameDay($date))
            <a href="{{ route('production.index', ['date' => $day['date']->toDateString()]) }}"
               class="rounded-xl border p-3 text-center {{ $active ? 'bg-green-600 text-white border-green-600' : 'bg-white hover:border-green-400' }}">
                <p class="text-xs {{ $active ? 'text-green-100' : 'text-gray-500' }}">{{ $day['date']->locale('id')->translatedFormat('D') }}</p>
                <p class="text-lg font-bold">{{ $day['date']->format('d') }}</p>
                <p class="text-xs {{ $active ? 'text-green-100' : 'text-gray-500' }}">{{ $day['items'] }} item</p>
            </a>
        @endforeach
    </div>

    <div class="grid md:grid-cols-3 gap-6">
        {{-- Daftar yang harus dibuat --}}
        <div class="bg-white rounded-xl border p-5 h-fit">
            <h2 class="font-bold mb-3">Yang harus dibuat</h2>
            @forelse ($summary as $row)
                <div class="flex justify-between py-2 border-b last:border-0">
                    <span>{{ $row['name'] }}</span>
                    <span class="font-bold">{{ $row['quantity'] }} {{ $row['unit'] }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">Belum ada pesanan lunas untuk tanggal ini.</p>
            @endforelse

            @if ($unpaid->isNotEmpty())
                <div class="mt-4 rounded-lg bg-blue-50 border border-blue-200 text-blue-900 text-sm px-3 py-2">
                    <p class="font-semibold">{{ $unpaid->count() }} pesanan belum lunas</p>
                    <p>Belum masuk daftar di atas:</p>
                    <ul class="list-disc list-inside">
                        @foreach ($unpaid as $order)
                            <li>{{ $order->code }} ({{ $order->customer?->name ?? '-' }})</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Rincian per pesanan --}}
        <div class="md:col-span-2 space-y-3">
            <h2 class="font-bold">Pesanan ({{ $orders->count() }})</h2>

            @forelse ($orders as $order)
                @php($next = \App\Support\OrderStatus::NEXT[$order->status] ?? null)
                <div class="bg-white rounded-xl border p-4 break-inside-avoid">
                    <div class="flex flex-wrap justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $order->code }} · {{ $order->customer?->name ?? '-' }}</p>
                            <p class="text-sm text-gray-500">{{ $order->customer?->phone }}</p>
                        </div>
                        <span class="self-start rounded-full px-2 py-1 text-xs font-semibold {{ \App\Support\OrderStatus::color($order->status) }}">
                            {{ \App\Support\OrderStatus::label($order->status) }}
                        </span>
                    </div>

                    <ul class="text-sm mt-2">
                        @foreach ($order->items as $item)
                            <li>{{ $item->quantity }} {{ $item->menu?->unit }} {{ $item->menu?->name }}</li>
                        @endforeach
                    </ul>

                    <div class="flex flex-wrap items-center justify-between gap-2 mt-3 text-sm">
                        <p class="text-gray-600">
                            {{ $order->address ? 'Antar ke: ' . $order->address : 'Ambil sendiri' }}
                            @if ($order->notes)
                                <span class="block text-gray-500">Catatan: {{ $order->notes }}</span>
                            @endif
                        </p>
                        @if ($next)
                            <form method="POST" action="{{ route('orders.status', $order) }}" class="print:hidden">
                                @csrf
                                @method('PATCH')
                                <button class="rounded-lg bg-green-600 hover:bg-green-700 text-white px-3 py-1">{{ $next[1] }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border p-6 text-center text-gray-500">Tidak ada pesanan untuk tanggal ini.</div>
            @endforelse
        </div>
    </div>
@endsection