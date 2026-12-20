<?php

namespace App\Console\Commands;

use App\Services\DataBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RestoreSchoolData extends Command
{
    protected $signature = 'educore:restore {file? : Filename inside school_data/backups/ (defaults to latest)}';

    protected $description = 'Restore database/database.sqlite from a backup inside school_data/backups/ (creates a safety copy first)';

    public function handle(DataBackupService $service): int
    {
        $snapshots = $service->listSnapshots();
        if (empty($snapshots)) {
            $this->error('No backup snapshots found in school_data/backups/.');

            return self::FAILURE;
        }

        $requested = $this->argument('file');
        $target = $requested
            ? collect($snapshots)->firstWhere('name', basename($requested))
            : $snapshots[0];

        if (! $target) {
            $this->error("Backup file not found: {$requested}");

            return self::FAILURE;
        }

        $dbPath = config('database.connections.sqlite.database');
        if (! $dbPath || $dbPath === ':memory:') {
            $this->error('SQLite file database is not configured.');

            return self::FAILURE;
        }

        // Always take a safety snapshot of current state before restoring
        $service->createSnapshot('pre_restore_safety');

        File::copy($target['path'], $dbPath);

        $this->info("Restored database from: {$target['name']}");
        $this->line('A safety backup of the previous state was saved in school_data/backups/.');

        return self::SUCCESS;
    }
}
