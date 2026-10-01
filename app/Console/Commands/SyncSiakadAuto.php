<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SiakadSyncService;

class SyncSiakadAuto extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'siakad:sync-auto {--type=all : Tipe sinkronisasi: all, matkul, atau mahasiswa}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis sinkronisasi data Mata Kuliah dan Mahasiswa dari API SIAKAD ke database OBE';

    /**
     * Execute the console command.
     */
    public function handle(SiakadSyncService $syncService)
    {
        $type = $this->option('type') ?? 'all';
        $this->info('🚀 Memulai sinkronisasi otomatis SIAKAD [Tipe: ' . $type . '] pada ' . now()->toDateTimeString());

        if (in_array($type, ['all', 'matkul'])) {
            $this->line('⏳ Menyinkronkan Data Mata Kuliah...');
            $resultMatkul = $syncService->syncMatkul();
            if ($resultMatkul['success']) {
                $this->info('✅ Mata Kuliah: ' . $resultMatkul['message']);
            } else {
                $this->warn('⚠️ Mata Kuliah: ' . $resultMatkul['message']);
            }
        }

        if (in_array($type, ['all', 'mahasiswa'])) {
            $this->line('⏳ Menyinkronkan Data Mahasiswa...');
            $resultMahasiswa = $syncService->syncMahasiswa();
            if ($resultMahasiswa['success']) {
                $this->info('✅ Mahasiswa: ' . $resultMahasiswa['message']);
            } else {
                $this->warn('⚠️ Mahasiswa: ' . $resultMahasiswa['message']);
            }
        }

        $this->info('🏁 Proses sinkronisasi selesai.');
        return Command::SUCCESS;
    }
}
