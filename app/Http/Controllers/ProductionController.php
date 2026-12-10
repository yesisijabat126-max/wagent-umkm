<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Jadwal produksi: apa yang harus dibuat dan diserahkan pada tanggal tertentu.
 */
class ProductionController extends Controller
{
    /** Pesanan yang sudah dibayar dan wajib diproduksi. */
    private const CONFIRMED = ['lunas', 'diproduksi', 'selesai'];

    /** Pesanan yang sudah disetujui tetapi belum lunas. */
    private const UNPAID = ['menunggu_pembayaran', 'menunggu_verifikasi'];

    public function index(Request $request)
    {
        $date = $request->filled('date')
            ? Carbon::parse($request->query('date'))->startOfDay()
            : today();

        $orders = Order::with(['customer', 'items.menu'])
            ->whereDate('delivery_date', $date)
            ->whereIn('status', self::CONFIRMED)
            ->orderByRaw('address is null')
            ->orderBy('id')
            ->get();

        $unpaid = Order::with('customer')
            ->whereDate('delivery_date', $date)
            ->whereIn('status', self::UNPAID)
            ->orderBy('id')
            ->get();

        // Total per menu untuk daftar masak
        $summary = $orders->flatMap->items
            ->groupBy('menu_id')
            ->map(fn ($items) => [
                'name' => $items->first()->menu?->name ?? '-',
                'unit' => $items->first()->menu?->unit ?? '',
                'quantity' => $items->sum('quantity'),
            ])
            ->sortBy('name')
            ->values();

        $week = collect(range(0, 6))->map(function ($i) {
            $day = today()->addDays($i);

            $ids = Order::whereDate('delivery_date', $day)->whereIn('status', self::CONFIRMED)->pluck('id');

            return [
                'date' => $day,
                'orders' => $ids->count(),
                'items' => (int) OrderItem::whereIn('order_id', $ids)->sum('quantity'),
            ];
        });

        return view('production.index', compact('date', 'orders', 'unpaid', 'summary', 'week'));
    }
}