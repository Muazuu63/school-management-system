<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Notice;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(): View
    {
        return view('admin.notices', [
            'notices' => Notice::query()->with('creator:id,name')->latest('published_at')->paginate(15),
            'messages' => ContactMessage::query()->latest()->take(20)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:4000'],
            'audience' => ['required', 'in:all,public,teachers,students,parents'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $notice = Notice::query()->create([
            'title' => $data['title'],
            'body' => $data['body'],
            'audience' => $data['audience'],
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => now(),
            'created_by' => $request->user()->id,
        ]);

        AuditLogService::record('notice.created', 'Notice', $notice->id, "Published notice: {$notice->title}");

        return back()->with('ok', 'Notice published.');
    }

    public function destroy(Notice $notice): RedirectResponse
    {
        $notice->delete();

        return back()->with('ok', 'Notice removed.');
    }

    public function markMessageRead(ContactMessage $message): RedirectResponse
    {
        $message->update(['is_read' => true]);

        return back()->with('ok', 'Message marked as read.');
    }
}
