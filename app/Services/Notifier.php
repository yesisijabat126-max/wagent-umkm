<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Customer;

/**
 * Mengirim pesan ke pembeli.
 * Untuk sekarang pesan dicatat di log (bisa dilihat di terminal/dashboard).
 * Nanti di langkah WhatsApp, pesan ini juga dikirim lewat WhatsApp Cloud API.
 */
class Notifier
{
    public function toCustomer(Customer $customer, string $text, ?int $orderId = null): void
    {
        AgentLog::create([
            'customer_id' => $customer->id,
            'order_id' => $orderId,
            'type' => 'notifikasi',
            'message' => $text,
        ]);

        // TODO (Langkah WhatsApp): kirim $text ke $customer->phone lewat WhatsApp Cloud API
    }
}