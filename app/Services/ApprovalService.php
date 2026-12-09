<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\DailyQuota;
use Illuminate\Support\Facades\DB;

/**
 * HUMAN-IN-THE-LOOP: tempat pemilik toko menyetujui atau menolak aksi agen.
 * Dipakai oleh terminal (sekarang), dashboard, dan balasan WhatsApp (nanti).
 */
class ApprovalService
{
    public function __construct(private Notifier $notifier)
    {
    }

    public function decide(Approval $approval, bool $approve, string $via = 'dashboard', ?string $reason = null): array
    {
        if ($approval->status !== 'menunggu') {
            return ['ok' => false, 'message' => "Persetujuan #{$approval->id} sudah diputuskan sebelumnya ({$approval->status})."];
        }

        $order = $approval->order()->with(['customer', 'items'])->first();
        if (! $order) {
            return ['ok' => false, 'message' => 'Pesanan untuk persetujuan ini tidak ditemukan.'];
        }

        $quantity = $order->items->sum('quantity');

        // Saat menyetujui, pastikan kuota produksi masih cukup
        if ($approve) {
            $quota = DailyQuota::whereDate('date', $order->delivery_date)->first();
            if (! $quota || $quota->remaining() < $quantity) {
                return ['ok' => false, 'message' => 'Kuota produksi tanggal ' . $order->delivery_date->format('d-m-Y') . ' sudah tidak cukup.'];
            }
        }

        DB::transaction(function () use ($approval, $approve, $via, $reason, $order, $quantity) {
            $approval->update([
                'status' => $approve ? 'disetujui' : 'ditolak',
                'decided_via' => $via,
                'decided_at' => now(),
                'payload' => array_merge($approval->payload ?? [], array_filter(['alasan' => $reason])),
            ]);

            $order->update(['status' => $approve ? 'menunggu_pembayaran' : 'ditolak']);

            // Kuota baru dikunci setelah pemilik setuju
            if ($approve) {
                DailyQuota::whereDate('date', $order->delivery_date)->increment('used', $quantity);
            }

            AgentLog::create([
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'type' => 'persetujuan',
                'message' => ($approve ? 'DISETUJUI' : 'DITOLAK') . " oleh pemilik via {$via}" . ($reason ? " (alasan: {$reason})" : ''),
            ]);
        });

        $this->notifier->toCustomer($order->customer, $this->buyerMessage($order, $approve, $reason), $order->id);

        return [
            'ok' => true,
            'message' => "Pesanan {$order->code} " . ($approve ? 'DISETUJUI' : 'DITOLAK') . '. Pembeli sudah dikabari.',
        ];
    }

    private function buyerMessage($order, bool $approve, ?string $reason): string
    {
        $name = $order->customer->name ?: 'kak';
        $store = config('wagent.store_name');
        $total = 'Rp' . number_format($order->total, 0, ',', '.');

        if ($approve) {
            return "Kabar baik kak {$name}! 🎉 Pesanan *{$order->code}* sudah dikonfirmasi oleh {$store}.\n"
                . "Total pembayaran: *{$total}*\n"
                . 'Silakan bayar ke: ' . config('wagent.payment_info') . "\n"
                . 'Setelah transfer, kirim foto bukti transfernya di chat ini ya 🙏';
        }

        return "Mohon maaf kak {$name} 🙏 Pesanan *{$order->code}* belum bisa kami terima"
            . ($reason ? " karena {$reason}" : '') . ".\n"
            . 'Kakak bisa pilih tanggal atau menu lain, nanti kami bantu lagi ya 😊';
    }
}