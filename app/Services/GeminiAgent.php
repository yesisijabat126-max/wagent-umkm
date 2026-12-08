<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Menu;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class GeminiAgent
{
    // Batas putaran agen supaya tidak berputar tanpa henti
    private const MAX_STEPS = 5;

    public function chat(string $message): string
    {
        AgentLog::create(['type' => 'pesan_masuk', 'message' => $message]);

        $contents = [
            ['role' => 'user', 'parts' => [['text' => $message]]],
        ];

        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->timeout(60)
                ->retry([2000, 5000, 10000], when: fn ($e) => $e instanceof RequestException
                    && in_array($e->response->status(), [429, 500, 503]))
                ->post($this->endpoint(), [
                    'system_instruction' => ['parts' => [['text' => $this->systemPrompt()]]],
                    'contents' => $contents,
                    'tools' => [['function_declarations' => $this->tools()]],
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

            // Simpan jawaban Gemini ke riwayat percakapan
            $contents[] = $content;
            $parts = collect($content['parts']);

            // Apakah Gemini meminta tool dijalankan?
            $calls = $parts->pluck('functionCall')->filter();

            if ($calls->isEmpty()) {
                // Tidak ada tool, berarti ini jawaban akhir untuk pembeli
                $text = $parts
                    ->filter(fn ($p) => isset($p['text']) && empty($p['thought']))
                    ->pluck('text')
                    ->implode("\n");

                AgentLog::create(['type' => 'balasan', 'message' => $text]);

                return $text;
            }

            // Jalankan setiap tool yang diminta, lalu kirim hasilnya ke Gemini
            $toolResponses = [];
            foreach ($calls as $call) {
                $name = $call['name'];
                $args = (array) ($call['args'] ?? []);

                AgentLog::create(['type' => 'tool_call', 'tool_name' => $name, 'input' => $args]);

                $result = $this->runTool($name, $args);

                AgentLog::create(['type' => 'tool_result', 'tool_name' => $name, 'output' => $result]);

                $functionResponse = ['name' => $name, 'response' => ['result' => $result]];
                if (isset($call['id'])) {
                    $functionResponse['id'] = $call['id'];
                }
                $toolResponses[] = ['functionResponse' => $functionResponse];
            }

            $contents[] = ['role' => 'user', 'parts' => $toolResponses];
        }

        return 'Maaf kak, pesanan kakak akan kami teruskan ke pemilik toko ya 🙏';
    }

    private function endpoint(): string
    {
        return 'https://generativelanguage.googleapis.com/v1beta/models/'
            . config('services.gemini.model') . ':generateContent';
    }

    private function systemPrompt(): string
    {
        return <<<PROMPT
        Kamu adalah asisten WhatsApp untuk toko "Dapur Mama Rina", usaha makanan rumahan.
        Aturan:
        - Jawab dalam bahasa Indonesia yang ramah, singkat, dan cocok untuk chat WhatsApp.
        - Untuk informasi menu dan harga, SELALU gunakan tool cek_menu. Jangan mengarang menu atau harga.
        - Tulis harga dalam format Rupiah, contoh Rp75.000.
        - Kalau pertanyaan di luar urusan toko, jawab sopan bahwa kamu hanya membantu pemesanan.
        PROMPT;
    }

    // Daftar tool yang boleh dipanggil Gemini
    private function tools(): array
    {
        return [
            [
                'name' => 'cek_menu',
                'description' => 'Mengambil daftar menu yang tersedia beserta harga, satuan, dan deskripsinya dari database toko.',
            ],
        ];
    }

    // Tempat Laravel benar-benar menjalankan tool
    private function runTool(string $name, array $args): array
    {
        return match ($name) {
            'cek_menu' => Menu::where('is_available', true)
                ->get(['name', 'price', 'unit', 'description'])
                ->toArray(),
            default => ['error' => "Tool {$name} tidak dikenal"],
        };
    }
}