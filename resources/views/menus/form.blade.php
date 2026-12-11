@extends('layouts.app')

@section('title', $menu->exists ? 'Ubah menu' : 'Tambah menu')

@php
    $input = 'w-full rounded-lg border border-garis bg-white px-4 py-2.5 text-sm text-kayu-tua placeholder:text-kayu-muda/60 focus:border-daun focus:outline-none focus:ring-2 focus:ring-daun/30';
    $label = 'mb-1.5 block text-sm font-semibold text-kayu-tua';
    $isAvailable = $errors->any() ? (bool) old('is_available') : (bool) $menu->is_available;
    $imageUrl = $menu->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($menu->image) : null;
@endphp

@section('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('menus.index') }}" class="text-sm font-semibold text-daun hover:text-daun-tua">&larr; Kembali ke daftar menu</a>

        <h1 class="mt-3 text-2xl font-bold">{{ $menu->exists ? 'Ubah menu' : 'Tambah menu' }}</h1>

        <form method="POST"
              action="{{ $menu->exists ? route('menus.update', $menu) : route('menus.store') }}"
              enctype="multipart/form-data"
              class="mt-5 space-y-5 rounded-xl bg-white p-6 shadow-sm">
            @csrf
            @if ($menu->exists)
                @method('PUT')
            @endif

            {{-- Foto --}}
            <div>
                <span class="{{ $label }}">Foto menu</span>
                <div class="flex flex-wrap items-start gap-4">
                    <div class="h-32 w-32 shrink-0 overflow-hidden rounded-lg bg-krem-tua ring-1 ring-garis">
                        <img id="image-preview" src="{{ $imageUrl ?? '' }}" alt="Pratinjau foto menu"
                             class="h-full w-full object-cover {{ $imageUrl ? '' : 'hidden' }}">
                        <div id="image-placeholder"
                             class="flex h-full w-full items-center justify-center text-center text-xs text-kayu-muda {{ $imageUrl ? 'hidden' : '' }}">
                            Belum ada foto
                        </div>
                    </div>
                    <div class="min-w-[200px] flex-1">
                        <label for="image" class="sr-only">Pilih foto</label>
                        <input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-sm text-kayu file:mr-3 file:rounded-lg file:border-0 file:bg-daun file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-daun-tua">
                        <p class="mt-1.5 text-xs text-kayu-muda">Foto persegi terlihat paling rapi. JPG, PNG, atau WEBP, maksimal 2 MB.</p>
                        @if ($imageUrl)
                            <label class="mt-2 flex cursor-pointer items-center gap-2 text-sm text-kayu">
                                <input type="checkbox" name="remove_image" value="1" class="h-4 w-4 rounded accent-red-600">
                                Hapus foto ini
                            </label>
                        @endif
                        @error('image') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <label for="name" class="{{ $label }}">Nama menu</label>
                <input id="name" name="name" type="text" class="{{ $input }}"
                       value="{{ old('name', $menu->name) }}" placeholder="Bolu pandan">
                @error('name') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="price" class="{{ $label }}">Harga (Rp)</label>
                    <input id="price" name="price" type="number" min="0" step="500" class="{{ $input }}"
                           value="{{ old('price', $menu->price) }}" placeholder="60000">
                    @error('price') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="unit" class="{{ $label }}">Satuan</label>
                    <input id="unit" name="unit" type="text" list="unit-options" class="{{ $input }}"
                           value="{{ old('unit', $menu->unit) }}" placeholder="loyang">
                    <datalist id="unit-options">
                        <option value="porsi">
                        <option value="box">
                        <option value="loyang">
                        <option value="toples">
                        <option value="pcs">
                        <option value="paket">
                    </datalist>
                    @error('unit') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="description" class="{{ $label }}">Keterangan <span class="font-normal text-kayu-muda">(boleh kosong)</span></label>
                <textarea id="description" name="description" rows="3" class="{{ $input }}"
                          placeholder="Bolu pandan lembut, diameter 20 cm">{{ old('description', $menu->description) }}</textarea>
                <p class="mt-1 text-xs text-kayu-muda">Agen memakai keterangan ini saat pembeli bertanya isi atau ukuran.</p>
                @error('description') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>

            <label class="flex cursor-pointer items-center gap-3 rounded-lg bg-krem p-4">
                <input type="checkbox" name="is_available" value="1" class="h-5 w-5 rounded accent-daun" @checked($isAvailable)>
                <span>
                    <span class="block text-sm font-semibold">Tawarkan ke pembeli</span>
                    <span class="block text-xs text-kayu-muda">Matikan bila bahan sedang habis. Menu tetap tersimpan.</span>
                </span>
            </label>

            <div class="flex flex-wrap justify-end gap-3 pt-2">
                <a href="{{ route('menus.index') }}"
                   class="rounded-lg border border-garis px-6 py-2.5 text-sm font-bold text-kayu hover:bg-krem">
                    Batal
                </a>
                <button type="submit" class="rounded-lg bg-daun px-6 py-2.5 text-sm font-bold text-white hover:bg-daun-tua">
                    Simpan menu
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            document.getElementById('image').addEventListener('change', function (event) {
                const file = event.target.files[0];
                if (!file) return;

                const preview = document.getElementById('image-preview');
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
                document.getElementById('image-placeholder').classList.add('hidden');
            });
        </script>
    @endpush
@endsection