<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogComment;
use App\Models\BlogCommentReport;
use Illuminate\Http\Request;

class BlogCommentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $status = $request->query('status');
        abort_if($status && ! in_array($status, ['visible', 'hidden'], true), 404);

        $comments = BlogComment::with(['user', 'blog:id,title,slug', 'reports.user'])
            ->withCount(['reports as open_reports_count' => fn ($query) => $query->where('status', 'open')])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('open_reports_count')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.comments.index', compact('comments', 'status'));
    }

    public function updateStatus(Request $request, BlogComment $comment)
    {
        $this->authorizeAdmin();
        $data = $request->validate(['status' => ['required', 'in:visible,hidden']]);
        $comment->update(['status' => $data['status']]);

        return back()->with('success', $data['status'] === 'hidden' ? 'Yorum gizlendi.' : 'Yorum yeniden görünür yapıldı.');
    }

    public function updateReport(Request $request, BlogCommentReport $report)
    {
        $this->authorizeAdmin();
        $data = $request->validate(['status' => ['required', 'in:reviewed,dismissed']]);
        $report->update(['status' => $data['status']]);

        return back()->with('success', $data['status'] === 'reviewed' ? 'Şikâyet incelendi olarak işaretlendi.' : 'Şikâyet kapatıldı.');
    }

    public function destroy(BlogComment $comment)
    {
        $this->authorizeAdmin();
        $comment->delete();

        return back()->with('success', 'Yorum silindi.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->role === 'yönetici', 403);
    }
}
