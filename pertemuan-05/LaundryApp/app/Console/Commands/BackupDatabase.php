<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup
                            {--binary=mysqldump : Path/nama program mysqldump}
                            {--path= : Folder tujuan (default storage/app/backups)}';

    protected $description = 'Backup database MySQL ke file .sql (untuk uji backup/restore Pertemuan 7)';

    public function handle(): int
    {
        $cfg = config('database.connections.'.config('database.default'));

        if (!in_array($cfg['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            $this->error('Perintah ini hanya mendukung MySQL/MariaDB.');

            return self::FAILURE;
        }

        $dir = $this->option('path') ?: storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file = rtrim($dir, '/\\').DIRECTORY_SEPARATOR.$cfg['database'].'_'.now()->format('Ymd_His').'.sql';

        $result = Process::env(['MYSQL_PWD' => (string) ($cfg['password'] ?? '')])->run([
            $this->option('binary'),
            '--host='.$cfg['host'],
            '--port='.$cfg['port'],
            '--user='.$cfg['username'],
            '--single-transaction',
            '--routines',
            '--default-character-set=utf8mb4',
            '--result-file='.$file,
            $cfg['database'],
        ]);

        if ($result->failed()) {
            $this->error('Backup gagal: '.trim($result->errorOutput()));

            return self::FAILURE;
        }

        $this->info('Backup berhasil: '.$file.' ('.number_format(filesize($file)).' byte)');

        return self::SUCCESS;
    }
}
