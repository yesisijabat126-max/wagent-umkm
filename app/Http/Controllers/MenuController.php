<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    // Daftar semua menu
    public function index()
    {
        $menus = Menu::withCount('orderItems')->orderBy('name')->get();

        return view('menus.index', compact('menus'));
    }

    public function create()
    {
        return view('menus.form', ['menu' => new Menu(['unit' => 'pcs', 'is_available' => true])]);
    }

    public function store(Request $request)
    {
        Menu::create($this->validated($request));

        return redirect()->route('menus.index')->with('success', 'Menu baru berhasil ditambahkan. Agen langsung bisa menawarkannya.');
    }

    public function edit(Menu $menu)
    {
        return view('menus.form', compact('menu'));
    }

    public function update(Request $request, Menu $menu)
    {
        $menu->update($this->validated($request));

        return redirect()->route('menus.index')->with('success', "Menu {$menu->name} berhasil diperbarui.");
    }

    // Tandai menu tersedia / habis dengan satu klik
    public function toggle(Menu $menu)
    {
        $menu->update(['is_available' => ! $menu->is_available]);

        $status = $menu->is_available ? 'tersedia lagi' : 'ditandai HABIS (agen tidak akan menawarkannya)';

        return back()->with('success', "Menu {$menu->name} {$status}.");
    }

    public function destroy(Menu $menu)
    {
        // Menu yang pernah dipesan tidak boleh dihapus supaya riwayat pesanan tetap utuh
        if ($menu->orderItems()->exists()) {
            return back()->with('error', "Menu {$menu->name} sudah pernah dipesan, jadi tidak bisa dihapus. Tandai saja sebagai habis.");
        }

        $menu->delete();

        return back()->with('success', "Menu {$menu->name} berhasil dihapus.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:20'],
        ]);

        $data['is_available'] = $request->boolean('is_available');

        return $data;
    }
}