<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class DataBackupService
{
    public const MAX_SNAPSHOTS = 30;

    public const EXPORT_TABLES = [
        'academic_years',
        'school_classes',
        'sections',
        'subjects',
        'employees',
        'teacher_assignments',
        'students',
        'student_enrollments',
        'attendances',
        'exams',
        'marks',
        'mark_revisions',
        'certificates',
        'homeworks',
        'homework_submissions',
        'leave_requests',
        'payrolls',
        'fee_heads',
        'fee_invoices',
        'fee_payments',
        'books',
        'book_issues',
        'notices',
        'settings',
        'users',
    ];

    public function basePath(): string
    {
        return base_path('school_data');
    }

    public function backupsPath(): string
    {
        return $this->basePath().DIRECTORY_SEPARATOR.'backups';
    }

    public function latestPath(): string
    {
        return $this->basePath().DIRECTORY_SEPARATOR.'latest';
    }

    /**
     * Trigger a backup silently after a successful write without failing the user request.
     */
    public static function snapshotSafe(string $reason = 'auto'): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        try {
            app(self::class)->createSnapshot($reason);
        } catch (Throwable $e) {
            Log::warning("Auto backup failed ({$reason}): {$e->getMessage()}");
        }
    }

    /**
     * Create a consistent SQLite snapshot and human-readable JSON exports inside school_data/.
     */
    public function createSnapshot(string $reason = 'manual'): array
    {
        File::ensureDirectoryExists($this->backupsPath());
        File::ensureDirectoryExists($this->latestPath());

        $safeReason = preg_replace('/[^a-z0-9_\-]/i', '_', $reason) ?: 'backup';
        $timestamp = now()->format('Y-m-d_H-i-s');
        $snapshotFile = "educore-{$timestamp}-{$safeReason}.sqlite";
        $snapshotPath = $this->backupsPath().DIRECTORY_SEPARATOR.$snapshotFile;
        $latestSqlite = $this->latestPath().DIRECTORY_SEPARATOR.'database.sqlite';

        $dbPath = config('database.connections.sqlite.database');
        $sqliteSaved = false;

        if (config('database.default') === 'sqlite' && $dbPath && $dbPath !== ':memory:' && File::exists($dbPath)) {
            $escapedSnapshot = str_replace("'", "''", $snapshotPath);
            $escapedLatest = str_replace("'", "''", $latestSqlite);

            // VACUUM INTO creates an atomic, consistent copy even while the app is serving requests.
            DB::statement("VACUUM INTO '{$escapedSnapshot}'");
            if (File::exists($latestSqlite)) {
                File::delete($latestSqlite);
            }
            File::copy($snapshotPath, $latestSqlite);
            $sqliteSaved = true;

            $this->pruneSnapshots();
        }

        $tableCounts = [];
        foreach (self::EXPORT_TABLES as $table) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)->get()->map(function ($row) use ($table) {
                $arr = (array) $row;
                if ($table === 'users') {
                    unset($arr['password'], $arr['remember_token']);
                }

                return $arr;
            })->all();

            $tableCounts[$table] = count($rows);
            File::put(
                $this->latestPath().DIRECTORY_SEPARATOR."{$table}.json",
                json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );
        }

        $metadata = [
            'reason' => $reason,
            'created_at' => now()->toDateTimeString(),
            'snapshot_file' => $sqliteSaved ? $snapshotFile : null,
            'counts' => $tableCounts,
        ];

        File::put(
            $this->latestPath().DIRECTORY_SEPARATOR.'metadata.json',
            json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        return $metadata;
    }

    public function listSnapshots(): array
    {
        if (! File::isDirectory($this->backupsPath())) {
            return [];
        }

        return collect(File::files($this->backupsPath()))
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'sqlite')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->map(fn ($f) => [
                'name' => $f->getFilename(),
                'size_kb' => round($f->getSize() / 1024, 1),
                'modified_at' => date('Y-m-d H:i:s', $f->getMTime()),
                'path' => $f->getPathname(),
            ])
            ->values()
            ->all();
    }

    private function pruneSnapshots(): void
    {
        $files = collect(File::files($this->backupsPath()))
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'sqlite')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        foreach ($files->slice(self::MAX_SNAPSHOTS) as $oldFile) {
            File::delete($oldFile->getPathname());
        }
    }
}
