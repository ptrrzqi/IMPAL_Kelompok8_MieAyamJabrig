<?php

namespace App\Console\Commands;

use App\Services\NotifikasiService;
use Illuminate\Console\Command;

class CekDeadlineNotifikasiCommand extends Command
{
    protected $signature = 'notifikasi:cek-deadline';

    protected $description = 'Memeriksa tenggat tugas H-3 dan H-1 lalu mengirim pengingat notifikasi secara idempotent.';

    public function handle(NotifikasiService $notifikasiService): int
    {
        $jumlah = $notifikasiService->cekPengingatDeadline();

        $this->info("Pengecekan deadline selesai. {$jumlah} pengingat notifikasi baru dikirim.");

        return self::SUCCESS;
    }
}
