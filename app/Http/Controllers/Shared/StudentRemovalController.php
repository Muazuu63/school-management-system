<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentRemovalController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeActor($request);

        $isTeacher = $request->user()->hasRole('teacher');
        $teacher = $isTeacher ? $request->user()->employee : null;
        $sections = $this->availableSections($teacher, $isTeacher);
        $allowedSectionIds = $sections->pluck('id');

        $selectedSectionId = $request->integer('section_id') ?: null;
        if ($selectedSectionId && ! $allowedSectionIds->contains($selectedSectionId)) {
            abort(403, 'You are not assigned to this class section.');
        }

        $query = Student::query()
            ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name'])
            ->when($isTeacher, fn ($q) => $q->whereIn('section_id', $allowedSectionIds->isNotEmpty() ? $allowedSectionIds : [-1]))
            ->when($selectedSectionId, fn ($q) => $q->where('section_id', $selectedSectionId))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.trim($request->string('q')->toString()).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('student_no', 'like', $term)
                        ->orWhere('guardian_phone', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->orderBy('school_class_id')
            ->orderBy('section_id')
            ->orderBy('student_no');

        $students = $query->get();

        $activeTab = in_array($request->query('tab'), ['select', 'range', 'section'], true)
            ? (string) $request->query('tab')
            : 'select';

        return view('shared.students-remove', [
            'isTeacher' => $isTeacher,
            'sections' => $sections,
            'selectedSectionId' => $selectedSectionId,
            'selectedSection' => $selectedSectionId ? $sections->firstWhere('id', $selectedSectionId) : null,
            'students' => $students,
            'activeTab' => $activeTab,
            'routePrefix' => $isTeacher ? 'teacher' : 'admin',
        ]);
    }

    public function destroySingle(Request $request, Student $student): RedirectResponse
    {
        $this->authorizeActor($request);
        $this->authorizeStudentsScope($request, collect([$student]));

        $student->loadMissing(['user:id,name', 'schoolClass:id,name', 'section:id,name']);
        $label = ($student->user?->name ?? 'Student')." ({$student->student_no})";

        $this->performRemoval(collect([$student]), $request, 'single', "Removed {$label}");

        return back()->with('ok', "সফলভাবে রিমুভ করা হয়েছে: {$label}। ডিলিটের আগে অটো ব্যাকআপ নেওয়া হয়েছে (school_data/backups)।");
    }

    public function bulkRemove(Request $request): RedirectResponse
    {
        $this->authorizeActor($request);

        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'student_ids.required' => 'কমপক্ষে একজন শিক্ষার্থী নির্বাচন করুন।',
            'student_ids.min' => 'কমপক্ষে একজন শিক্ষার্থী নির্বাচন করুন।',
        ]);

        $students = Student::query()
            ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name'])
            ->whereIn('id', array_unique($data['student_ids']))
            ->get();

        if ($students->isEmpty()) {
            return back()->with('error', 'রিমুভ করার মতো কোনো শিক্ষার্থী পাওয়া যায়নি।');
        }

        $this->authorizeStudentsScope($request, $students);

        $count = $this->performRemoval($students, $request, 'bulk_checkbox', "Bulk removed {$students->count()} selected student(s)");

        return back()->with('ok', "মোট {$count} জন নির্বাচিত শিক্ষার্থী রিমুভ করা হয়েছে। ডিলিটের আগে অটো ব্যাকআপ নেওয়া হয়েছে (school_data/backups)।");
    }

    public function removeByRange(Request $request): RedirectResponse
    {
        $this->authorizeActor($request);

        $data = $request->validate([
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'from_id' => ['nullable', 'string', 'max:30'],
            'to_id' => ['nullable', 'string', 'max:30'],
            'student_nos' => ['nullable', 'string', 'max:10000'],
        ]);

        $isTeacher = $request->user()->hasRole('teacher');
        $teacher = $isTeacher ? $request->user()->employee : null;
        $allowedSectionIds = $this->availableSections($teacher, $isTeacher)->pluck('id');

        $sectionId = isset($data['section_id']) ? (int) $data['section_id'] : null;
        if ($sectionId && ! $allowedSectionIds->contains($sectionId)) {
            abort(403, 'You are not assigned to this class section.');
        }

        $fromId = trim((string) ($data['from_id'] ?? ''));
        $toId = trim((string) ($data['to_id'] ?? ''));
        $rawList = trim((string) ($data['student_nos'] ?? ''));

        if ($rawList === '' && ($fromId === '' || $toId === '')) {
            return back()->with('error', 'ID Range (From ID এবং To ID) অথবা ID তালিকা—যেকোনো একটি পূরণ করুন।');
        }

        $query = Student::query()
            ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name'])
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->when($isTeacher && ! $sectionId, fn ($q) => $q->whereIn('section_id', $allowedSectionIds->isNotEmpty() ? $allowedSectionIds : [-1]));

        $mode = 'id_range';
        $detail = '';

        if ($rawList !== '') {
            $mode = 'id_list';
            $tokens = collect(preg_split('/[\s,;]+/', $rawList))
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->unique()
                ->values();

            if ($tokens->isEmpty()) {
                return back()->with('error', 'বৈধ কোনো Student ID পাওয়া যায়নি।');
            }

            $students = $query->whereIn('student_no', $tokens->all())->get();
            $detail = "Removed by pasted ID list ({$tokens->count()} ID(s) requested)";
        } else {
            if (ctype_digit($fromId) && ctype_digit($toId)) {
                $min = (int) $fromId;
                $max = (int) $toId;
                if ($min > $max) {
                    [$min, $max] = [$max, $min];
                }

                $students = $query->get()->filter(function (Student $s) use ($min, $max) {
                    return ctype_digit($s->student_no) && (int) $s->student_no >= $min && (int) $s->student_no <= $max;
                })->values();
            } else {
                $min = strcmp($fromId, $toId) <= 0 ? $fromId : $toId;
                $max = strcmp($fromId, $toId) <= 0 ? $toId : $fromId;

                $students = $query
                    ->where('student_no', '>=', $min)
                    ->where('student_no', '<=', $max)
                    ->get();
            }

            $detail = "Removed by Student ID range {$fromId} – {$toId}";
        }

        if ($students->isEmpty()) {
            return back()->with('error', 'প্রদত্ত শর্তে কোনো শিক্ষার্থী পাওয়া যায়নি।');
        }

        $this->authorizeStudentsScope($request, $students);

        $count = $this->performRemoval($students, $request, $mode, $detail);

        return back()->with('ok', "মোট {$count} জন শিক্ষার্থী রিমুভ করা হয়েছে। ডিলিটের আগে অটো ব্যাকআপ নেওয়া হয়েছে (school_data/backups)।");
    }

    public function removeSection(Request $request): RedirectResponse
    {
        $this->authorizeActor($request);

        $data = $request->validate([
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'confirm_clear_section' => ['accepted'],
        ], [
            'confirm_clear_section.accepted' => 'সম্পূর্ণ ক্লাস/সেকশন খালি করতে নিশ্চিতকরণ বক্সে টিক দিন।',
        ]);

        $section = Section::query()->with('schoolClass:id,name')->findOrFail($data['section_id']);

        $isTeacher = $request->user()->hasRole('teacher');
        $teacher = $isTeacher ? $request->user()->employee : null;
        if ($isTeacher) {
            abort_unless(
                $teacher && $teacher->teachesSection($section->school_class_id, $section->id),
                403,
                'You are not assigned to this class section.'
            );
        }

        $students = Student::query()
            ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name'])
            ->where('section_id', $section->id)
            ->get();

        if ($students->isEmpty()) {
            return back()->with('error', 'এই ক্লাস/সেকশনে কোনো শিক্ষার্থী নেই।');
        }

        $sectionLabel = $section->name === 'None'
            ? $section->schoolClass->name
            : "{$section->schoolClass->name} – {$section->name}";

        $count = $this->performRemoval($students, $request, 'clear_section', "Cleared all {$students->count()} student(s) from {$sectionLabel}");

        return back()->with('ok', "{$sectionLabel} থেকে মোট {$count} জন শিক্ষার্থী রিমুভ করা হয়েছে। ডিলিটের আগে অটো ব্যাকআপ নেওয়া হয়েছে (school_data/backups)।");
    }

    private function performRemoval(Collection $students, Request $request, string $mode, string $context): int
    {
        $studentIds = $students->pluck('id')->all();
        $studentNos = $students->pluck('student_no')->all();
        $studentUserIds = $students->pluck('user_id')->filter()->unique()->all();

        // Always take a consistent safety snapshot before deleting any student data
        DataBackupService::snapshotSafe('before_remove_students');

        DB::transaction(function () use ($studentIds, $studentNos, $studentUserIds, $mode, $context) {
            // Fee records (FK restrictOnDelete)
            $invoiceIds = DB::table('fee_invoices')
                ->whereIn('student_id', $studentIds)
                ->pluck('id')
                ->all();

            if (! empty($invoiceIds)) {
                DB::table('fee_payments')->whereIn('fee_invoice_id', $invoiceIds)->delete();
                DB::table('fee_invoices')->whereIn('id', $invoiceIds)->delete();
            }

            // Restore available copies for unreturned library books before removing issues
            $unreturnedByBook = DB::table('book_issues')
                ->whereIn('student_id', $studentIds)
                ->where('status', 'issued')
                ->select('book_id', DB::raw('COUNT(*) as cnt'))
                ->groupBy('book_id')
                ->get();

            foreach ($unreturnedByBook as $row) {
                $book = Book::query()->find($row->book_id);
                if ($book) {
                    $restored = min($book->total_copies, $book->available_copies + (int) $row->cnt);
                    $book->update(['available_copies' => $restored]);
                }
            }

            DB::table('book_issues')->whereIn('student_id', $studentIds)->delete();

            // Academic & lifecycle child records
            DB::table('certificates')->whereIn('student_id', $studentIds)->delete();
            DB::table('mark_revisions')->whereIn('student_id', $studentIds)->delete();
            DB::table('marks')->whereIn('student_id', $studentIds)->delete();
            DB::table('attendances')->whereIn('student_id', $studentIds)->delete();
            DB::table('homework_submissions')->whereIn('student_id', $studentIds)->delete();
            DB::table('student_enrollments')->whereIn('student_id', $studentIds)->delete();
            DB::table('admissions')->whereIn('created_student_id', $studentIds)->update(['created_student_id' => null]);

            // Delete student rows
            DB::table('students')->whereIn('id', $studentIds)->delete();

            // Delete strictly student user accounts (never parent/staff/admin accounts)
            if (! empty($studentUserIds)) {
                User::query()
                    ->whereIn('id', $studentUserIds)
                    ->where('role', 'student')
                    ->delete();
            }

            AuditLogService::record(
                'students.removed',
                'Student',
                count($studentIds) === 1 ? (string) $studentIds[0] : null,
                "{$context}.",
                [
                    'mode' => $mode,
                    'count' => count($studentIds),
                    'student_nos' => array_slice($studentNos, 0, 100),
                ]
            );
        });

        DataBackupService::snapshotSafe('after_remove_students');

        return count($studentIds);
    }

    private function authorizeActor(Request $request): void
    {
        $user = $request->user();
        abort_if($user->hasRole('super_admin'), 403, 'Super Admin has read-only access.');
        abort_unless($user->hasRole('admin'), 403, 'Only administrators can remove students.');
    }

    private function authorizeStudentsScope(Request $request, Collection $students): void
    {
        $user = $request->user();
        if ($user->hasRole('admin')) {
            return;
        }

        $teacher = $user->employee;
        abort_unless($teacher, 403, 'Teacher profile not found.');

        foreach ($students as $student) {
            abort_unless(
                $teacher->teachesSection($student->school_class_id, $student->section_id),
                403,
                "You are not assigned to student {$student->student_no}'s class section."
            );
        }
    }

    private function availableSections(?Employee $teacher, bool $isTeacher): Collection
    {
        $query = Section::query()
            ->with('schoolClass:id,name,sort_order')
            ->withCount('students')
            ->orderBy('school_class_id')
            ->orderBy('name');

        if ($isTeacher) {
            if (! $teacher) {
                return collect();
            }
            $ids = $teacher->assignments()->pluck('section_id')->unique();
            if ($ids->isEmpty()) {
                return collect();
            }
            $query->whereIn('id', $ids);
        }

        return $query->get();
    }
}
