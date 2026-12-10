<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Customer;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Agen layanan pelanggan berbasis Gemini function calling.
 *
 * Alur: pesan pembeli -> model memilih tool -> tool dijalankan di server
 *       -> hasil dikembalikan ke model -> balasan untuk pembeli.
 */
class GeminiAgent
{
    /** Batas putaran tool calling dalam satu pesan. */
    private const MAX_STEPS = 8;

    /** Jumlah maksimal entri riwayat percakapan per pembeli. */
    private const MAX_HISTORY = 40;

    public function chat(string $phone, string $message): string
    {
        $customer = Customer::firstOrCreate(['phone' => $phone]);
        $tools = new AgentTools($customer);

        $this->log($customer, 'pesan_masuk', ['message' => $message]);

        $contents = Cache::get($this->historyKey($phone), []);
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->timeout(60)
                ->retry([2000, 5000, 10000], when: fn ($e) => $e instanceof RequestException
                    && in_array($e->response->status(), [429, 500, 503]))
                ->post($this->endpoint(), [
                    'system_instruction' => ['parts' => [['text' => $this->systemPrompt($customer)]]],
                    'contents' => $contents,
                    'tools' => [['function_declarations' => AgentTools::declarations()]],
                ])
                ->throw()
                ->json();

            $content = $response['candidates'][0]['content'] ?? null;
            if (! $content) {
                return 'Maaf kak, sistem kami sedang sibuk. Mohon coba lagi sebentar ya.';
            }

            // Argumen kosong harus dikirim balik sebagai objek JSON {}, bukan array []
            $content['parts'] = collect($content['parts'] ?? [])
                ->map(function ($part) {
                    if (isset($part['functionCall']) && empty($part['functionCall']['args'])) {
                        $part['functionCall']['args'] = new \stdClass();
                    }

                    return $part;
                })
                ->all();

            $contents[] = $content;
            $parts = collect($content['parts']);
            $calls = $parts->pluck('functionCall')->filter();

            // Tanpa permintaan tool berarti ini balasan akhir untuk pembeli
            if ($calls->isEmpty()) {
                $text = $parts
                    ->filter(fn ($p) => isset($p['text']) && empty($p['thought']))
                    ->pluck('text')
                    ->implode("\n");

                $this->log($customer, 'balasan', ['message' => $text]);
                $this->saveHistory($phone, $contents);

                return $text;
            }

            $toolResponses = [];
            foreach ($calls as $call) {
                $name = $call['name'];
                $args = json_decode(json_encode($call['args'] ?? []), true) ?: [];

                $this->log($customer, 'tool_call', ['tool_name' => $name, 'input' => $args]);

                $result = $tools->run($name, $args);

                $this->log($customer, 'tool_result', [
                    'tool_name' => $name,
                    'output' => $result,
                    'order_id' => $result['order_id'] ?? null,
                ]);

                $functionResponse = ['name' => $name, 'response' => ['result' => $result]];
                if (isset($call['id'])) {
                    $functionResponse['id'] = $call['id'];
                }
                $toolResponses[] = ['functionResponse' => $functionResponse];
            }

            $contents[] = ['role' => 'user', 'parts' => $toolResponses];
        }

        $this->log($customer, 'eskalasi', ['message' => 'Agen mencapai batas langkah.']);
        $this->saveHistory($phone, $contents);

        return 'Maaf kak, pertanyaan kakak akan kami teruskan ke pemilik toko ya.';
    }

    /**
     * Menghapus riwayat percakapan pembeli dari cache.
     */
    public function reset(string $phone): void
    {
        Cache::forget($this->historyKey($phone));
    }

    private function endpoint(): string
    {
        return 'https://generativelanguage.googleapis.com/v1beta/models/'
            . config('services.gemini.model') . ':generateContent';
    }

    private function systemPrompt(Customer $customer): string
    {
        $today = now('Asia/Jakarta');
        $todayText = $today->toDateString() . ' (' . $today->locale('id')->dayName . ')';

        $store = config('wagent.store_name');
        $address = config('wagent.store_address') ?: '-';
        $hours = config('wagent.open_hours') ?: '-';
        $shipping = (int) config('wagent.shipping_fee', 10000);
        $shippingText = $shipping > 0 ? 'Rp' . number_format($shipping, 0, ',', '.') : 'gratis';
        $minDays = (int) config('wagent.min_days_ahead', 1);
        $minDaysText = $minDays === 0 ? 'boleh untuk hari ini' : "minimal H-{$minDays}";
        $known = $customer->name ? "Nama pembeli: {$customer->name}." : 'Nama pembeli belum diketahui.';

        return <<<PROMPT
        Kamu adalah admin WhatsApp toko "{$store}", usaha makanan rumahan.
        Hari ini: {$todayText}, zona waktu WIB.
        {$known}

        Informasi toko:
        - Alamat (untuk ambil sendiri): {$address}
        - Jam buka: {$hours}
        - Ongkir antar: {$shippingText}
        - Pemesanan: {$minDaysText}

        Gaya bahasa:
        - Bahasa Indonesia yang sopan, hangat, dan natural seperti admin toko. Panggil pembeli "kak".
        - Jawaban singkat dan jelas, cocok untuk WhatsApp. Emoji secukupnya.
        - Format tebal memakai *satu bintang*. Jangan memakai ** atau tanda #.
        - Kalau pembeli bertanya apakah ini bot atau AI, jawab jujur bahwa kamu asisten otomatis toko yang dibantu AI, dan keputusan pesanan tetap dari pemilik.

        Aturan data:
        - Menu dan harga SELALU diambil dari tool cek_menu. Jangan mengarang menu, harga, atau kuota.
        - Tulis harga dalam format Rupiah, contoh Rp75.000.
        - Pertanyaan di luar urusan toko dijawab sopan bahwa kamu hanya membantu pemesanan.

        Alur pemesanan:
        1. Tanyakan menu dan jumlah, tanggal ambil/antar, nama, dan apakah diantar (minta alamat) atau ambil sendiri.
        2. Ubah kata seperti "Sabtu" atau "besok" menjadi tanggal YYYY-MM-DD.
        3. Panggil cek_kuota untuk tanggal itu, lalu hitung_total untuk menghitung harga.
        4. Kirim ringkasan pesanan (menu, jumlah, tanggal, alamat atau ambil sendiri, total) dan minta pembeli membalas "ya".
        5. Setelah pembeli konfirmasi, panggil buat_draf_pesanan.
        6. Sampaikan bahwa pesanan sedang menunggu konfirmasi pemilik. Jangan pernah menyatakan pesanan pasti diterima.

        Status dan pembayaran:
        - Kalau pembeli menanyakan pesanannya, panggil cek_status_pesanan.
        - Pembayaran dilakukan setelah pesanan dikonfirmasi pemilik; minta pembeli mengirim foto bukti transfer.

        Batasan:
        - Kamu tidak boleh memberi diskon, mengubah harga, atau menjanjikan hal di luar data toko.
        - Permintaan diskon, komplain, atau menu custom: sampaikan bahwa akan diteruskan ke pemilik toko.
        PROMPT;
    }

    private function historyKey(string $phone): string
    {
        return "wagent:chat:{$phone}";
    }

    /**
     * Menyimpan riwayat percakapan. Bila terlalu panjang, riwayat dipotong
     * dan dipastikan diawali pesan teks dari pembeli.
     */
    private function saveHistory(string $phone, array $contents): void
    {
        if (count($contents) > self::MAX_HISTORY) {
            $contents = array_slice($contents, -self::MAX_HISTORY);

            while ($contents && ! $this->isUserText($contents[0])) {
                array_shift($contents);
            }
        }

        Cache::put($this->historyKey($phone), $contents, now()->addHours(2));
    }

    private function isUserText(array $content): bool
    {
        return ($content['role'] ?? null) === 'user'
            && isset($content['parts'][0]['text']);
    }

    private function log(Customer $customer, string $type, array $data = []): void
    {
        AgentLog::create(array_merge([
            'customer_id' => $customer->id,
            'type' => $type,
        ], $data));
    }
}