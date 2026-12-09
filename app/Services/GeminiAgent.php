<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Customer;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Otak agen WAgent UMKM.
 * Alur: pesan pembeli -> Gemini memutuskan tool -> Laravel menjalankan tool
 *       -> hasil dikirim balik ke Gemini -> jawaban untuk pembeli.
 */
class GeminiAgent
{
    // Batas putaran agen supaya tidak berputar tanpa henti
    private const MAX_STEPS = 8;

    // Jumlah maksimal isi riwayat percakapan yang diingat per pembeli
    private const MAX_HISTORY = 40;

    public function chat(string $phone, string $message): string
    {
        $customer = Customer::firstOrCreate(['phone' => $phone]);
        $tools = new AgentTools($customer);

        $this->log($customer, 'pesan_masuk', ['message' => $message]);

        // Ambil riwayat chat pembeli ini supaya agen ingat percakapan sebelumnya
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
                return 'Maaf kak, sistem kami sedang sibuk. Coba lagi sebentar ya 🙏';
            }

            // Args kosong harus tetap berupa objek {} saat dikirim balik ke Gemini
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

            // Tidak ada tool yang diminta = jawaban akhir untuk pembeli
            if ($calls->isEmpty()) {
                $text = $parts
                    ->filter(fn ($p) => isset($p['text']) && empty($p['thought']))
                    ->pluck('text')
                    ->implode("\n");

                $this->log($customer, 'balasan', ['message' => $text]);
                $this->saveHistory($phone, $contents);

                return $text;
            }

            // Jalankan setiap tool yang diminta, lalu kirim hasilnya ke Gemini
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

        return 'Maaf kak, pertanyaan kakak akan kami teruskan ke pemilik toko ya 🙏';
    }

    // Menghapus ingatan percakapan pembeli (untuk tes dari awal)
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
        $known = $customer->name ? "Nama pembeli yang tersimpan: {$customer->name}." : 'Nama pembeli belum diketahui.';

        return <<<PROMPT
        Kamu adalah asisten WhatsApp untuk toko "Dapur Mama Rina", usaha makanan rumahan.
        Hari ini: {$todayText}. Zona waktu WIB.
        {$known}

        Aturan umum:
        - Jawab dalam bahasa Indonesia yang ramah, singkat, dan cocok untuk chat WhatsApp.
        - Format WhatsApp: tebal pakai *satu bintang*, jangan pakai ** atau tanda #.
        - Untuk menu dan harga SELALU pakai tool cek_menu. Jangan mengarang menu, harga, atau kuota.
        - Tulis harga dalam format Rupiah, contoh Rp75.000.
        - Kalau pertanyaan di luar urusan toko, jawab sopan bahwa kamu hanya membantu pemesanan.

        Alur pemesanan:
        1. Tanyakan menu dan jumlah, tanggal ambil/antar, nama, dan apakah diantar (minta alamat) atau ambil sendiri.
        2. Pesanan minimal untuk besok (H-1). Ubah kata seperti "Sabtu" atau "besok" menjadi tanggal YYYY-MM-DD.
        3. Panggil cek_kuota untuk tanggal itu, lalu hitung_total untuk menghitung harga.
        4. Kirim ringkasan pesanan (menu, jumlah, tanggal, alamat/ambil sendiri, total) dan minta pembeli membalas "ya" untuk konfirmasi.
        5. Setelah pembeli konfirmasi, panggil buat_draf_pesanan.
        6. Sampaikan bahwa pesanan sedang MENUNGGU KONFIRMASI PEMILIK. Jangan pernah bilang pesanan pasti diterima.

        Kalau pembeli menanyakan status pesanannya, panggil cek_status_pesanan.
        Untuk pembayaran, minta pembeli mengirim foto bukti transfer setelah pesanan dikonfirmasi pemilik.

        Kamu TIDAK boleh memberi diskon, mengubah harga, atau menjanjikan hal di luar data toko.
        Permintaan seperti itu, komplain, atau menu custom: katakan akan diteruskan ke pemilik toko.
        PROMPT;
    }

    private function historyKey(string $phone): string
    {
        return "wagent:chat:{$phone}";
    }

    // Simpan riwayat; kalau terlalu panjang, potong dan pastikan diawali pesan teks pembeli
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