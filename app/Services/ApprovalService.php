<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\DailyQuota;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan pemilik toko atas aksi yang disiapkan agen (human-in-the-loop).
 * Dipakai oleh dashboard, terminal, dan nantinya balasan WhatsApp pemilik.
 */
class ApprovalService
{
    public function __construct(private Notifier $notifier)
    {
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function decide(Approval $approval, bool $approve, string $via = 'dashboard', ?string $reason = null): array
    {
        if ($approval->status !== 'menunggu') {
            return ['ok' => false, 'message' => "Persetujuan #{$approval->id} sudah diputuskan sebelumnya ({$approval->status})."];
        }

        $order = $approval->order()->with(['customer', 'items'])->first();
        if (! $order) {
            return ['ok' => false, 'message' => 'Pesanan untuk persetujuan ini tidak ditemukan.'];
        }

        return match ($approval->action) {
            'terima_pesanan' => $this->decideOrder($approval, $order, $approve, $via, $reason),
            'konfirmasi_lunas' => $this->decidePayment($approval, $order, $approve, $via, $reason),
            default => ['ok' => false, 'message' => "Jenis persetujuan {$approval->action} tidak dikenal."],
        };
    }

    /**
     * Menerima atau menolak pesanan baru. Kuota produksi baru terpakai setelah disetujui.
     */
    private function decideOrder(Approval $approval, Order $order, bool $approve, string $via, ?string $reason): array
    {
        $quantity = $order->items->sum('quantity');

        if ($approve) {
            $quota = DailyQuota::whereDate('date', $order->delivery_date)->first();
            if (! $quota || $quota->remaining() < $quantity) {
                return ['ok' => false, 'message' => 'Kuota produksi tanggal ' . $order->delivery_date->format('d-m-Y') . ' sudah tidak cukup.'];
            }
        }

        $this->record($approval, $order, $approve, $via, $reason, $approve ? 'menunggu_pembayaran' : 'ditolak', function () use ($approve, $order, $quantity) {
            if ($approve) {
                DailyQuota::whereDate('date', $order->delivery_date)->increment('used', $quantity);
            }
        });

        $name = $order->customer->name ?: 'kak';
        $message = $approve
            ? "Kabar baik kak {$name}, pesanan *{$order->code}* sudah dikonfirmasi oleh " . config('wagent.store_name') . ".\n"
                . 'Total pembayaran: *' . $this->rupiah($order->total) . "*\n"
                . 'Silakan bayar ke: ' . config('wagent.payment_info') . "\n"
                . 'Setelah transfer, kirim foto bukti transfernya di chat ini ya.'
            : "Mohon maaf kak {$name}, pesanan *{$order->code}* belum bisa kami terima"
                . ($reason ? " karena {$reason}" : '') . ".\n"
                . 'Kakak bisa pilih tanggal atau menu lain, nanti kami bantu lagi.';

        $this->notifier->toCustomer($order->customer, $message, $order->id);

        return ['ok' => true, 'message' => "Pesanan {$order->code} " . ($approve ? 'disetujui' : 'ditolak') . '. Pembeli sudah dikabari.'];
    }

    /**
     * Mengonfirmasi atau menolak bukti transfer.
     */
    private function decidePayment(Approval $approval, Order $order, bool $approve, string $via, ?string $reason): array
    {
        if ($order->status !== 'menunggu_verifikasi') {
            return ['ok' => false, 'message' => "Pesanan {$order->code} tidak sedang menunggu verifikasi pembayaran."];
        }

        $this->record($approval, $order, $approve, $via, $reason, $approve ? 'lunas' : 'menunggu_pembayaran');

        $name = $order->customer->name ?: 'kak';
        $message = $approve
            ? "Terima kasih kak {$name}, pembayaran pesanan *{$order->code}* sudah kami terima.\n"
                . 'Pesanan masuk jadwal produksi untuk ' . $order->delivery_date->locale('id')->translatedFormat('l, d F Y') . '.'
            : "Mohon maaf kak {$name}, bukti transfer untuk pesanan *{$order->code}* belum bisa kami konfirmasi"
                . ($reason ? " karena {$reason}" : '') . ".\n"
                . 'Silakan kirim ulang foto bukti transfer yang jelas ya.';

        $this->notifier->toCustomer($order->customer, $message, $order->id);

        return ['ok' => true, 'message' => "Pembayaran {$order->code} " . ($approve ? 'dikonfirmasi lunas' : 'ditolak') . '. Pembeli sudah dikabari.'];
    }

    private function record(Approval $approval, Order $order, bool $approve, string $via, ?string $reason, string $newStatus, ?callable $extra = null): void
    {
        DB::transaction(function () use ($approval, $order, $approve, $via, $reason, $newStatus, $extra) {
            $approval->update([
                'status' => $approve ? 'disetujui' : 'ditolak',
                'decided_via' => $via,
                'decided_at' => now(),
                'payload' => array_merge($approval->payload ?? [], array_filter(['alasan' => $reason])),
            ]);

            $order->update(['status' => $newStatus]);

            if ($extra) {
                $extra();
            }

            $label = $approval->action === 'konfirmasi_lunas' ? 'Pembayaran' : 'Pesanan';

            AgentLog::create([
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'type' => 'persetujuan',
                'message' => "{$label} " . ($approve ? 'disetujui' : 'ditolak') . " oleh pemilik via {$via}"
                    . ($reason ? " (alasan: {$reason})" : ''),
            ]);
        });
    }

    private function rupiah(int $amount): string
    {
        return 'Rp' . number_format($amount, 0, ',', '.');
    }
}