<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · {{ config('wagent.store_name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@700;800;900&family=Mulish:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        // Warna merek, sama dengan halaman toko
                        brand: { DEFAULT: '#6B3E1F', tua: '#4E2C15', muda: '#F7F2EC' },
                        hijau: { DEFAULT: '#467F18', tua: '#3A6A13' },

                        // Nama warna lama tetap dipakai agar semua halaman ikut berubah
                        krem: { DEFAULT: '#F7F2EC', tua: '#F1E8DE' },
                        kayu: { DEFAULT: '#5E5045', tua: '#2B2B2B', muda: '#6E5F52' },
                        kunyit: { DEFAULT: '#D4881C', tua: '#9A5A0C', muda: '#FDF1E0' },
                        daun: { DEFAULT: '#467F18', tua: '#3A6A13', muda: '#EAF3E1' },
                        garis: '#EEE7DF',

                        // Hijau dan abu-abu bawaan Tailwind diselaraskan untuk halaman lama
                        green: {
                            50: '#F1F7EA', 100: '#E2EFD3', 200: '#C6DFA8', 300: '#A3CA78', 400: '#7FB24B',
                            500: '#5E9A2C', 600: '#467F18', 700: '#3A6A13', 800: '#2F5510', 900: '#25430D',
                        },
                        gray: {
                            50: '#FAF7F3', 100: '#F4EFE9', 200: '#E9E2D9', 300: '#D8CEC2', 400: '#AFA293',
                            500: '#857767', 600: '#6E5F52', 700: '#54483D', 800: '#3A3129', 900: '#2B241E',
                        },
                    },
                    fontFamily: {
                        sans: ['Mulish', 'system-ui', 'sans-serif'],
                        display: ['Nunito', 'system-ui', 'sans-serif'],
                        judul: ['Nunito', 'system-ui', 'sans-serif'],
                    },
                    borderRadius: {
                        xl: '0.625rem',
                        '2xl': '0.75rem',
                        '3xl': '0.875rem',
                    },
                },
            },
        };
    </script>
    <style>
        h1, h2, h3 { font-family: Nunito, system-ui, sans-serif; font-weight: 900; }
        @media print {
            body { background: #ffffff !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-krem font-sans text-kayu-tua antialiased">
    @php
        $pendingApprovals = \App\Models\Approval::where('status', 'menunggu')->count();

        $navLinks = [
            ['route' => 'dashboard', 'label' => 'Beranda', 'active' => 'dashboard'],
            ['route' => 'orders.index', 'label' => 'Pesanan', 'active' => 'orders.*'],
            ['route' => 'production.index', 'label' => 'Produksi', 'active' => 'production.*'],
            ['route' => 'menus.index', 'label' => 'Menu', 'active' => 'menus.*'],
            ['route' => 'quotas.index', 'label' => 'Kuota', 'active' => 'quotas.*'],
            ['route' => 'logs.index', 'label' => 'Log Agen', 'active' => 'logs.*'],
            ['route' => 'simulator', 'label' => 'Simulasi Chat', 'active' => 'simulator*'],
        ];
    @endphp

    <div class="h-1.5 bg-brand print:hidden"></div>

    <header class="sticky top-0 z-30 bg-white shadow-[0_2px_10px_rgba(0,0,0,.06)] print:hidden">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 lg:px-8">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <svg width="42" height="42" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                    <circle cx="24" cy="24" r="23" stroke="#6B3E1F" stroke-width="2"/>
                    <path d="M12 24h24v4a10 10 0 0 1-10 10h-4a10 10 0 0 1-10-10z" fill="#467F18"/>
                    <path d="M10 24h28" stroke="#6B3E1F" stroke-width="2" stroke-linecap="round"/>
                    <path d="M20 19c0-3 2.5-3.5 2.5-6.5M26 19c0-3 2.5-3.5 2.5-6.5" stroke="#6B3E1F" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span class="flex flex-col leading-tight">
                    <span class="font-judul text-lg font-black text-brand">{{ config('wagent.store_name') }}</span>
                    <span class="text-[11px] font-semibold tracking-[.08em] text-kayu-muda">DASHBOARD PEMILIK</span>
                </span>
            </a>

            <div class="flex items-center gap-1 text-sm font-bold">
                <a href="{{ route('store') }}" target="_blank" rel="noopener"
                   class="hidden items-center gap-1.5 rounded-lg px-3 py-2 text-kayu-tua hover:bg-krem sm:inline-flex">
                    Lihat toko
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                </a>
                <a href="{{ route('settings.index') }}"
                   class="rounded-lg px-3 py-2 {{ request()->routeIs('settings.*') ? 'bg-krem text-brand' : 'text-kayu-tua hover:bg-krem' }}">
                    Pengaturan
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-kayu-tua hover:bg-krem">Keluar</button>
                </form>
            </div>
        </div>

        <nav class="border-t border-garis" aria-label="Menu dashboard">
            <div class="mx-auto flex max-w-7xl gap-6 overflow-x-auto px-4 text-[13px] font-extrabold tracking-wide lg:px-8">
                @foreach ($navLinks as $link)
                    @php $isActive = request()->routeIs($link['active']); @endphp
                    <a href="{{ route($link['route']) }}"
                       class="flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-[3px] py-3 uppercase {{ $isActive ? 'border-brand text-brand' : 'border-transparent text-kayu-tua hover:text-brand' }}">
                        {{ $link['label'] }}
                        @if ($link['route'] === 'dashboard' && $pendingApprovals > 0)
                            <span class="rounded-full bg-hijau px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">{{ $pendingApprovals }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 lg:px-8">
        @if (session('success'))
            <div class="mb-5 rounded-xl border border-daun/30 bg-daun-muda px-5 py-3.5 text-sm font-semibold text-daun-tua print:hidden">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-semibold text-red-800 print:hidden">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm text-red-800 print:hidden">
                <p class="font-semibold">Ada isian yang perlu diperbaiki:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-8 bg-brand text-white print:hidden">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-5 text-xs lg:px-8">
            <p><span class="font-judul text-sm font-black">{{ config('wagent.store_name') }}</span> · {{ config('wagent.store_address') }}</p>
            <a href="{{ route('store') }}" target="_blank" rel="noopener" class="text-white/80 hover:text-white">Lihat halaman toko</a>
        </div>
    </footer>

    @stack('scripts')
    @yield('scripts')
</body>
</html>