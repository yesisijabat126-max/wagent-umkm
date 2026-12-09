<?php

namespace App\Console\Commands;

use App\Models\Approval;
use Illuminate\Console\Command;

class ApprovalList extends Command
{
    protected $signature = 'approval:list {--semua : Tampilkan juga yang sudah diputuskan}';

    protected $description = 'Lihat antrian persetujuan pemilik toko';

    public function handle(): int
    {
        $query = Approval::with('order')->latest('id');

        if (! $this->option('semua')) {
            $query->where('status', 'menunggu');
        }

        $approvals = $query->take(20)->get();

        if ($approvals->isEmpty()) {
            $this->info('Tidak ada persetujuan yang menunggu.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Pesanan', 'Status', 'Ringkasan'],
            $approvals->map(fn (Approval $a) => [
                $a->id,
                $a->order?->code ?? '-',
                $a->status,
                $a->summary,
            ])->all()
        );

        $this->comment('Setujui : php artisan approval:decide {ID} ok');
        $this->comment('Tolak   : php artisan approval:decide {ID} tolak --alasan="kuota penuh"');

        return self::SUCCESS;
    }
}