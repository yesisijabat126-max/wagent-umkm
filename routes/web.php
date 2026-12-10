<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · WAgent UMKM</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen print:bg-white">
    @php($pending = \App\Models\Approval::where('status', 'menunggu')->count())

    <nav class="bg-white border-b border-gray-200 print:hidden">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}" class="font-bold text-lg text-green-700">WAgent UMKM</a>
                <div class="hidden md:flex gap-6 text-sm">
                    <a href="{{ route('dashboard') }}"
                       class="{{ request()->routeIs('dashboard') ? 'text-green-700 font-semibold' : 'text-gray-600 hover:text-green-700' }}">
                        Beranda
                        @if ($pending > 0)
                            <span class="ml-1 bg-red-500 text-white text-xs rounded-full px-2 py-0.5">{{ $pending }}</span>
                        @endif
                    </a>
                    <a href="{{ route('orders.index') }}"
                       class="{{ request()->routeIs('orders.*') ? 'text-green-700 font-semibold' : 'text-gray-600 hover:text-green-700' }}">Pesanan</a>
                    <a href="{{ route('production.index') }}"
                       class="{{ request()->routeIs('production.*') ? 'text-green-700 font-semibold' : 'text-gray-600 hover:text-green-700' }}">Produksi</a>
                    <a href="{{ route('menus.index') }}"
                       class="{{ request()->routeIs('menus.*') ? 'text-green-700 font-semibold' : 'text-gray-600 hover:text-green-700' }}">Menu</a>
                    <a href="{{ route('quotas.index') }}"
                       class="{{ request()->routeIs('quotas.*') ? 'text-green-700 font-semibold' : 'text-gray-600 hover:text-green-700' }}">Kuota</a>
                    <a href="{{ route('logs.index') }}"
                       class="{{ request()->routeIs('logs.*') ? 'text-green-700 font-semibold' : 'text-gray-600 hover:text-green-700' }}">Log Agen</a>
                    <a href="{{ route('simulator') }}"
                       class="{{ request()->routeIs('simulator') ? 'text-green-700 font-semibold' : 'text-gray-600 hover:text-green-700' }}">Simulasi Chat</a>
                </div>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('settings.index') }}"
                   class="{{ request()->routeIs('settings.*') ? 'text-green-700 font-semibold' : 'text-gray-600 hover:text-green-700' }}">Pengaturan</a>
                <span class="text-gray-500">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-gray-500 hover:text-red-600">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 py-8">
        @if (session('success'))
            <div class="mb-6 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>