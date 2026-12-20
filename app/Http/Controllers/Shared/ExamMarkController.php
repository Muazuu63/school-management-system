<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\MarkRevision;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use App\Services\ResultCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamMarkController extends Controller
{
    public function exams(): View
    {
        return view('admin.exams', [
            'exams' => Exam::query()->with('academicYear:id,name')->withCount('marks')->orderByDesc('starts_on')->get(),
            'pendingMarksCount' => Mark::query()->where('status', 'submitted')->count(),
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function storeExam(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'term' => ['nullable', 'string', 'max:40'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        $year = AcademicYear::current();
        $exam = Exam::query()->create($data + ['academic_year_id' => $year->id]);

        AuditLogService::record('exam.created', 'Exam', $exam->id, "Created exam: {$exam->name}");

        return back()->with('ok', 'Exam created.');
    }

    public function togglePublish(Exam $exam): RedirectResponse
    {
        $next = ! $exam->is_published;
        $exam->update([
            'is_published' => $next,
            'published_at' => $next ? now() : null,
        ]);

        AuditLogService::record($next ? 'exam.published' : 'exam.unpublished', 'Exam', $exam->id, "Exam {$exam->name} ".($next ? 'published' : 'unpublished').'.');

        return back()->with('ok', $next ? 'Results published to public & portals.' : 'Results unpublished.');
    }

    public function approveMarks(Request $request, Exam $exam): RedirectResponse
    {
        $count = Mark::query()
            ->where('exam_id', $exam->id)
            ->where('status', 'submitted')
            ->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
            ]);

        AuditLogService::record('marks.approved', 'Exam', $exam->id, "Approved {$count} submitted mark entries for {$exam->name}.");

        return back()->with('ok', "Approved {$count} mark entry(s).");
    }

    public function returnMarks(Request $request, Exam $exam): RedirectResponse
    {
        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:300']]);

        $count = Mark::query()
            ->where('exam_id', $exam->id)
            ->where('status', 'submitted')
            ->update([
                'status' => 'returned',
                'remarks' => $data['remarks'] ?? 'Please review and resubmit.',
                'reviewed_by' => $request->user()->id,
            ]);

        AuditLogService::record('marks.returned', 'Exam', $exam->id, "Returned {$count} mark entries for {$exam->name}.");

        return back()->with('ok', "Returned {$count} mark entry(s) for correction.");
    }

    public function meritList(Request $request, Exam $exam, ResultCalculatorService $calculator): View
    {
        $classes = SchoolClass::query()->orderBy('sort_order')->get();
        $classId = $request->integer('class_id') ?: ($classes->first()?->id);
        $rows = $classId ? $calculator->buildMeritList($exam->id, $classId, null, $request->boolean('approved_only', false)) : [];

        return view('admin.merit-list', [
            'exam' => $exam,
            'classes' => $classes,
            'selectedClassId' => $classId,
            'rows' => $rows,
        ]);
    }

    public function entryForm(Request $request): View
    {
        $teacher = $request->user()->hasRole('teacher') ? $request->user()->employee : null;
        $exams = Exam::query()->orderByDesc('starts_on')->get();
        $sections = Section::query()
            ->with('schoolClass:id,name')
            ->orderBy('school_class_id')
            ->orderBy('name');
        $subjects = Subject::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name');

        if ($teacher) {
            $assignments = $teacher->assignments()->get();
            $sections->whereIn('id', $assignments->pluck('section_id')->unique());
            $subjectIds = $assignments->pluck('subject_id')->filter()->unique();
            $classTeacherClassIds = $assignments->where('is_class_teacher', true)->pluck('school_class_id')->unique();

            if ($subjectIds->isNotEmpty() || $classTeacherClassIds->isNotEmpty()) {
                $subjects->where(function ($q) use ($subjectIds, $classTeacherClassIds) {
                    if ($subjectIds->isNotEmpty()) {
                        $q->orWhereIn('id', $subjectIds);
                    }
                    if ($classTeacherClassIds->isNotEmpty()) {
                        $q->orWhereIn('school_class_id', $classTeacherClassIds);
                    }
                });
            }
        }

        $selectedExam = null;
        $selectedSection = null;
        $selectedSubject = null;
        $students = collect();
        $existingMarks = collect();

        if ($request->filled(['exam_id', 'section_id', 'subject_id'])) {
            $selectedExam = Exam::query()->findOrFail($request->integer('exam_id'));
            $selectedSection = Section::query()->with('schoolClass:id,name')->findOrFail($request->integer('section_id'));
            $selectedSubject = Subject::query()->findOrFail($request->integer('subject_id'));

            $this->authorizeTeacherMarkAccess($teacher, $selectedSection, $selectedSubject);

            $students = Student::query()
                ->with('user:id,name')
                ->where('section_id', $selectedSection->id)
                ->where('status', 'active')
                ->orderBy('roll')
                ->get();

            $existingMarks = Mark::query()
                ->with(['enteredBy:id,name', 'reviewedBy:id,name'])
                ->where('exam_id', $selectedExam->id)
                ->where('subject_id', $selectedSubject->id)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');
        }

        $isReadOnly = $request->user()->hasRole('super_admin');
        $loadedSections = $sections->get();

        $knownStudents = $isReadOnly
            ? []
            : Student::query()
                ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name'])
                ->whereIn('section_id', $loadedSections->pluck('id'))
                ->where('status', 'active')
                ->orderBy('student_no')
                ->get()
                ->map(fn ($st) => [
                    'student_no' => $st->student_no,
                    'name' => $st->user?->name ?? '',
                    'class_name' => $st->schoolClass?->name ?? '',
                    'section_name' => $st->section?->name ?? '',
                ])
                ->values()
                ->all();

        return view('shared.marks', [
            'exams' => $exams,
            'sections' => $loadedSections,
            'subjects' => $subjects->get(),
            'selectedExam' => $selectedExam,
            'selectedSection' => $selectedSection,
            'selectedSubject' => $selectedSubject,
            'students' => $students,
            'existingMarks' => $existingMarks,
            'knownStudents' => $knownStudents,
            'isTeacher' => (bool) $teacher,
            'isReadOnly' => $isReadOnly,
            'openPopup' => ! $isReadOnly && $selectedExam && $selectedSection && $selectedSubject && $request->query('popup') === '1',
        ]);
    }

    public function storeMarks(Request $request): RedirectResponse
    {
        abort_if($request->user()->hasRole('super_admin'), 403, 'Super Admin has read-only access to exam marks.');

        $data = $request->validate([
            'exam_id' => ['required', 'exists:exams,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'marks' => ['required', 'array'],
            'marks.*' => ['nullable', 'numeric', 'min:0'],
            'submit_action' => ['required', 'in:draft,submitted,approved'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        $subject = Subject::query()->findOrFail($data['subject_id']);
        $teacher = $request->user()->hasRole('teacher') ? $request->user()->employee : null;

        $this->authorizeTeacherMarkAccess($teacher, $section, $subject);

        // Teachers cannot self-approve marks
        $targetStatus = ($teacher && $data['submit_action'] === 'approved')
            ? 'submitted'
            : $data['submit_action'];

        $validStudents = Student::query()
            ->where('section_id', $section->id)
            ->where('status', 'active')
            ->pluck('id')
            ->flip();

        $saved = 0;
        foreach ($data['marks'] as $studentId => $score) {
            if ($score === null || $score === '' || ! $validStudents->has((int) $studentId)) {
                continue;
            }

            if ((float) $score > (float) $subject->full_marks) {
                return back()->with('error', "Marks cannot exceed full marks ({$subject->full_marks}).")->withInput();
            }

            $existing = Mark::query()
                ->where('exam_id', $data['exam_id'])
                ->where('student_id', (int) $studentId)
                ->where('subject_id', $subject->id)
                ->first();

            // Locked approved marks can only be changed by admin/super_admin
            if ($teacher && $existing && $existing->status === 'approved') {
                continue;
            }

            $oldValue = $existing?->marks_obtained;
            $oldStatus = $existing?->status;

            $mark = Mark::query()->updateOrCreate(
                [
                    'exam_id' => $data['exam_id'],
                    'student_id' => (int) $studentId,
                    'subject_id' => $subject->id,
                ],
                [
                    'marks_obtained' => bcadd((string) $score, '0', 2),
                    'full_marks' => $subject->full_marks,
                    'status' => $targetStatus,
                    'entered_by' => $request->user()->id,
                    'reviewed_by' => $targetStatus === 'approved' ? $request->user()->id : null,
                ]
            );

            MarkRevision::query()->create([
                'mark_id' => $mark->id,
                'exam_id' => $data['exam_id'],
                'student_id' => (int) $studentId,
                'subject_id' => $subject->id,
                'old_value' => $oldValue,
                'new_value' => bcadd((string) $score, '0', 2),
                'old_status' => $oldStatus,
                'new_status' => $targetStatus,
                'source' => $teacher ? 'manual' : 'admin_manual',
                'changed_by' => $request->user()->id,
                'created_at' => now(),
            ]);
            $saved++;
        }

        $targetRoute = $request->user()->hasRole('teacher') ? 'teacher.marks' : 'admin.marks';
        DataBackupService::snapshotSafe('marks_saved');

        return redirect()
            ->route($targetRoute, [
                'exam_id' => $data['exam_id'],
                'section_id' => $data['section_id'],
                'subject_id' => $data['subject_id'],
            ])
            ->with('ok', "Saved {$saved} mark entry(s) as {$targetStatus}.");
    }

    private function authorizeTeacherMarkAccess(?Employee $teacher, Section $section, Subject $subject): void
    {
        abort_if(
            $teacher && ! $teacher->teachesSubject($section->school_class_id, $section->id, $subject->id),
            403,
            'You are not assigned to enter marks for this class/subject.'
        );
    }
}
