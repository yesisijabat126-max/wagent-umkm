@extends('layouts.app')

@section('title', 'Menu')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Daftar menu</h1>
            <p class="mt-0.5 text-sm text-kayu-muda">
                {{ $menus->where('is_available', true)->count() }} aktif dari {{ $menus->count() }} menu.
                Agen hanya menawarkan menu yang aktif.
            </p>
        </div>
        <a href="{{ route('menus.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-daun px-4 py-2.5 text-sm font-bold text-white hover:bg-daun-tua">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah menu
        </a>
    </div>

    @if ($menus->isEmpty())
        <div class="rounded-xl bg-white p-10 text-center shadow-sm">
            <p class="text-lg font-bold">Belum ada menu</p>
            <p class="mt-1 text-sm text-kayu-muda">Tambahkan menu pertama supaya agen bisa mulai menerima pesanan.</p>
        </div>
    @else
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl bg-white p-3 shadow-sm">
            <div class="relative min-w-[220px] flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-kayu-muda" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <label for="menu-search" class="sr-only">Cari menu</label>
                <input id="menu-search" type="search" placeholder="Cari menu"
                       class="w-full rounded-lg border border-garis py-2.5 pl-10 pr-4 text-sm focus:border-daun focus:outline-none focus:ring-2 focus:ring-daun/30">
            </div>
            <div class="flex gap-2" role="group" aria-label="Saring status menu">
                <button type="button" data-filter="all" aria-pressed="true"
                        class="filter-chip rounded-full border border-daun bg-daun-muda px-4 py-2 text-sm font-semibold text-daun">Semua</button>
                <button type="button" data-filter="aktif" aria-pressed="false"
                        class="filter-chip rounded-full border border-garis bg-white px-4 py-2 text-sm font-semibold text-kayu">Aktif</button>
                <button type="button" data-filter="nonaktif" aria-pressed="false"
                        class="filter-chip rounded-full border border-garis bg-white px-4 py-2 text-sm font-semibold text-kayu">Nonaktif</button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($menus as $menu)
                @php
                    $wasOrdered = in_array($menu->id, $orderedIds);
                    $sold = (int) ($soldCounts[$menu->id] ?? 0);
                    $imageUrl = $menu->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($menu->image) : null;
                @endphp

                <div class="menu-card flex flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-garis transition hover:shadow-md"
                     data-name="{{ \Illuminate\Support\Str::lower($menu->name) }}"
                     data-status="{{ $menu->is_available ? 'aktif' : 'nonaktif' }}">
                    <a href="{{ route('menus.edit', $menu) }}" class="relative block aspect-square bg-krem-tua">
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="Foto {{ $menu->name }}" loading="lazy"
                                 class="h-full w-full object-cover {{ $menu->is_available ? '' : 'grayscale' }}">
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-kayu-muda">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="M21 16l-5-5-8 8"/></svg>
                                <span class="text-xs">Belum ada foto</span>
                            </div>
                        @endif

                        @unless ($menu->is_available)
                            <span class="absolute left-2 top-2 rounded bg-kayu-tua/80 px-2 py-1 text-[11px] font-bold text-white">Nonaktif</span>
                        @endunless
                    </a>

                    <div class="flex flex-1 flex-col p-3">
                        <a href="{{ route('menus.edit', $menu) }}" class="line-clamp-2 text-sm leading-snug text-kayu-tua hover:text-daun">
                            {{ $menu->name }}
                        </a>
                        <p class="mt-1 text-base font-extrabold">Rp{{ number_format($menu->price, 0, ',', '.') }}</p>
                        <p class="text-xs text-kayu-muda">per {{ $menu->unit }}</p>
                        <p class="mt-1.5 text-xs text-kayu-muda">
                            {{ $sold > 0 ? 'Terjual ' . $sold : 'Belum ada penjualan' }}
                        </p>

                        <div class="mt-auto pt-3">
                            <div class="flex items-center gap-1.5 border-t border-garis pt-3">
                                <a href="{{ route('menus.edit', $menu) }}"
                                   class="flex-1 rounded-lg border border-daun px-2 py-1.5 text-center text-xs font-bold text-daun hover:bg-daun-muda">
                                    Ubah
                                </a>

                                <form method="POST" action="{{ route('menus.toggle', $menu) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="w-full rounded-lg border border-garis px-2 py-1.5 text-xs font-bold text-kayu hover:bg-krem">
                                        {{ $menu->is_available ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                @unless ($wasOrdered)
                                    <form method="POST" action="{{ route('menus.destroy', $menu) }}"
                                          onsubmit="return confirm('Hapus menu {{ addslashes($menu->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg p-1.5 text-red-600 hover:bg-red-50" aria-label="Hapus {{ $menu->name }}">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg>
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <p id="menu-empty" class="hidden rounded-xl bg-white p-8 text-center text-sm text-kayu-muda shadow-sm">
            Tidak ada menu yang cocok dengan pencarian.
        </p>

        @push('scripts')
            <script>
                (function () {
                    const search = document.getElementById('menu-search');
                    const chips = document.querySelectorAll('.filter-chip');
                    const cards = document.querySelectorAll('.menu-card');
                    const empty = document.getElementById('menu-empty');
                    const activeClass = 'filter-chip rounded-full border border-daun bg-daun-muda px-4 py-2 text-sm font-semibold text-daun';
                    const idleClass = 'filter-chip rounded-full border border-garis bg-white px-4 py-2 text-sm font-semibold text-kayu';
                    let status = 'all';

                    function apply() {
                        const query = search.value.trim().toLowerCase();
                        let shown = 0;

                        cards.forEach(function (card) {
                            const matches = card.dataset.name.includes(query)
                                && (status === 'all' || card.dataset.status === status);
                            card.classList.toggle('hidden', !matches);
                            if (matches) shown++;
                        });

                        empty.classList.toggle('hidden', shown > 0);
                    }

                    chips.forEach(function (chip) {
                        chip.addEventListener('click', function () {
                            status = chip.dataset.filter;
                            chips.forEach(function (other) {
                                const active = other === chip;
                                other.className = active ? activeClass : idleClass;
                                other.setAttribute('aria-pressed', active ? 'true' : 'false');
                            });
                            apply();
                        });
                    });

                    search.addEventListener('input', apply);
                })();
            </script>
        @endpush
    @endif
@endsection