<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Number;

/**
 * Backup harian (RTD-051): dump database MySQL/MariaDB (gzip) dan arsip file upload
 * `storage/app/public` ke `config('backup.path')`, lalu hapus backup yang lebih tua dari
 * `config('backup.keep_days')`. Password database dikirim lewat file opsi sementara
 * berizin 600, tidak pernah lewat argumen proses (terlihat di `ps`).
 */
class BackupDatabase extends Command
{
    protected $signature = 'app:backup';

    protected $description = 'Backup database (gzip) dan file upload ke BACKUP_PATH, lalu hapus backup lama';

    public function handle(): int
    {
        $connection = config('database.connections.'.config('database.default'));
        if (! in_array($connection['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->error('Backup hanya mendukung database MySQL/MariaDB.');

            return self::FAILURE;
        }

        $directory = rtrim((string) config('backup.path'), '/');
        File::ensureDirectoryExists($directory, 0700);
        $stamp = now()->utc()->format('Ymd-His').'Z';

        $databaseFile = "{$directory}/db-{$stamp}.sql.gz";
        if (! $this->dumpDatabase($connection, $databaseFile)) {
            return self::FAILURE;
        }

        $uploadsFile = "{$directory}/uploads-{$stamp}.tar.gz";
        $uploads = Process::timeout(600)->run(['tar', 'czf', $uploadsFile, '-C', storage_path('app'), 'public']);
        if ($uploads->failed()) {
            File::delete($uploadsFile);
            $this->reportFailure('Arsip file upload gagal: '.trim($uploads->errorOutput()));

            return self::FAILURE;
        }

        File::chmod($databaseFile, 0600);
        File::chmod($uploadsFile, 0600);
        $pruned = $this->prune($directory);

        $this->info(sprintf(
            'Backup selesai: %s (%s), %s (%s). %d backup lama dihapus.',
            basename($databaseFile), Number::fileSize(File::size($databaseFile)),
            basename($uploadsFile), Number::fileSize(File::size($uploadsFile)),
            $pruned,
        ));

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function dumpDatabase(array $connection, string $target): bool
    {
        $options = tempnam(sys_get_temp_dir(), 'rakitide-backup-');
        chmod($options, 0600);
        File::put($options, $this->optionFile($connection));

        try {
            $result = Process::timeout(1800)->run([
                'bash', '-c',
                'set -o pipefail; mysqldump --defaults-extra-file="$1" --single-transaction --quick --routines --no-tablespaces "$2" | gzip -9 > "$3" && gzip -t "$3"',
                'backup', $options, (string) $connection['database'], $target,
            ]);
        } finally {
            File::delete($options);
        }

        if ($result->failed() || ! File::exists($target) || File::size($target) === 0) {
            File::delete($target);

            return $this->reportFailure('Dump database gagal: '.trim($result->errorOutput()));
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function optionFile(array $connection): string
    {
        $quote = fn (mixed $value): string => '"'.addcslashes((string) $value, '\\"').'"';

        $lines = ['[client]', 'user='.$quote($connection['username']), 'password='.$quote($connection['password'] ?? '')];
        if (! empty($connection['unix_socket'])) {
            $lines[] = 'socket='.$quote($connection['unix_socket']);
        } else {
            $lines[] = 'host='.$quote($connection['host']);
            $lines[] = 'port='.(int) $connection['port'];
        }
        $lines[] = 'default-character-set='.($connection['charset'] ?? 'utf8mb4');

        return implode("\n", $lines)."\n";
    }

    private function prune(string $directory): int
    {
        $cutoff = now()->subDays((int) config('backup.keep_days'))->getTimestamp();
        $old = collect([...File::glob("{$directory}/db-*.sql.gz"), ...File::glob("{$directory}/uploads-*.tar.gz")])
            ->filter(fn (string $file): bool => File::lastModified($file) < $cutoff);

        File::delete($old->all());

        return $old->count();
    }

    private function reportFailure(string $message): false
    {
        $this->error($message);
        Log::error('Backup failed', ['message' => $message]);

        return false;
    }
}
