<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Student;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(): View
    {
        return view('shared.library', [
            'books' => Book::query()->orderBy('title')->get(),
            'issues' => BookIssue::query()->with(['book:id,title', 'student.user:id,name', 'student:id,user_id,student_no'])->latest()->take(30)->get(),
            'students' => Student::query()->with('user:id,name')->where('status', 'active')->orderBy('student_no')->get(),
        ]);
    }

    public function storeBook(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'isbn' => ['nullable', 'string', 'max:40', 'unique:books,isbn'],
            'title' => ['required', 'string', 'max:160'],
            'author' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:80'],
            'shelf' => ['nullable', 'string', 'max:40'],
            'total_copies' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        Book::query()->create($data + ['available_copies' => $data['total_copies']]);

        return back()->with('ok', 'Book added to library.');
    }

    public function issueBook(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'exists:books,id'],
            'student_id' => ['required', 'exists:students,id'],
            'due_on' => ['required', 'date', 'after_or_equal:today'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $book = Book::query()->lockForUpdate()->findOrFail($data['book_id']);

            if ($book->available_copies < 1) {
                return back()->with('error', 'No available copies left for this book.');
            }

            $book->decrement('available_copies');

            $issue = BookIssue::query()->create([
                'book_id' => $book->id,
                'student_id' => $data['student_id'],
                'issued_on' => today()->toDateString(),
                'due_on' => $data['due_on'],
                'status' => 'issued',
                'issued_by' => $request->user()->id,
            ]);

            AuditLogService::record('library.issued', 'BookIssue', $issue->id, "Issued '{$book->title}' to student #{$data['student_id']}.");

            return back()->with('ok', 'Book issued successfully.');
        });
    }

    public function returnBook(BookIssue $issue): RedirectResponse
    {
        if ($issue->status === 'returned') {
            return back()->with('error', 'This book has already been returned.');
        }

        return DB::transaction(function () use ($issue) {
            $book = Book::query()->lockForUpdate()->findOrFail($issue->book_id);
            $lateDays = max(0, now()->startOfDay()->diffInDays($issue->due_on, false) * -1);
            $fine = bcmul((string) $lateDays, '10.00', 2);

            $issue->update([
                'returned_on' => today()->toDateString(),
                'fine_amount' => $fine,
                'status' => 'returned',
            ]);

            $book->increment('available_copies');

            AuditLogService::record('library.returned', 'BookIssue', $issue->id, "Returned '{$book->title}' (Fine: ৳{$fine}).");

            return back()->with('ok', $lateDays > 0 ? "Book returned. Late fine: ৳{$fine}" : 'Book returned on time.');
        });
    }
}
