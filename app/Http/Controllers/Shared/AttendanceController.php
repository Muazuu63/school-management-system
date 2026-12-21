<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Student;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $this->currentTeacher($request);
        $isReadOnly = $request->user()->hasRole('super_admin');
        $sections = $this->accessibleSections($teacher);
        $date = $request->date('date')?->toDateString() ?? today()->toDateString();
        $rawTime = trim((string) $request->query('time', ''));
        $time = preg_match('/^\d{2}:\d{2}$/', $rawTime) ? $rawTime : null;
        $selectedSection = null;
        $students = collect();
        $existing = [];
        $records = collect();

        if ($request->filled('section_id')) {
            $selectedSection = Section::query()->with('schoolClass:id,name')->findOrFail($request->integer('section_id'));
            $this->authorizeSection($teacher, $selectedSection);

            $students = Student::query()
                ->with('user:id,name')
                ->where('section_id', $selectedSection->id)
                ->where('status', 'active')
                ->orderBy('roll')
                ->get();

            $records = Attendance::query()
                ->with('marker:id,name')
                ->where('section_id', $selectedSection->id)
                ->whereDate('date', $date)
                ->get()
                ->keyBy('student_id');

            $existing = $records->map(fn ($r) => $r->status)->all();

            if ($time === null) {
                $time = $records->pluck('attendance_time')->filter()->first();
            }
        }

        $time = $time ?: now()->format('H:i');

        return view('shared.attendance', [
            'sections' => $sections,
            'selectedSection' => $selectedSection,
            'date' => $date,
            'time' => $time,
            'students' => $students,
            'existing' => $existing,
            'records' => $records,
            'isTeacher' => (bool) $teacher,
            'isReadOnly' => $isReadOnly,
            'startEditing' => ! $isReadOnly && $request->query('mode') === 'take',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('teacher', 'admin'), 403, 'Only teachers and administrators can mark or update attendance.');

        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'in:present,absent,late,leave'],
        ]);

        $attendanceTime = $data['time'] ?? now()->format('H:i');

        $section = Section::query()->with('schoolClass:id,name')->findOrFail($data['section_id']);
        $teacher = $this->currentTeacher($request);

        if ($user->hasRole('teacher')) {
            abort_unless($teacher !== null, 403, 'Teacher profile not found.');
            $this->authorizeSection($teacher, $section);
        }

        $validStudentIds = Student::query()
            ->where('section_id', $section->id)
            ->where('status', 'active')
            ->pluck('id')
            ->flip();

        $saved = 0;
        foreach ($data['status'] as $studentId => $status) {
            if (! $validStudentIds->has((int) $studentId)) {
                continue;
            }
            $existingRecord = Attendance::query()
                ->where('student_id', (int) $studentId)
                ->whereDate('date', $data['date'])
                ->first();

            if ($existingRecord) {
                $existingRecord->update([
                    'school_class_id' => $section->school_class_id,
                    'section_id' => $section->id,
                    'attendance_time' => $attendanceTime,
                    'status' => $status,
                    'marked_by' => $user->id,
                ]);
            } else {
                Attendance::query()->create([
                    'student_id' => (int) $studentId,
                    'date' => $data['date'],
                    'attendance_time' => $attendanceTime,
                    'school_class_id' => $section->school_class_id,
                    'section_id' => $section->id,
                    'status' => $status,
                    'marked_by' => $user->id,
                ]);
            }
            $saved++;
        }

        if ($user->hasRole('admin')) {
            AuditLogService::record(
                'attendance.updated_by_admin',
                'Section',
                $section->id,
                "Admin updated attendance for {$section->schoolClass->name} - {$section->name} on {$data['date']} ({$saved} students)."
            );
        }

        $targetRoute = $user->hasRole('teacher') ? 'teacher.attendance' : 'admin.attendance';
        DataBackupService::snapshotSafe('attendance_saved');

        return redirect()
            ->route($targetRoute, ['section_id' => $section->id, 'date' => $data['date'], 'time' => $attendanceTime])
            ->with('ok', "Attendance saved for {$saved} student(s) at {$attendanceTime}.");
    }

    private function currentTeacher(Request $request): ?Employee
    {
        return $request->user()->hasRole('teacher') ? $request->user()->employee : null;
    }

    private function accessibleSections(?Employee $teacher)
    {
        $query = Section::query()->with('schoolClass:id,name,sort_order');

        if ($teacher) {
            $sectionIds = $teacher->assignments()->pluck('section_id')->unique();
            $query->whereIn('id', $sectionIds);
        }

        return $query->get()
            ->sortBy(fn (Section $sec) => sprintf(
                '%04d-%s-%s',
                $sec->schoolClass?->sort_order ?? 999,
                $sec->schoolClass?->name ?? '',
                $sec->name
            ))
            ->values();
    }

    private function authorizeSection(?Employee $teacher, Section $section): void
    {
        abort_if($teacher && ! $teacher->teachesSection($section->school_class_id, $section->id), 403, 'You are not assigned to this class section.');
    }
}
