<?php

namespace App\Http\Controllers;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Customer;
use App\Models\Order;
use App\Services\ApprovalService;
use App\Services\Notifier;
use App\Support\OrderStatus;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Status pesanan yang dihitung sebagai omzet (sudah dibayar). */
    private const STATUS_OMZET = ['lunas', 'diproduksi', 'selesai'];

    public function index()
    {
        $stats = [
            'pesanan_hari_ini' => Order::whereDate('created_at', today())->count(),
            'menunggu_persetujuan' => Approval::where('status', 'menunggu')->count(),
            'omzet_bulan_ini' => Order::whereIn('status', self::STATUS_OMZET)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('total'),
            'jumlah_pembeli' => Customer::count(),
        ];

        $approvals = Approval::with(['order.customer', 'order.items.menu'])
            ->where('status', 'menunggu')
            ->oldest('id')
            ->get();

        $logs = AgentLog::with('customer')
            ->latest('id')
            ->take(8)
            ->get();

        return view('dashboard.index', compact('stats', 'approvals', 'logs'));
    }

    public function approve(Approval $approval, ApprovalService $service)
    {
        $result = $service->decide($approval, true, 'dashboard');

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function reject(Request $request, Approval $approval, ApprovalService $service)
    {
        $alasan = $request->validate(['alasan' => ['nullable', 'string', 'max:200']])['alasan'] ?? null;

        $result = $service->decide($approval, false, 'dashboard', $alasan);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function orders(Request $request)
    {
        $status = $request->query('status');

        $orders = Order::with(['customer', 'items.menu'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.orders', compact('orders', 'status'));
    }

    /**
     * Memajukan status pesanan setelah lunas: diproduksi, lalu selesai.
     */
    public function updateStatus(Order $order, Notifier $notifier)
    {
        $next = OrderStatus::NEXT[$order->status][0] ?? null;

        if (! $next) {
            return back()->with('error', "Status pesanan {$order->code} tidak bisa diubah dari tahap ini.");
        }

        $order->update(['status' => $next]);

        $name = $order->customer->name ?: 'kak';
        $message = $next === 'diproduksi'
            ? "Halo kak {$name}, pesanan *{$order->code}* sedang kami siapkan."
            : "Halo kak {$name}, pesanan *{$order->code}* sudah siap. "
                . ($order->address
                    ? 'Pesanan segera kami antar ke alamat kakak.'
                    : 'Silakan diambil di ' . config('wagent.store_address') . '.')
                . ' Terima kasih sudah berbelanja di ' . config('wagent.store_name') . '.';

        $notifier->toCustomer($order->customer, $message, $order->id);

        return back()->with('success', "Pesanan {$order->code} kini berstatus " . OrderStatus::label($next) . '. Pembeli sudah dikabari.');
    }

    public function logs()
    {
        $logs = AgentLog::with('customer')
            ->latest('id')
            ->paginate(30);

        return view('dashboard.logs', compact('logs'));
    }
}