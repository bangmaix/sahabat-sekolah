<?php

namespace App\Console\Commands;

use App\Helpers\AConnect;
use Illuminate\Console\Command;

class WarmSchoolsCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sahabat:warm-schools-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memanaskan cache daftar sekolah dari AConnect (utama + cadangan stale-while-error)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $schools = (new AConnect)->warmSekolahCache();

        if ($schools->isEmpty()) {
            $this->error('Gagal memanaskan cache sekolah dari AConnect (data kosong atau layanan tidak dapat dijangkau).');

            return self::FAILURE;
        }

        $this->info("Cache daftar sekolah berhasil dipanaskan ({$schools->count()} sekolah tersimpan di cache utama & stale).");

        return self::SUCCESS;
    }
}
