<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeworkController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $role = $user->roleValue();

        $query = Homework::query()
            ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name', 'teacher.user:id,name'])
            ->withCount('submissions')
            ->latest('due_date');

        $sections = collect();
        $subjects = collect();
        $studentSubmissions = collect();

        if ($role === 'teacher') {
            $teacher = $user->employee;
            $assignments = $teacher ? $teacher->assignments()->get() : collect();
            $sectionIds = $assignments->pluck('section_id')->unique();
            $subjectIds = $assignments->pluck('subject_id')->filter()->unique();
            $classTeacherClassIds = $assignments->where('is_class_teacher', true)->pluck('school_class_id')->unique();

            $query->whereIn('section_id', $sectionIds);
            $sections = Section::query()->with('schoolClass:id,name')->whereIn('id', $sectionIds)->get();
            $subjects = Subject::query()->with('schoolClass:id,name')
                ->where(function ($q) use ($subjectIds, $classTeacherClassIds) {
                    if ($subjectIds->isNotEmpty()) {
                        $q->orWhereIn('id', $subjectIds);
                    }
                    if ($classTeacherClassIds->isNotEmpty()) {
                        $q->orWhereIn('school_class_id', $classTeacherClassIds);
                    }
                })->get();
        } elseif ($role === 'student') {
            $student = $user->student;
            abort_unless($student !== null, 403, 'Student profile not found.');
            $query->where('section_id', $student->section_id);
            $studentSubmissions = HomeworkSubmission::query()
                ->where('student_id', $student->id)
                ->get()
                ->keyBy('homework_id');
        } elseif ($role === 'parent') {
            $children = $user->children()->pluck('id');
            $childSections = $user->children()->pluck('section_id')->unique();
            $query->whereIn('section_id', $childSections);
            $studentSubmissions = HomeworkSubmission::query()
                ->whereIn('student_id', $children)
                ->get()
                ->groupBy('homework_id');
        } else {
            $sections = Section::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get();
            $subjects = Subject::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get();
        }

        return view('shared.homework', [
            'homeworks' => $query->paginate(20),
            'sections' => $sections,
            'subjects' => $subjects,
            'studentSubmissions' => $studentSubmissions,
            'role' => $role,
            'isReadOnly' => $role === 'super_admin',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('teacher', 'admin'), 403, 'Only teachers and administrators can create homework.');

        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['required', 'date'],
            'max_marks' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        $teacher = $user->hasRole('teacher') ? $user->employee : null;
        if ($teacher) {
            abort_unless(
                $teacher->teachesSection($section->school_class_id, $section->id),
                403,
                'You are not assigned to this section.'
            );
        }

        Homework::query()->create($data + [
            'school_class_id' => $section->school_class_id,
            'teacher_id' => $teacher?->id,
        ]);

        return back()->with('ok', 'Homework assigned successfully.');
    }

    public function destroy(Request $request, Homework $homework): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('teacher', 'admin'), 403);
        if ($user->hasRole('teacher')) {
            abort_unless($homework->teacher_id === $user->employee?->id, 403);
        }

        $homework->delete();

        return back()->with('ok', 'Homework deleted.');
    }

    public function submissions(Request $request, Homework $homework): View
    {
        $user = $request->user();
        abort_unless($user->hasRole('teacher', 'admin', 'super_admin'), 403);
        if ($user->hasRole('teacher')) {
            abort_unless(
                $user->employee?->teachesSection($homework->school_class_id, $homework->section_id),
                403
            );
        }

        $homework->load(['schoolClass:id,name', 'section:id,name', 'subject:id,name', 'submissions.student.user:id,name', 'submissions.grader:id,name']);

        return view('shared.homework-submissions', [
            'homework' => $homework,
            'isReadOnly' => $user->hasRole('super_admin'),
        ]);
    }

    public function submit(Request $request, Homework $homework): RedirectResponse
    {
        $student = $request->user()->student;
        abort_unless($student !== null && (int) $student->section_id === (int) $homework->section_id, 403);

        $data = $request->validate([
            'answer_text' => ['required', 'string', 'max:3000'],
            'attachment_url' => ['nullable', 'url', 'max:255'],
        ]);

        HomeworkSubmission::query()->updateOrCreate(
            ['homework_id' => $homework->id, 'student_id' => $student->id],
            [
                'answer_text' => $data['answer_text'],
                'attachment_url' => $data['attachment_url'] ?? null,
                'status' => 'submitted',
                'submitted_at' => now(),
            ]
        );

        return back()->with('ok', 'Homework submitted successfully.');
    }

    public function grade(Request $request, HomeworkSubmission $submission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('teacher', 'admin'), 403);

        $data = $request->validate([
            'marks_awarded' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:500'],
        ]);

        $submission->update([
            'marks_awarded' => $data['marks_awarded'] ?? null,
            'feedback' => $data['feedback'] ?? null,
            'status' => 'graded',
            'graded_by' => $user->id,
        ]);

        return back()->with('ok', 'Submission graded.');
    }
}
