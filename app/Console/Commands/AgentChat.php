<?php

namespace App\Console\Commands;

use App\Services\GeminiAgent;
use Illuminate\Console\Command;

class AgentChat extends Command
{
    protected $signature = 'agent:chat {pesan : Pesan dari pembeli}';

    protected $description = 'Tes agen WAgent UMKM dari terminal';

    public function handle(GeminiAgent $agent): int
    {
        $this->line('Pembeli : ' . $this->argument('pesan'));
        $this->info('Agen    : ' . $agent->chat($this->argument('pesan')));

        return self::SUCCESS;
    }
}