<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class RestoreDatabase extends Command
{
    protected $signature = 'db:restore
                            {file : Path file .sql hasil db:backup}
                            {database : Nama database TUJUAN (mis. laundry_staging, harus sudah dibuat)}
                            {--binary=mysql : Path/nama program mysql}';

    protected $description = 'Restore file backup .sql ke database tujuan (gunakan database staging, bukan produksi)';

    public function handle(): int
    {
        $cfg = config('database.connections.'.config('database.default'));
        $file = $this->argument('file');
        $target = $this->argument('database');

        if (!is_file($file)) {
            $this->error("File tidak ditemukan: $file");

            return self::FAILURE;
        }

        if ($target === $cfg['database'] && !$this->confirm("Database tujuan sama dengan database aktif ($target) dan akan ditimpa. Lanjutkan?")) {
            return self::FAILURE;
        }

        $result = Process::env(['MYSQL_PWD' => (string) ($cfg['password'] ?? '')])
            ->input(file_get_contents($file))
            ->run([
                $this->option('binary'),
                '--host='.$cfg['host'],
                '--port='.$cfg['port'],
                '--user='.$cfg['username'],
                '--default-character-set=utf8mb4',
                $target,
            ]);

        if ($result->failed()) {
            $this->error('Restore gagal: '.trim($result->errorOutput()));

            return self::FAILURE;
        }

        $this->info("Restore ke database '$target' berhasil.");

        return self::SUCCESS;
    }
}
