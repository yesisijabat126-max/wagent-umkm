<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\OrderItem;
use App\Support\PaymentMethods;
use Illuminate\Support\Facades\Storage;

class StoreController extends Controller
{
    // Pesanan yang dihitung sebagai "terjual"
    private const PAID_STATUSES = ['lunas', 'diproduksi', 'selesai'];

    // Jumlah menu di slide foto besar
    private const FEATURED_LIMIT = 4;

    public function index()
    {
        $storeName = (string) config('wagent.store_name');
        $address = (string) config('wagent.store_address');

        $menus = Menu::where('is_available', true)
            ->orderBy('name')
            ->get();

        $soldCounts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::PAID_STATUSES)
            ->groupBy('order_items.menu_id')
            ->selectRaw('order_items.menu_id, SUM(order_items.quantity) as sold')
            ->pluck('sold', 'menu_id')
            ->all();

        // Nomor WhatsApp toko, sementara memakai nomor pemilik
        $phone = preg_replace('/\D/', '', (string) (config('wagent.store_phone') ?: config('wagent.owner_phone')));

        $items = $menus->map(fn (Menu $menu) => [
            'name' => $menu->name,
            'description' => $menu->description,
            'price' => (int) $menu->price,
            'unit' => $menu->unit,
            'image' => $menu->image ? Storage::disk('public')->url($menu->image) : null,
            'sold' => (int) ($soldCounts[$menu->id] ?? 0),
            'order_url' => $phone
                ? $this->whatsappLink($phone, "Halo {$storeName}, saya mau pesan {$menu->name}.")
                : null,
        ])->values();

        // Menu pilihan: yang punya foto didahulukan, lalu yang paling laku
        $featured = $items
            ->sortByDesc(fn ($item) => ($item['image'] ? 1000000 : 0) + $item['sold'])
            ->take(self::FEATURED_LIMIT)
            ->values();

        $store = [
            'name' => $storeName,
            'address' => $address,
            'hours' => config('wagent.open_hours'),
            'shipping_fee' => (int) config('wagent.shipping_fee'),
            'min_days' => (int) config('wagent.min_days_ahead'),
            'payments' => class_exists(PaymentMethods::class) ? PaymentMethods::summary() : 'Transfer bank',
            'chat_url' => $phone
                ? $this->whatsappLink($phone, "Halo {$storeName}, saya mau tanya menu.")
                : null,
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($storeName . ' ' . $address),
        ];

        return view('store.index', compact('store', 'items', 'featured'));
    }

    private function whatsappLink(string $phone, string $text): string
    {
        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($text);
    }
}