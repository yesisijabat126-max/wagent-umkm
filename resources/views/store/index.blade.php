<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $store['name'] }} · Kue dan masakan rumahan</title>
    <meta name="description" content="Menu {{ $store['name'] }} di {{ $store['address'] }}. Lihat menu dan harga, lalu pesan lewat WhatsApp.">
    <meta property="og:title" content="{{ $store['name'] }}">
    <meta property="og:description" content="Kue dan masakan rumahan. Lihat menu, lalu pesan lewat WhatsApp.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@700;800;900&family=Mulish:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { DEFAULT: '#6B3E1F', tua: '#4E2C15' },
                        hijau: { DEFAULT: '#467F18', tua: '#3A6A13' },
                        krem: { DEFAULT: '#E9DDD0', muda: '#F1E8DE', pucat: '#F7F2EC' },
                        tanah: '#5E5045',
                        tinta: '#2B2B2B',
                        garis: '#EEE7DF',
                    },
                    fontFamily: {
                        sans: ['Mulish', 'system-ui', 'sans-serif'],
                        judul: ['Nunito', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style>
        html { scroll-behavior: smooth; scroll-padding-top: 90px; }
        .slide { transition: opacity .6s ease; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .slide { transition: none; }
        }
    </style>
</head>
<body class="bg-white pb-20 font-sans text-tinta antialiased lg:pb-0">
    @php
        $rupiah = fn ($value) => 'Rp' . number_format($value, 0, ',', '.');
        $orderRule = $store['min_days'] <= 0 ? 'Bisa pesan untuk hari ini' : 'Paling lambat H-' . $store['min_days'];
        $shippingText = $store['shipping_fee'] > 0
            ? 'Antar ' . $rupiah($store['shipping_fee']) . ' atau ambil'
            : 'Gratis antar atau ambil';
        $waIcon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3a.5.5 0 0 0 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 2.9 2.9 0 0 0-.9 2.2 5 5 0 0 0 1.1 2.7 11.5 11.5 0 0 0 4.4 3.9c1.6.7 2.3.8 3.1.6a2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3z"/></svg>';
        $arrowIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16M14 6l6 6-6 6"/></svg>';
        $bowlIcon = '<svg viewBox="0 0 48 48" fill="none" aria-hidden="true" class="h-full w-full"><path d="M10 22h28v4a12 12 0 0 1-12 12h-4a12 12 0 0 1-12-12z" stroke="currentColor" stroke-width="2"/><path d="M7 22h34" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M19 17c0-3 2.5-3.5 2.5-6.5M26 17c0-3 2.5-3.5 2.5-6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
        $navLinks = [
            ['#beranda', 'Beranda'],
            ['#menu', 'Menu'],
            ['#cara-pesan', 'Cara pesan'],
            ['#tentang', 'Tentang kami'],
            ['#lokasi', 'Lokasi'],
        ];
    @endphp

    <h1 class="sr-only">{{ $store['name'] }}</h1>
    <div class="h-1.5 bg-brand"></div>

    {{-- Header --}}
    <header class="sticky top-0 z-40 bg-white shadow-[0_2px_10px_rgba(0,0,0,.06)]">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 lg:px-8">
            <a href="#beranda" class="flex items-center gap-3">
                <svg width="46" height="46" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                    <circle cx="24" cy="24" r="23" stroke="#6B3E1F" stroke-width="2"/>
                    <path d="M12 24h24v4a10 10 0 0 1-10 10h-4a10 10 0 0 1-10-10z" fill="#467F18"/>
                    <path d="M10 24h28" stroke="#6B3E1F" stroke-width="2" stroke-linecap="round"/>
                    <path d="M20 19c0-3 2.5-3.5 2.5-6.5M26 19c0-3 2.5-3.5 2.5-6.5" stroke="#6B3E1F" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span class="flex flex-col leading-tight">
                    <span class="font-judul text-xl font-black text-brand">{{ $store['name'] }}</span>
                    <span class="text-[11px] font-semibold tracking-[.08em] text-tanah">KUE &amp; MASAKAN RUMAHAN</span>
                </span>
            </a>

            <nav class="hidden items-center gap-7 text-sm font-bold tracking-wide lg:flex" aria-label="Navigasi utama">
                @foreach ($navLinks as [$href, $label])
                    <a href="{{ $href }}" class="uppercase text-tinta hover:text-brand">{{ $label }}</a>
                @endforeach
                <a href="#kontak" class="uppercase text-tinta hover:text-brand">Hubungi kami</a>
            </nav>

            <div class="flex items-center gap-2">
                @if ($store['chat_url'])
                    <a href="{{ $store['chat_url'] }}" target="_blank" rel="noopener"
                       class="hidden h-11 items-center gap-2 rounded-lg bg-hijau px-5 text-sm font-bold text-white hover:bg-hijau-tua sm:inline-flex">
                        {!! $waIcon !!} Pesan
                    </a>
                @endif
                <button id="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-mobile" aria-label="Buka menu navigasi"
                        class="flex h-11 w-11 items-center justify-center rounded-lg text-tinta hover:bg-krem-pucat lg:hidden">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </div>

        <nav id="nav-mobile" class="hidden border-t border-garis lg:hidden" aria-label="Navigasi">
            <div class="mx-auto flex max-w-7xl flex-col px-4 py-2 text-sm font-bold">
                @foreach ($navLinks as [$href, $label])
                    <a href="{{ $href }}" class="nav-mobile-link border-b border-garis py-3 uppercase last:border-0 hover:text-brand">{{ $label }}</a>
                @endforeach
                <a href="#kontak" class="nav-mobile-link py-3 uppercase hover:text-brand">Hubungi kami</a>
            </div>
        </nav>
    </header>

    {{-- Slide foto besar --}}
    <section id="beranda" class="relative h-[540px] overflow-hidden bg-krem sm:h-[600px] lg:h-[640px]" aria-roledescription="carousel" aria-label="Menu pilihan">
        @forelse ($featured as $index => $item)
            <div class="slide absolute inset-0 {{ $index === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}"
                 data-slide="{{ $index }}" aria-roledescription="slide" aria-label="{{ $index + 1 }} dari {{ $featured->count() }}"
                 @if ($index !== 0) inert @endif>
                @if ($item['image'])
                   <img src="{{ $item['image'] }}" alt="Foto {{ $item['name'] }}" class="absolute inset-0 h-full w-full object-cover object-[center_35%] lg:w-[58%]"
                         @if ($index !== 0) loading="lazy" @endif>
                @else
                    <div class="absolute inset-0 flex items-start justify-center pt-16 text-brand/25 lg:items-center lg:justify-start lg:pl-[12%] lg:pt-0">
                        <div class="h-40 w-40 lg:h-72 lg:w-72">{!! $bowlIcon !!}</div>
                    </div>
                @endif

                <div class="absolute inset-x-4 bottom-14 flex flex-col justify-center rounded-md bg-white/90 p-6 shadow-sm sm:inset-x-8 sm:p-10 lg:inset-y-14 lg:left-auto lg:right-[max(2rem,calc((100%-80rem)/2+2rem))] lg:w-[620px] lg:p-14">
                    <p class="text-xs font-extrabold tracking-[.12em] text-brand">MENU PILIHAN {{ $index + 1 }} / {{ $featured->count() }}</p>
                    <h2 class="mt-3 font-judul text-3xl font-black leading-tight text-hijau sm:text-4xl lg:text-5xl">{{ $item['name'] }}</h2>
                    <p class="mt-4 text-base font-semibold leading-relaxed text-tinta sm:text-lg lg:text-xl">
                        {{ $item['description'] ?: 'Dibuat sesuai pesanan di dapur kami, siap di tanggal yang kamu pilih.' }}
                    </p>
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                        @if ($item['order_url'])
                            <a href="{{ $item['order_url'] }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-2 text-lg font-bold text-brand hover:underline lg:text-xl">
                                Pesan sekarang {!! $arrowIcon !!}
                            </a>
                        @endif
                        <p>
                            <span class="font-judul text-2xl font-black text-brand lg:text-3xl">{{ $rupiah($item['price']) }}</span>
                            <span class="text-sm text-tanah">per {{ $item['unit'] }}</span>
                        </p>
                    </div>
                </div>
            </div>
        @empty
            <div class="absolute inset-0 flex items-center justify-center p-6">
                <div class="max-w-xl rounded-md bg-white/90 p-10 text-center">
                    <p class="font-judul text-4xl font-black text-hijau">{{ $store['name'] }}</p>
                    <p class="mt-4 text-lg font-semibold">Menu sedang disiapkan. Silakan chat kami untuk menanyakan menu hari ini.</p>
                </div>
            </div>
        @endforelse

        @if ($featured->count() > 1)
            <button type="button" data-prev aria-label="Menu sebelumnya"
                    class="absolute left-0 top-1/2 hidden h-[88px] w-16 -translate-y-1/2 items-center justify-center bg-black/35 text-white hover:bg-black/55 sm:flex">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
            </button>
            <button type="button" data-next aria-label="Menu berikutnya"
                    class="absolute right-0 top-1/2 hidden h-[88px] w-16 -translate-y-1/2 items-center justify-center bg-black/35 text-white hover:bg-black/55 sm:flex">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
            </button>
            <div class="absolute inset-x-0 bottom-4 flex justify-center gap-1">
                @foreach ($featured as $index => $item)
                    <button type="button" data-dot="{{ $index }}" aria-label="Tampilkan menu pilihan {{ $index + 1 }}"
                            aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                            class="flex h-8 w-8 items-center justify-center">
                        <span class="dot-mark block h-3 w-3 rounded-full {{ $index === 0 ? 'bg-hijau' : 'bg-white/70' }}"></span>
                    </button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Info singkat --}}
    <section class="bg-brand text-white">
        <div class="mx-auto grid max-w-7xl gap-5 px-4 py-6 sm:grid-cols-2 lg:grid-cols-4 lg:px-8">
            <div><p class="text-xs font-semibold text-white/75">Jam buka</p><p class="mt-1 font-extrabold">{{ $store['hours'] }}</p></div>
            <div><p class="text-xs font-semibold text-white/75">Pemesanan</p><p class="mt-1 font-extrabold">{{ $orderRule }}</p></div>
            <div><p class="text-xs font-semibold text-white/75">Pengiriman</p><p class="mt-1 font-extrabold">{{ $shippingText }}</p></div>
            <div><p class="text-xs font-semibold text-white/75">Pembayaran</p><p class="mt-1 font-extrabold">{{ $store['payments'] }}</p></div>
        </div>
    </section>

    {{-- Menu --}}
    <section id="menu" class="mx-auto max-w-7xl px-4 py-16 lg:px-8 lg:py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold tracking-[.12em] text-brand">MENU KAMI</p>
                <h2 class="mt-2 font-judul text-3xl font-black sm:text-4xl">Dibuat di dapur rumahan kami</h2>
                <p class="mt-1 text-sm text-tanah">{{ $items->count() }} menu tersedia</p>
            </div>
            <div class="relative w-full sm:w-72">
                <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-tanah" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <label for="store-search" class="sr-only">Cari menu</label>
                <input id="store-search" type="search" placeholder="Cari menu"
                       class="w-full rounded-lg border border-garis py-2.5 pl-10 pr-4 text-sm focus:border-hijau focus:outline-none focus:ring-2 focus:ring-hijau/30">
            </div>
        </div>

        @if ($items->isEmpty())
            <div class="mt-8 rounded-xl bg-krem-pucat p-10 text-center">
                <p class="font-judul text-xl font-black">Menu sedang disiapkan</p>
                <p class="mt-1 text-sm text-tanah">Silakan chat kami untuk menanyakan menu hari ini.</p>
            </div>
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($items as $item)
                    <article class="product-card flex flex-col overflow-hidden rounded-xl border border-garis bg-white transition hover:shadow-[0_12px_30px_rgba(60,40,20,.12)]"
                             data-name="{{ \Illuminate\Support\Str::lower($item['name'] . ' ' . $item['description']) }}">
                        <div class="aspect-[4/3] bg-krem-muda">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" alt="Foto {{ $item['name'] }}" loading="lazy" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-brand/25">
                                    <div class="h-20 w-20">{!! $bowlIcon !!}</div>
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <h3 class="font-judul text-xl font-extrabold">{{ $item['name'] }}</h3>
                            @if ($item['description'])
                                <p class="mt-1 text-sm text-tanah">{{ $item['description'] }}</p>
                            @endif
                            @if ($item['sold'] > 0)
                                <p class="mt-1 text-xs text-tanah">Terjual {{ $item['sold'] }}</p>
                            @endif
                            <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                                <p>
                                    <span class="font-judul text-xl font-black text-brand">{{ $rupiah($item['price']) }}</span>
                                    <span class="text-xs text-tanah">/ {{ $item['unit'] }}</span>
                                </p>
                                @if ($item['order_url'])
                                    <a href="{{ $item['order_url'] }}" target="_blank" rel="noopener"
                                       class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-hijau px-4 text-sm font-bold text-white hover:bg-hijau-tua">
                                        {!! $waIcon !!} Pesan
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <p id="store-empty" class="mt-6 hidden rounded-xl bg-krem-pucat p-8 text-center text-sm text-tanah">
                Menu yang kamu cari tidak ditemukan.
            </p>
        @endif
    </section>

    {{-- Tentang kami --}}
    <section id="tentang" class="mx-auto max-w-7xl px-4 pb-16 lg:px-8 lg:pb-20">
        <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-14">
            <div class="flex aspect-[4/3] items-center justify-center rounded-xl bg-krem-muda text-brand/25">
                <div class="h-40 w-40">{!! $bowlIcon !!}</div>
            </div>
            <div>
                <p class="text-xs font-extrabold tracking-[.12em] text-brand">TENTANG KAMI</p>
                <h2 class="mt-2 font-judul text-3xl font-black leading-tight sm:text-4xl">Dimasak sesuai pesanan, bukan stok kemarin</h2>
                <p class="mt-5 text-base leading-relaxed text-tanah sm:text-lg">
                    {{ $store['name'] }} adalah usaha makanan rumahan di {{ $store['address'] }}.
                    Setiap pesanan dicatat dan dicek langsung oleh pemilik, lalu dimasak untuk tanggal yang kamu pilih.
                </p>
                @if ($store['chat_url'])
                    <a href="{{ $store['chat_url'] }}" target="_blank" rel="noopener"
                       class="mt-6 inline-flex items-center gap-2 text-lg font-bold text-brand hover:underline">
                        Tanya kami lewat WhatsApp {!! $arrowIcon !!}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Cara pesan --}}
    <section id="cara-pesan" class="bg-krem-pucat">
        <div class="mx-auto max-w-7xl px-4 py-16 lg:px-8 lg:py-20">
            <p class="text-center text-xs font-extrabold tracking-[.12em] text-brand">CARA PESAN</p>
            <h2 class="mt-2 text-center font-judul text-3xl font-black sm:text-4xl">Tiga langkah, semuanya lewat WhatsApp</h2>
            <div class="mt-10 grid gap-6 md:grid-cols-3">
                <div class="rounded-xl bg-white p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-hijau font-judul text-xl font-black text-white">1</span>
                    <h3 class="mt-4 font-judul text-xl font-extrabold">Chat menu dan tanggal</h3>
                    <p class="mt-2 text-sm leading-relaxed text-tanah">Kuota dicek dan totalnya dihitung saat itu juga.</p>
                </div>
                <div class="rounded-xl bg-white p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-hijau font-judul text-xl font-black text-white">2</span>
                    <h3 class="mt-4 font-judul text-xl font-extrabold">Dikonfirmasi pemilik</h3>
                    <p class="mt-2 text-sm leading-relaxed text-tanah">Setelah disetujui, info pembayaran dikirim ke chat.</p>
                </div>
                <div class="rounded-xl bg-white p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-hijau font-judul text-xl font-black text-white">3</span>
                    <h3 class="mt-4 font-judul text-xl font-extrabold">Bayar, lalu kami masak</h3>
                    <p class="mt-2 text-sm leading-relaxed text-tanah">Kirim bukti bayar, pesanan siap di tanggal pilihanmu.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Lokasi --}}
    <section id="lokasi" class="mx-auto max-w-7xl px-4 py-16 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-6 rounded-xl border border-garis p-7 sm:p-10">
            <div>
                <p class="text-xs font-extrabold tracking-[.12em] text-brand">LOKASI</p>
                <p class="mt-2 font-judul text-2xl font-black">{{ $store['address'] }}</p>
                <p class="mt-1 text-sm text-tanah">{{ $store['hours'] }} · {{ $shippingText }}</p>
            </div>
            <a href="{{ $store['maps_url'] }}" target="_blank" rel="noopener"
               class="inline-flex h-12 items-center gap-2 rounded-lg border-2 border-brand px-6 text-sm font-bold text-brand hover:bg-krem-pucat">
                Buka di Google Maps {!! $arrowIcon !!}
            </a>
        </div>
    </section>

    {{-- Footer --}}
    <footer id="kontak" class="bg-brand text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap justify-between gap-8 px-4 py-12 lg:px-8">
            <div class="max-w-sm">
                <p class="font-judul text-2xl font-black">{{ $store['name'] }}</p>
                <p class="mt-2 text-sm leading-relaxed text-white/80">
                    Kue dan masakan rumahan, {{ $store['address'] }}. Pesanan dilayani lewat WhatsApp setiap hari.
                </p>
                @if ($store['chat_url'])
                    <a href="{{ $store['chat_url'] }}" target="_blank" rel="noopener"
                       class="mt-5 inline-flex h-11 items-center gap-2 rounded-lg bg-white px-5 text-sm font-bold text-brand hover:bg-krem-pucat">
                        {!! $waIcon !!} Chat kami
                    </a>
                @endif
            </div>
            <div class="flex flex-wrap gap-12 text-sm">
                <div class="flex flex-col gap-2">
                    <span class="font-extrabold">Toko</span>
                    <a href="#menu" class="text-white/80 hover:text-white">Menu</a>
                    <a href="#cara-pesan" class="text-white/80 hover:text-white">Cara pesan</a>
                    <a href="#lokasi" class="text-white/80 hover:text-white">Lokasi</a>
                </div>
                <div class="flex flex-col gap-2">
                    <span class="font-extrabold">Pemilik</span>
                    <a href="{{ route('login') }}" class="text-white/80 hover:text-white">Masuk pemilik toko</a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Tombol WhatsApp menempel di bawah layar HP --}}
    @if ($store['chat_url'])
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-garis bg-white p-3 lg:hidden">
            <a href="{{ $store['chat_url'] }}" target="_blank" rel="noopener"
               class="flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-hijau text-base font-bold text-white">
                {!! $waIcon !!} Pesan lewat WhatsApp
            </a>
        </div>
    @endif

    <script>
        // Menu navigasi di HP
        (function () {
            const toggle = document.getElementById('nav-toggle');
            const nav = document.getElementById('nav-mobile');

            function setOpen(open) {
                nav.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            }

            toggle.addEventListener('click', function () {
                setOpen(nav.classList.contains('hidden'));
            });

            document.querySelectorAll('.nav-mobile-link').forEach(function (link) {
                link.addEventListener('click', function () { setOpen(false); });
            });
        })();

        // Slide menu pilihan
        (function () {
            const slides = Array.from(document.querySelectorAll('[data-slide]'));
            if (slides.length < 2) return;

            const dots = Array.from(document.querySelectorAll('[data-dot]'));
            const hero = document.getElementById('beranda');
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let current = 0;
            let timer = null;

            function show(index) {
                current = (index + slides.length) % slides.length;

                slides.forEach(function (slide, n) {
                    const active = n === current;
                    slide.classList.toggle('opacity-100', active);
                    slide.classList.toggle('opacity-0', !active);
                    slide.classList.toggle('pointer-events-none', !active);
                    slide.inert = !active;
                });

                dots.forEach(function (dot, n) {
                    const active = n === current;
                    const mark = dot.querySelector('.dot-mark');
                    mark.classList.toggle('bg-hijau', active);
                    mark.classList.toggle('bg-white/70', !active);
                    dot.setAttribute('aria-current', active ? 'true' : 'false');
                });
            }

            function stop() {
                if (timer) clearInterval(timer);