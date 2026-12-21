<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $requestedTime = preg_match('/^\d{2}:\d{2}$/', $rawTime) ? $rawTime : null;
        $requestedSubjectId = $request->integer('subject_id') ?: null;

        $accessibleClassIds = $sections->pluck('school_class_id')->unique()->values();
        $subjects = $accessibleClassIds->isNotEmpty()
            ? Subject::query()
                ->whereIn('school_class_id', $accessibleClassIds)
                ->orderBy('school_class_id')
                ->orderBy('name')
                ->get(['id', 'school_class_id', 'name', 'code'])
            : collect();

        $selectedSection = null;
        $selectedSubjectId = null;
        $selectedSubject = null;
        $students = collect();
        $existing = [];
        $records = collect();
        $savedSessions = [];
        $time = $requestedTime ?: now()->format('H:i');

        if ($request->filled('section_id')) {
            $selectedSection = Section::query()->with('schoolClass:id,name')->findOrFail($request->integer('section_id'));
            $this->authorizeSection($teacher, $selectedSection);

            $students = Student::query()
                ->with('user:id,name')
                ->where('section_id', $selectedSection->id)
                ->where('status', 'active')
                ->orderBy('roll')
                ->get();

            $allDayRecords = Attendance::query()
                ->with(['marker:id,name', 'subject:id,name,code'])
                ->where('section_id', $selectedSection->id)
                ->whereDate('date', $date)
                ->orderBy('attendance_time')
                ->get();

            // Build summary + status map for every saved time session on this date
            $grouped = $allDayRecords->groupBy(fn ($r) => $r->attendance_time ?: '09:00')->sortKeys();
            foreach ($grouped as $sessionTime => $sessionRecords) {
                $sessionSubject = $sessionRecords->pluck('subject')->filter()->first();
                $timeLabel = $this->formatTimeLabel($sessionTime);
                $savedSessions[] = [
                    'time' => $sessionTime,
                    'label' => $timeLabel,
                    'subject_id' => $sessionSubject?->id,
                    'subject_name' => $sessionSubject?->name,
                    'full_label' => $sessionSubject ? "{$timeLabel} · {$sessionSubject->name}" : $timeLabel,
                    'count' => $sessionRecords->count(),
                    'present' => $sessionRecords->where('status', 'present')->count(),
                    'absent' => $sessionRecords->where('status', 'absent')->count(),
                    'late' => $sessionRecords->where('status', 'late')->count(),
                    'leave' => $sessionRecords->where('status', 'leave')->count(),
                    'statuses' => $sessionRecords->pluck('status', 'student_id')->all(),
                ];
            }

            // If user did not explicitly specify a time, default to the latest saved session on this date (if any)
            if ($requestedTime === null && ! empty($savedSessions)) {
                $time = end($savedSessions)['time'];
            }

            $records = $allDayRecords
                ->filter(fn ($r) => ($r->attendance_time ?: '09:00') === $time)
                ->keyBy('student_id');

            $existing = $records->map(fn ($r) => $r->status)->all();

            // Determine selected subject: query param if valid for class, else saved session's subject
            if ($requestedSubjectId) {
                $validSub = $subjects->first(fn ($s) => $s->id === $requestedSubjectId && $s->school_class_id === $selectedSection->school_class_id);
                $selectedSubjectId = $validSub?->id;
            }
            if (! $selectedSubjectId) {
                $selectedSubjectId = $records->pluck('subject_id')->filter()->first();
            }
            $selectedSubject = $selectedSubjectId ? $subjects->firstWhere('id', $selectedSubjectId) : null;
        }

        // Sessions available to copy from (any saved session on this date with a different time, or latest saved if current is empty)
        $copyableSessions = array_values(array_filter(
            $savedSessions,
            fn (array $s) => $s['time'] !== $time
        ));

        return view('shared.attendance', [
            'sections' => $sections,
            'subjects' => $subjects,
            'selectedSection' => $selectedSection,
            'selectedSubjectId' => $selectedSubjectId,
            'selectedSubject' => $selectedSubject,
            'date' => $date,
            'time' => $time,
            'students' => $students,
            'existing' => $existing,
            'records' => $records,
            'savedSessions' => $savedSessions,
            'copyableSessions' => $copyableSessions,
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
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'original_section_id' => ['nullable', 'exists:sections,id'],
            'original_date' => ['nullable', 'date'],
            'original_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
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

        $originalSectionId = ! empty($data['original_section_id']) ? (int) $data['original_section_id'] : null;
        $originalDate = ! empty($data['original_date']) ? Carbon::parse($data['original_date'])->toDateString() : null;
        $originalTime = ! empty($data['original_time']) ? $data['original_time'] : null;

        if ($originalSectionId && $user->hasRole('teacher')) {
            $origSec = Section::query()->findOrFail($originalSectionId);
            $this->authorizeSection($teacher, $origSec);
        }

        $isMovingSession = $originalSectionId === $section->id
            && $originalDate !== null
            && $originalTime !== null
            && ($originalDate !== $data['date'] || $originalTime !== $attendanceTime);

        if ($isMovingSession) {
            $targetExists = Attendance::query()
                ->where('section_id', $section->id)
                ->whereDate('date', $data['date'])
                ->where('attendance_time', $attendanceTime)
                ->exists();

            if ($targetExists) {
                return back()
                    ->withInput()
                    ->with('error', "Attendance already exists for {$data['date']} at {$this->formatTimeLabel($attendanceTime)}. Please choose a different date/time or edit that session directly.");
            }
        }

        $subjectId = ! empty($data['subject_id']) ? (int) $data['subject_id'] : null;
        $subject = null;
        if ($subjectId) {
            $subject = Subject::query()
                ->where('id', $subjectId)
                ->where('school_class_id', $section->school_class_id)
                ->first();
            $subjectId = $subject?->id;
        }

        $validStudentIds = Student::query()
            ->where('section_id', $section->id)
            ->where('status', 'active')
            ->pluck('id')
            ->flip();

        if ($isMovingSession) {
            DataBackupService::snapshotSafe('before_move_attendance_session');
        }

        $saved = DB::transaction(function () use ($data, $validStudentIds, $section, $subjectId, $attendanceTime, $user, $isMovingSession, $originalDate, $originalTime) {
            $count = 0;
            foreach ($data['status'] as $studentId => $status) {
                if (! $validStudentIds->has((int) $studentId)) {
                    continue;
                }

                $lookupDate = $isMovingSession ? $originalDate : $data['date'];
                $lookupTime = $isMovingSession ? $originalTime : $attendanceTime;

                $existingRecord = Attendance::query()
                    ->where('student_id', (int) $studentId)
                    ->whereDate('date', $lookupDate)
                    ->where('attendance_time', $lookupTime)
                    ->first();

                if ($existingRecord) {
                    $existingRecord->update([
                        'date' => $data['date'],
                        'school_class_id' => $section->school_class_id,
                        'section_id' => $section->id,
                        'subject_id' => $subjectId,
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
                        'subject_id' => $subjectId,
                        'status' => $status,
                        'marked_by' => $user->id,
                    ]);
                }
                $count++;
            }

            return $count;
        });

        if ($user->hasRole('admin')) {
            AuditLogService::record(
                'attendance.updated_by_admin',
                'Section',
                $section->id,
                $isMovingSession
                    ? "Admin moved attendance for {$section->schoolClass->name} - {$section->name} from {$originalDate} {$originalTime} to {$data['date']} {$attendanceTime} ({$saved} students)."
                    : "Admin updated attendance for {$section->schoolClass->name} - {$section->name} on {$data['date']} at {$attendanceTime} ({$saved} students)."
            );
        }

        $targetRoute = $user->hasRole('teacher') ? 'teacher.attendance' : 'admin.attendance';
        DataBackupService::snapshotSafe('attendance_saved');

        $redirectParams = ['section_id' => $section->id, 'date' => $data['date'], 'time' => $attendanceTime];
        if ($subjectId) {
            $redirectParams['subject_id'] = $subjectId;
        }
        $subLabel = $subject ? " ({$subject->name})" : '';
        $message = $isMovingSession
            ? "Attendance moved from {$originalDate} {$this->formatTimeLabel($originalTime)} → {$data['date']} {$this->formatTimeLabel($attendanceTime)}{$subLabel} for {$saved} student(s)."
            : "Attendance saved for {$saved} student(s) at {$this->formatTimeLabel($attendanceTime)}{$subLabel}.";

        return redirect()
            ->route($targetRoute, $redirectParams)
            ->with('ok', $message);
    }

    private function formatTimeLabel(string $time): string
    {
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            return Carbon::createFromFormat('H:i', $time)->format('h:i A');
        }

        return $time;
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
