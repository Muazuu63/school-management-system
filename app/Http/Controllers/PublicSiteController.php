<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\ContactMessage;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Services\ResultCalculatorService;
use App\Services\SequenceNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        $notices = Notice::query()
            ->whereIn('audience', ['all', 'public'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->take(5)
            ->get();

        return view('public.home', [
            'school' => Setting::allMap(),
            'notices' => $notices,
            'stats' => [
                'students' => Student::query()->where('status', 'active')->count(),
                'teachers' => Employee::query()->where('status', 'active')->count(),
                'classes' => SchoolClass::query()->count(),
                'exams' => Exam::query()->where('is_published', true)->count(),
            ],
        ]);
    }

    public function notices(): View
    {
        $notices = Notice::query()
            ->whereIn('audience', ['all', 'public'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(12);

        return view('public.notices', ['notices' => $notices]);
    }

    public function admissionForm(): View
    {
        return view('public.admission', [
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function admissionStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:120'],
            'guardian_name' => ['required', 'string', 'max:120'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'applied_class_id' => ['required', 'exists:school_classes,id'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'previous_school' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $admission = Admission::query()->create($data + [
            'application_no' => SequenceNumberService::nextApplicationNo(),
            'status' => 'pending',
        ]);

        return back()->with('ok', "Application submitted successfully! Your tracking ID is {$admission->application_no}.");
    }

    public function resultForm(Request $request, ResultCalculatorService $calculator): View
    {
        $exams = Exam::query()->where('is_published', true)->orderByDesc('starts_on')->get();
        $result = null;
        $selectedExam = null;
        $lookupError = null;

        if ($request->filled(['exam_id', 'student_no'])) {
            $selectedExam = $exams->firstWhere('id', $request->integer('exam_id'));
            $student = Student::query()
                ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name'])
                ->where('student_no', trim($request->string('student_no')->toString()))
                ->first();

            if (! $selectedExam) {
                $lookupError = 'Selected exam is not published yet.';
            } elseif (! $student) {
                $lookupError = 'No student found with that Student ID.';
            } else {
                $result = $calculator->resultForStudent($selectedExam->id, $student, true);
                if (! $result) {
                    $lookupError = 'No published marks found for this student in the selected exam.';
                }
            }
        }

        return view('public.results', [
            'exams' => $exams,
            'result' => $result,
            'selectedExam' => $selectedExam,
            'lookupError' => $lookupError,
        ]);
    }

    public function contactForm(): View
    {
        return view('public.contact', ['school' => Setting::allMap()]);
    }

    public function contactStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        ContactMessage::query()->create($data);

        return back()->with('ok', 'Thank you! Your message has been sent to the school office.');
    }
}
