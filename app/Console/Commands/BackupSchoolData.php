<?php

namespace App\Console\Commands;

use App\Services\DataBackupService;
use Illuminate\Console\Command;

class BackupSchoolData extends Command
{
    protected $signature = 'educore:backup {--reason=cli : Reason tag for snapshot}';

    protected $description = 'Create a consistent SQLite + JSON backup snapshot inside school_data/';

    public function handle(DataBackupService $service): int
    {
        $meta = $service->createSnapshot((string) $this->option('reason'));

        $this->info('Backup created inside: '.$service->basePath());
        if ($meta['snapshot_file']) {
            $this->line('SQLite snapshot: school_data/backups/'.$meta['snapshot_file']);
        }
        $this->line('JSON snapshots : school_data/latest/*.json');

        $counts = $meta['counts'];
        $this->line(sprintf(
            'Saved counts   : students=%d, attendances=%d, marks=%d, enrollments=%d',
            $counts['students'] ?? 0,
            $counts['attendances'] ?? 0,
            $counts['marks'] ?? 0,
            $counts['student_enrollments'] ?? 0,
        ));

        return self::SUCCESS;
    }
}
