<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class BackupDatabaseTest extends TestCase
{
    public function test_backup_refuses_non_mysql_connections_without_writing_files(): void
    {
        Process::fake();
        $directory = storage_path('framework/testing/backups-'.uniqid());
        config(['backup.path' => $directory]);

        $this->artisan('app:backup')
            ->expectsOutput('Backup hanya mendukung database MySQL/MariaDB.')
            ->assertFailed();

        Process::assertNothingRan();
        $this->assertFalse(File::isDirectory($directory));
    }

    public function test_failed_dump_reports_error_and_leaves_no_partial_file(): void
    {
        $directory = storage_path('framework/testing/backups-'.uniqid());
        config([
            'backup.path' => $directory,
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'rakitide_test',
        ]);
        Process::fake(['*' => Process::result(errorOutput: 'Access denied', exitCode: 2)]);

        try {
            $this->artisan('app:backup')->expectsOutputToContain('Dump database gagal: Access denied')->assertFailed();

            $this->assertSame([], File::files($directory));
            Process::assertRanTimes(fn ($process) => str_contains(implode(' ', (array) $process->command), 'mysqldump'), 1);
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
