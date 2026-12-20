<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\MarkRevision;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarkRevisionController extends Controller
{
    public function index(Request $request): View
    {
        $query = MarkRevision::query()
            ->with([
                'exam:id,name',
                'student.user:id,name',
                'subject:id,name',
                'changer:id,name',
            ])
            ->latest('id');

        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        return view('admin.mark-revisions', [
            'revisions' => $query->paginate(30)->withQueryString(),
            'exams' => Exam::query()->orderByDesc('starts_on')->get(),
            'subjects' => Subject::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get(),
        ]);
    }
}
