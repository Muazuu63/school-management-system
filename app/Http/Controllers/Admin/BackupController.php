<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function index(DataBackupService $service): View
    {
        $classSummary = Section::query()
            ->with('schoolClass:id,name')
            ->withCount(['students as active_students_count' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('school_class_id')
            ->orderBy('name')
            ->get();

        return view('admin.backups', [
            'backupFolder' => $service->basePath(),
            'snapshots' => $service->listSnapshots(),
            'classSummary' => $classSummary,
            'totals' => [
                'students' => Student::query()->count(),
                'enrollments' => StudentEnrollment::query()->count(),
                'attendances' => Attendance::query()->count(),
                'marks' => Mark::query()->count(),
            ],
        ]);
    }

    public function store(DataBackupService $service): RedirectResponse
    {
        $meta = $service->createSnapshot('manual');

        AuditLogService::record('backup.created', 'Backup', null, 'Created manual backup snapshot: '.($meta['snapshot_file'] ?? 'json'));

        return back()->with('ok', 'Backup saved safely inside school_data/! ('.$meta['created_at'].')');
    }

    public function download(DataBackupService $service, string $file): BinaryFileResponse
    {
        $safeName = basename($file);
        abort_unless(preg_match('/^educore-[a-zA-Z0-9_\-]+\.sqlite$/', $safeName) === 1, 404);

        $fullPath = $service->backupsPath().DIRECTORY_SEPARATOR.$safeName;
        abort_unless(File::exists($fullPath), 404);

        return response()->download($fullPath, $safeName);
    }

    public function restore(Request $request, DataBackupService $service): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'string'],
        ]);

        $safeName = basename($data['file']);
        $fullPath = $service->backupsPath().DIRECTORY_SEPARATOR.$safeName;
        abort_unless(preg_match('/^educore-[a-zA-Z0-9_\-]+\.sqlite$/', $safeName) === 1 && File::exists($fullPath), 404);

        $dbPath = config('database.connections.sqlite.database');
        if (! $dbPath || $dbPath === ':memory:') {
            return back()->with('error', 'SQLite file restore is only available on SQLite file databases.');
        }

        // Safety snapshot before restoring
        $service->createSnapshot('pre_restore_safety');
        File::copy($fullPath, $dbPath);

        AuditLogService::record('backup.restored', 'Backup', null, "Restored database from {$safeName}.");

        return back()->with('ok', "Database restored from {$safeName}. A safety backup of the previous state was saved first.");
    }
}
