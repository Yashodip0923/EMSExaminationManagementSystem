<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SystemBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'system:backup';
    protected $description = 'Generate a database backup (SQL dump)';

    public function handle()
    {
        $this->info('Starting system backup...');

        $filename = "backup-" . now()->format('Y-m-d-H-i-s') . ".sql";
        $path = storage_path("app/backups");

        if (!file_exists($path)) {
            mkdir($path, 0755, true);
        }

        $fullPath = $path . DIRECTORY_SEPARATOR . $filename;

        $connection = config('database.default');
        $dbConfig = config("database.connections.{$connection}");

        if ($connection === 'pgsql') {
             $this->info("Dumping PostgreSQL database: {$dbConfig['database']}");
             
             $command = sprintf(
                 'pg_dump --host=%s --port=%s --username=%s --dbname=%s > %s',
                 $dbConfig['host'],
                 $dbConfig['port'],
                 $dbConfig['username'],
                 $dbConfig['database'],
                 $fullPath
             );

             // Use shell_exec with PGPASSWORD
             putenv("PGPASSWORD={$dbConfig['password']}");
             shell_exec($command);
             
             if (file_exists($fullPath) && filesize($fullPath) > 0) {
                 $this->info("Backup successfully created: {$filename}");
                 $this->info("Filesize: " . round(filesize($fullPath) / 1024, 2) . " KB");
                 return 0;
             } else {
                 $this->error('Backup file was not created or is empty. Please ensure pg_dump is in your PATH.');
                 return 1;
             }
        } else {
            $this->error('Backup only supported for pgsql connection.');
            return 1;
        }
    }
}
