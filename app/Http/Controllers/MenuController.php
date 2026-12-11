<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    // Pesanan yang dihitung sebagai "terjual"
    private const PAID_STATUSES = ['lunas', 'diproduksi', 'selesai'];

    public function index()
    {
        $menus = Menu::orderByDesc('is_available')
            ->orderBy('name')
            ->get();

        // Menu yang sudah pernah dipesan tidak boleh dihapus
        $orderedIds = OrderItem::whereIn('menu_id', $menus->pluck('id'))
            ->distinct()
            ->pluck('menu_id')
            ->all();

        $soldCounts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::PAID_STATUSES)
            ->groupBy('order_items.menu_id')
            ->selectRaw('order_items.menu_id, SUM(order_items.quantity) as sold')
            ->pluck('sold', 'menu_id')
            ->all();

        return view('menus.index', compact('menus', 'orderedIds', 'soldCounts'));
    }

    public function create()
    {
        $menu = new Menu([
            'unit' => 'porsi',
            'is_available' => true,
        ]);

        return view('menus.form', compact('menu'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $menu = Menu::create($data);
        $this->saveImage($request, $menu);

        return redirect()
            ->route('menus.index')
            ->with('success', "Menu {$menu->name} ditambahkan.");
    }

    public function edit(Menu $menu)
    {
        return view('menus.form', compact('menu'));
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $this->validated($request, $menu);

        $menu->update($data);
        $this->saveImage($request, $menu);

        return redirect()
            ->route('menus.index')
            ->with('success', "Menu {$menu->name} diperbarui.");
    }

    public function destroy(Menu $menu)
    {
        if (OrderItem::where('menu_id', $menu->id)->exists()) {
            return back()->with('error', "{$menu->name} sudah pernah dipesan, jadi tidak bisa dihapus. Nonaktifkan saja supaya tidak ditawarkan lagi oleh agen.");
        }

        if ($menu->image) {
            Storage::disk('public')->delete($menu->image);
        }

        $name = $menu->name;
        $menu->delete();

        return redirect()
            ->route('menus.index')
            ->with('success', "Menu {$name} dihapus.");
    }

    public function toggle(Menu $menu)
    {
        $menu->update(['is_available' => ! $menu->is_available]);

        $message = $menu->is_available
            ? "{$menu->name} kembali ditawarkan ke pembeli."
            : "{$menu->name} tidak ditawarkan untuk sementara.";

        return back()->with('success', $message);
    }

    private function validated(Request $request, ?Menu $menu = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('menus', 'name')->ignore($menu?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'unit' => ['required', 'string', 'max:30'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'name.unique' => 'Nama menu ini sudah ada.',
            'price.required' => 'Harga wajib diisi.',
            'price.integer' => 'Harga harus berupa angka tanpa titik, contoh 75000.',
            'unit.required' => 'Satuan wajib diisi, contoh porsi atau loyang.',
            'image.image' => 'File foto harus berupa gambar.',
            'image.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        unset($data['image']);
        $data['is_available'] = $request->boolean('is_available');

        return $data;
    }

    /**
     * Menyimpan, mengganti, atau menghapus foto menu.
     */
    private function saveImage(Request $request, Menu $menu): void
    {
        if ($request->boolean('remove_image') && $menu->image) {
            Storage::disk('public')->delete($menu->image);
            $menu->forceFill(['image' => null])->save();
        }

        if ($request->hasFile('image')) {
            if ($menu->image) {
                Storage::disk('public')->delete($menu->image);
            }

            $path = $request->file('image')->store('menus', 'public');
            $menu->forceFill(['image' => $path])->save();
        }
    }
}