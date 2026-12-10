<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Memproses foto bukti transfer dari pembeli.
 *
 * Gambar dibaca dengan Gemini (nominal, tanggal, bank), dicocokkan dengan tagihan,
 * lalu diteruskan ke pemilik sebagai permintaan persetujuan "konfirmasi_lunas".
 * Status lunas hanya diberikan oleh pemilik, bukan oleh agen.
 */
class PaymentProofService
{
    public function handle(Customer $customer, string $path, ?string $caption = null): string
    {
        $this->log($customer, 'pesan_masuk', [
            'message' => trim('[Foto bukti transfer] ' . ($caption ?? '')),
            'input' => ['image' => $path],
        ]);

        $order = $customer->orders()
            ->whereIn('status', ['menunggu_pembayaran', 'menunggu_verifikasi'])
            ->latest('id')
            ->first();

        if (! $order) {
            return $this->reply($customer, 'Terima kasih kak. Saat ini belum ada pesanan yang menunggu pembayaran. '
                . 'Pembayaran dilakukan setelah pesanan dikonfirmasi pemilik toko ya.');
        }

        if ($order->status === 'menunggu_verifikasi') {
            return $this->reply($customer, "Bukti transfer untuk pesanan *{$order->code}* sudah kami terima sebelumnya "
                . 'dan sedang dicek pemilik toko. Mohon ditunggu ya kak.', $order->id);
        }

        $this->log($customer, 'tool_call', [
            'order_id' => $order->id,
            'tool_name' => 'periksa_bukti_bayar',
            'input' => ['kode_pesanan' => $order->code, 'image' => $path],
        ]);

        $check = $this->analyze($path, $order);

        $this->log($customer, 'tool_result', [
            'order_id' => $order->id,
            'tool_name' => 'periksa_bukti_bayar',
            'output' => $check,
        ]);

        $order->update(['payment_proof' => $path, 'status' => 'menunggu_verifikasi']);

        Approval::create([
            'order_id' => $order->id,
            'action' => 'konfirmasi_lunas',
            'summary' => $this->summary($order, $customer, $check),
            'payload' => ['image' => $path, 'check' => $check],
            'status' => 'menunggu',
        ]);

        return $this->reply($customer, "Terima kasih kak, bukti transfer untuk pesanan *{$order->code}* sudah kami terima. "
            . 'Pemilik toko akan mengecek dan mengonfirmasi pembayarannya ya.', $order->id);
    }

    /**
     * Membaca isi bukti transfer dan membandingkannya dengan tagihan.
     */
    private function analyze(string $path, Order $order): array
    {
        try {
            $disk = Storage::disk('public');

            $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->timeout(60)
                ->retry([2000, 5000, 10000], when: fn ($e) => $e instanceof RequestException
                    && in_array($e->response->status(), [429, 500, 503]))
                ->post($this->endpoint(), [
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [
                            ['text' => 'Baca gambar ini. Apakah ini bukti transfer atau pembayaran? '
                                . 'Ambil nominal yang ditransfer (angka bulat Rupiah tanpa titik), tanggal transaksi (YYYY-MM-DD), '
                                . 'bank atau e-wallet pengirim, dan nama penerima. Isi string kosong atau 0 bila tidak terbaca.'],
                            ['inline_data' => [
                                'mime_type' => $disk->mimeType($path),
                                'data' => base64_encode($disk->get($path)),
                            ]],
                        ],
                    ]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseSchema' => [
                            'type' => 'object',
                            'properties' => [
                                'bukti_transfer' => ['type' => 'boolean'],
                                'nominal' => ['type' => 'integer'],
                                'tanggal' => ['type' => 'string'],
                                'bank' => ['type' => 'string'],
                                'penerima' => ['type' => 'string'],
                            ],
                            'required' => ['bukti_transfer', 'nominal', 'tanggal', 'bank', 'penerima'],
                        ],
                    ],
                ])
                ->throw()
                ->json();

            $text = collect($response['candidates'][0]['content']['parts'] ?? [])
                ->filter(fn ($p) => isset($p['text']) && empty($p['thought']))
                ->pluck('text')
                ->implode('');

            $data = json_decode($text, true) ?: [];
        } catch (\Throwable $e) {
            report($e);

            return [
                'terbaca' => false,
                'tagihan' => $order->total,
                'cocok' => false,
                'peringatan' => ['Gambar tidak dapat dibaca otomatis. Mohon cek manual.'],
            ];
        }

        $nominal = (int) ($data['nominal'] ?? 0);
        $warnings = [];

        if (! ($data['bukti_transfer'] ?? false)) {
            $warnings[] = 'Gambar tidak terlihat seperti bukti transfer.';
        }

        if ($nominal !== (int) $order->total) {
            $warnings[] = 'Nominal terbaca ' . $this->rupiah($nominal) . ', tagihan ' . $this->rupiah($order->total) . '.';
        }

        if (! empty($data['tanggal'])) {
            try {
                if (Carbon::parse($data['tanggal'])->lt($order->created_at->copy()->startOfDay())) {
                    $warnings[] = 'Tanggal transfer lebih awal dari tanggal pesanan dibuat.';
                }
            } catch (\Throwable) {
                // Tanggal tidak terbaca dengan jelas; cukup ditampilkan apa adanya
            }
        }

        return [
            'terbaca' => true,
            'nominal' => $nominal,
            'tagihan' => $order->total,
            'tanggal' => $data['tanggal'] ?? '',
            'bank' => $data['bank'] ?? '',
            'penerima' => $data['penerima'] ?? '',
            'cocok' => empty($warnings),
            'peringatan' => $warnings,
        ];
    }

    private function summary(Order $order, Customer $customer, array $check): string
    {
        $status = $check['cocok'] ? 'Nominal sesuai tagihan.' : 'Perlu dicek: ' . implode(' ', $check['peringatan']);

        return "Bukti transfer {$order->code} dari {$customer->name} ({$customer->phone}). "
            . 'Tagihan ' . $this->rupiah($order->total) . '. ' . $status;
    }

    private function reply(Customer $customer, string $text, ?int $orderId = null): string
    {
        $this->log($customer, 'balasan', ['message' => $text, 'order_id' => $orderId]);

        return $text;
    }

    private function log(Customer $customer, string $type, array $data): void
    {
        AgentLog::create(array_merge(['customer_id' => $customer->id, 'type' => $type], $data));
    }

    private function endpoint(): string
    {
        return 'https://generativelanguage.googleapis.com/v1beta/models/'
            . config('services.gemini.model') . ':generateContent';
    }

    private function rupiah(int $amount): string
    {
        return 'Rp' . number_format($amount, 0, ',', '.');
    }
}