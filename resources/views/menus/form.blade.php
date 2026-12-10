@extends('layouts.app')

@section('title', $menu->exists ? 'Edit Menu' : 'Tambah Menu')

@section('content')
    <a href="{{ route('menus.index') }}" class="text-sm text-gray-500 hover:text-green-700">← Kembali ke daftar menu</a>
    <h1 class="text-2xl font-bold mt-2 mb-6">{{ $menu->exists ? 'Edit Menu: ' . $menu->name : 'Tambah Menu Baru' }}</h1>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3">
            <p class="font-semibold mb-1">Periksa lagi isian berikut:</p>
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $menu->exists ? route('menus.update', $menu) : route('menus.store') }}"
          class="bg-white rounded-xl border p-6 max-w-xl space-y-4">
        @csrf
        @if ($menu->exists)
            @method('PUT')
        @endif

        <div>
            <label class="block text-sm font-semibold mb-1">Nama menu</label>
            <input type="text" name="name" value="{{ old('name', $menu->name) }}" required placeholder="Contoh: Brownies coklat"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Deskripsi singkat</label>
            <input type="text" name="description" value="{{ old('description', $menu->description) }}" placeholder="Contoh: Brownies panggang coklat lumer"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
            <p class="text-xs text-gray-500 mt-1">Agen memakai deskripsi ini saat menjelaskan menu ke pembeli.</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Harga (Rp)</label>
                <input type="number" name="price" min="0" step="500" value="{{ old('price', $menu->price) }}" required placeholder="75000"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Satuan</label>
                <input type="text" name="unit" list="units" value="{{ old('unit', $menu->unit) }}" required
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <datalist id="units">
                    <option value="pcs">
                    <option value="loyang">
                    <option value="box">
                    <option value="porsi">
                    <option value="toples">
                    <option value="kg">
                </datalist>
            </div>
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_available" value="1" {{ old('is_available', $menu->is_available) ? 'checked' : '' }}>
            <span class="text-sm">Menu tersedia (boleh ditawarkan agen)</span>
        </label>

        <div class="flex gap-3 pt-2">
            <button class="bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg px-5 py-2">Simpan</button>
            <a href="{{ route('menus.index') }}" class="rounded-lg border px-5 py-2 hover:bg-gray-50">Batal</a>
        </div>
    </form>
@endsection