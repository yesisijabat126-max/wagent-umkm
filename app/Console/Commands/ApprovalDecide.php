<?php

namespace App\Console\Commands;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Services\ApprovalService;
use Illuminate\Console\Command;

class ApprovalDecide extends Command
{
    protected $signature = 'approval:decide
        {id : ID persetujuan (lihat dengan approval:list)}
        {keputusan : ok atau tolak}
        {--alasan= : Alasan kalau menolak}';

    protected $description = 'Pemilik toko menyetujui atau menolak aksi agen';

    public function handle(ApprovalService $service): int
    {
        $approval = Approval::find($this->argument('id'));
        if (! $approval) {
            $this->error('Persetujuan dengan ID itu tidak ditemukan.');

            return self::FAILURE;
        }

        $keputusan = strtolower($this->argument('keputusan'));
        if (! in_array($keputusan, ['ok', 'tolak'])) {
            $this->error("Keputusan harus 'ok' atau 'tolak'.");

            return self::FAILURE;
        }

        $result = $service->decide($approval, $keputusan === 'ok', 'terminal', $this->option('alasan'));

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        // Tampilkan pesan yang dikirim ke pembeli
        $notif = AgentLog::where('order_id', $approval->order_id)
            ->where('type', 'notifikasi')
            ->latest('id')
            ->first();

        if ($notif) {
            $this->newLine();
            $this->line('Pesan ke pembeli:');
            $this->line($notif->message);
        }

        return self::SUCCESS;
    }
}