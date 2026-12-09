<?php

namespace App\Http\Controllers;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Customer;
use App\Models\Order;
use App\Services\ApprovalService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Status pesanan yang dihitung sebagai omzet (sudah disetujui pemilik)
    private const STATUS_OMZET = ['menunggu_pembayaran', 'lunas', 'diproduksi', 'selesai'];

    // Beranda: ringkasan + antrian persetujuan + aktivitas agen terbaru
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

    // HUMAN-IN-THE-LOOP: pemilik klik "Setujui"
    public function approve(Approval $approval, ApprovalService $service)
    {
        $result = $service->decide($approval, true, 'dashboard');

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    // HUMAN-IN-THE-LOOP: pemilik klik "Tolak"
    public function reject(Request $request, Approval $approval, ApprovalService $service)
    {
        $alasan = $request->validate(['alasan' => ['nullable', 'string', 'max:200']])['alasan'] ?? null;

        $result = $service->decide($approval, false, 'dashboard', $alasan);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    // Daftar semua pesanan, bisa difilter per status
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

    // Log keputusan agen (bukti tool calling)
    public function logs()
    {
        $logs = AgentLog::with('customer')
            ->latest('id')
            ->paginate(30);

        return view('dashboard.logs', compact('logs'));
    }
}