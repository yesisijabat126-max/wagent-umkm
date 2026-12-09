<?php

namespace App\Console\Commands;

use App\Services\GeminiAgent;
use Illuminate\Console\Command;

class AgentChat extends Command
{
    protected $signature = 'agent:chat
        {pesan? : Pesan dari pembeli (kosongkan untuk mode percakapan)}
        {--phone=6281200000001 : Nomor WhatsApp pembeli (simulasi)}
        {--reset : Hapus ingatan percakapan pembeli ini}';

    protected $description = 'Tes agen WAgent UMKM dari terminal';

    public function handle(GeminiAgent $agent): int
    {
        $phone = (string) $this->option('phone');

        if ($this->option('reset')) {
            $agent->reset($phone);
            $this->warn("Ingatan percakapan untuk {$phone} sudah dihapus.");
        }

        // Mode satu pesan: php artisan agent:chat "pesan"
        if ($pesan = $this->argument('pesan')) {
            $this->line('Pembeli : ' . $pesan);
            $this->info('Agen    : ' . $agent->chat($phone, $pesan));

            return self::SUCCESS;
        }

        // Mode percakapan: ketik pesan terus-menerus, ketik "keluar" untuk berhenti
        $this->comment("Mode percakapan sebagai {$phone}. Ketik 'keluar' untuk berhenti.");

        while (true) {
            $pesan = trim((string) $this->ask('Pembeli'));

            if ($pesan === '') {
                continue;
            }

            if (in_array(strtolower($pesan), ['keluar', 'exit', 'quit'])) {
                break;
            }

            $this->info('Agen    : ' . $agent->chat($phone, $pesan));
            $this->newLine();
        }

        return self::SUCCESS;
    }
}