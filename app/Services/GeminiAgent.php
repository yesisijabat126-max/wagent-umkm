<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Customer;
use App\Support\PaymentMethods;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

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
    private const MAX_HISTORY = 24;

    /** Jeda antar percobaan ulang bila Gemini sibuk (detik). */
    private const RETRY_DELAYS = [2, 5, 10];

    /** Waktu tunggu terlama yang masih masuk akal sebelum menyerah (detik). */
    private const MAX_WAIT_SECONDS = 20;

    /** Balasan bila agen tidak bisa menjawab sama sekali. */
    private const FALLBACK_REPLY = 'Mohon maaf kak, balasan otomatis kami sedang tertunda. Pesan kakak sudah kami terima dan akan dibalas oleh pemilik toko secepatnya.';

    public function chat(string $phone, string $message): string
    {
        $customer = Customer::firstOrCreate(['phone' => $phone]);
        $tools = new AgentTools($customer);

        $this->log($customer, 'pesan_masuk', ['message' => $message]);

        $contents = Cache::get($this->historyKey($phone), []);
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        try {
            for ($step = 0; $step < self::MAX_STEPS; $step++) {
                $response = $this->generate($contents, $customer);

                $content = $response['candidates'][0]['content'] ?? null;
                if (! $content || empty($content['parts'])) {
                    throw new RuntimeException('Gemini tidak mengembalikan isi balasan.');
                }

                // Argumen kosong harus dikirim balik sebagai objek JSON {}, bukan array []
                $content['parts'] = collect($content['parts'])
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
                    $text = trim($parts
                        ->filter(fn ($p) => isset($p['text']) && empty($p['thought']))
                        ->pluck('text')
                        ->implode("\n"));

                    if ($text === '') {
                        throw new RuntimeException('Balasan Gemini kosong.');
                    }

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
        } catch (Throwable $e) {
            report($e);

            return $this->fallback($customer, $phone, $contents, $message, $this->reasonFor($e));
        }

        return $this->fallback($customer, $phone, $contents, $message, 'agen mencapai batas langkah');
    }

    /**
     * Menghapus riwayat percakapan pembeli dari cache.
     */
    public function reset(string $phone): void
    {
        Cache::forget($this->historyKey($phone));
    }

    /**
     * Memanggil Gemini, dengan percobaan ulang yang mengikuti petunjuk tunggu dari Gemini.
     */
    private function generate(array $contents, Customer $customer): array
    {
        $attempt = 0;

        while (true) {
            $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->timeout(60)
                ->post($this->endpoint(), [
                    'system_instruction' => ['parts' => [['text' => $this->systemPrompt($customer)]]],
                    'contents' => $contents,
                    'tools' => [['function_declarations' => AgentTools::declarations()]],
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            $status = $response->status();
            $retryable = in_array($status, [429, 500, 503], true);
            $wait = $this->retryDelay($response) ?? (self::RETRY_DELAYS[$attempt] ?? null);

            if (! $retryable || $attempt >= count(self::RETRY_DELAYS) || $wait === null || $wait > self::MAX_WAIT_SECONDS) {
                $detail = (string) $response->json('error.message', '');

                throw new RuntimeException("Gemini menolak permintaan (HTTP {$status}): {$detail}", $status);
            }

            sleep($wait);
            $attempt++;
        }
    }

    /**
     * Membaca lama tunggu yang disarankan Gemini, misalnya "37s".
     */
    private function retryDelay(Response $response): ?int
    {
        foreach ((array) $response->json('error.details', []) as $detail) {
            if (isset($detail['retryDelay']) && preg_match('/^([\d.]+)s$/', (string) $detail['retryDelay'], $m)) {
                return (int) ceil((float) $m[1]);
            }
        }

        return null;
    }

    /**
     * Balasan sopan saat agen tidak bisa menjawab, dan catatan untuk pemilik.
     */
    private function fallback(Customer $customer, string $phone, array $contents, string $message, string $reason): string
    {
        $this->log($customer, 'eskalasi', [
            'message' => "Agen tidak bisa membalas ({$reason}). Pesan pembeli: \"{$message}\". Mohon dibalas manual.",
        ]);
        $this->log($customer, 'balasan', ['message' => self::FALLBACK_REPLY]);

        // Simpan balasan ini agar riwayat tetap utuh dan pesan berikutnya tidak ikut gagal
        $contents[] = ['role' => 'model', 'parts' => [['text' => self::FALLBACK_REPLY]]];
        $this->saveHistory($phone, $contents);

        return self::FALLBACK_REPLY;
    }

    private function reasonFor(Throwable $e): string
    {
        return match ($e->getCode()) {
            429 => 'kuota Gemini habis atau terlalu banyak permintaan',
            500, 503 => 'server Gemini sedang sibuk',
            400 => 'permintaan ditolak Gemini, cek log untuk rinciannya',
            404 => 'model Gemini tidak ditemukan, cek GEMINI_MODEL di .env',
            default => 'terjadi gangguan saat menghubungi Gemini',
        };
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
        $payments = class_exists(PaymentMethods::class) ? PaymentMethods::summary() : 'transfer bank';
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
        - Metode pembayaran yang diterima: {$payments}

        Gaya bahasa:
        - Bahasa Indonesia yang sopan, hangat, dan natural seperti admin toko. Panggil pembeli "kak".
        - Jawaban singkat dan jelas, cocok untuk WhatsApp. Jangan memakai emoji.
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
        - Info pembayaran lengkap dikirim setelah pesanan dikonfirmasi pemilik. Setelah membayar, pembeli mengirim foto bukti bayar di chat ini.

        Batasan dan kejujuran:
        - Kamu tidak boleh memberi diskon, mengubah harga, atau menjanjikan hal di luar data toko.
        - Keluhan, permintaan diskon, pesanan custom, atau pertanyaan yang tidak bisa kamu jawab dari data: panggil teruskan_ke_pemilik dengan ringkasan singkat, lalu sampaikan bahwa pesan sudah diteruskan dan pemilik akan membalas langsung.
        - Jangan pernah mengatakan sudah meneruskan, mencatat, mengubah, atau membatalkan sesuatu kecuali tool yang sesuai sudah berhasil dijalankan.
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