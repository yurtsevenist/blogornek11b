<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\BlogComment;
use App\Models\BlogCommentReaction;
use App\Models\BlogCommentReport;
use App\Notifications\SiteNotification;
use App\Support\CommentContentFilter;
use App\Support\SiteNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BlogCommentController extends Controller
{
    private const EMOJIS = ['❤️', '😂', '😮', '😢', '🔥', '👏'];

    public function index(string $slug)
    {
        $blog = Blog::visibleToPublic()->where('slug', $slug)->firstOrFail();
        $comments = BlogComment::visible()->where('blog_id', $blog->id)->whereNull('parent_id')
            ->withCount(['likes', 'dislikes', 'replies'])->with(['user', 'reactions'])
            ->latest()->paginate(15);

        return response()->json([
            'html' => view('blogs._comment-items', ['comments' => $comments, 'blog' => $blog, 'depth' => 0])->render(),
            'next_url' => $comments->hasMorePages()
                ? route('blogs.comments.index', ['slug' => $blog->slug, 'page' => $comments->currentPage() + 1])
                : null,
        ]);
    }

    public function replies(BlogComment $comment)
    {
        abort_unless($comment->status === 'visible' && $comment->blog->is_published && (! $comment->blog->published_at || $comment->blog->published_at->isPast()), 404);
        $depth = $this->depth($comment);
        $replies = $comment->replies()->withCount(['likes', 'dislikes', 'replies'])->with(['user', 'reactions'])->paginate(10);

        return response()->json([
            'html' => view('blogs._comment-items', ['comments' => $replies, 'blog' => $comment->blog, 'depth' => $depth + 1])->render(),
            'next_url' => $replies->hasMorePages() ? $replies->nextPageUrl() : null,
        ]);
    }

    public function store(Request $request, string $slug, CommentContentFilter $filter, SiteNotificationService $notifications)
    {
        $blog = Blog::visibleToPublic()->where('slug', $slug)->firstOrFail();
        $validator = Validator::make($request->all(), [
            'body' => ['required', 'string', 'min:2', 'max:3000'],
            'parent_id' => ['nullable', 'integer'],
        ], ['body.required' => 'Yorum metni zorunludur.', 'body.min' => 'Yorum en az 2 karakter olmalıdır.', 'body.max' => 'Yorum en fazla 3.000 karakter olabilir.']);
        if ($validator->fails()) {
            $target = $request->input('parent_id') ? 'reply:'.$request->input('parent_id') : 'new';

            return back()->withErrors($validator)->withInput()->with('comment_rejected_target', $target);
        }
        $data = $validator->validated();

        $parent = null;
        if (! empty($data['parent_id'])) {
            $parent = BlogComment::visible()->where('blog_id', $blog->id)->findOrFail($data['parent_id']);
            if ($this->depth($parent) >= 2) {
                return back()->with('comment_filter_error', 'Yanıtlar en fazla iki seviye iç içe olabilir.');
            }
        }

        if ($message = $filter->rejectionMessage($data['body'])) {
            return back()->withInput()->with('comment_filter_error', $message)
                ->with('comment_rejected_target', empty($data['parent_id']) ? 'new' : 'reply:'.$data['parent_id']);
        }

        $comment = $blog->comments()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $parent?->id,
            'body' => trim($data['body']),
            'status' => 'visible',
        ]);

        $notifications->notifyAdministrators(new SiteNotification(
            'Yeni blog yorumu',
            $request->user()->name.' “'.$blog->title.'” yazısına yorum yaptı.',
            'message',
            '/admin/comments',
            'bi-chat-left-text'
        ));

        return back()->with('comment_notice', 'Yorumunuz paylaşıldı.');
    }

    public function update(Request $request, BlogComment $comment, CommentContentFilter $filter)
    {
        abort_unless((int) $comment->user_id === (int) $request->user()->id, 403);
        $validator = Validator::make($request->all(), ['body' => ['required', 'string', 'min:2', 'max:3000']], [
            'body.required' => 'Yorum metni zorunludur.',
            'body.min' => 'Yorum en az 2 karakter olmalıdır.',
            'body.max' => 'Yorum en fazla 3.000 karakter olabilir.',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()->with('comment_rejected_target', 'edit:'.$comment->id);
        }
        $data = $validator->validated();

        if ($message = $filter->rejectionMessage($data['body'])) {
            return back()->withInput()->with('comment_filter_error', $message)
                ->with('comment_rejected_target', 'edit:'.$comment->id);
        }

        $comment->update(['body' => trim($data['body'])]);

        return back()->with('comment_notice', 'Yorumunuz güncellendi.');
    }

    public function destroy(Request $request, BlogComment $comment)
    {
        abort_unless((int) $comment->user_id === (int) $request->user()->id, 403);
        $comment->delete();

        return back()->with('comment_notice', 'Yorumunuz silindi.');
    }

    public function react(Request $request, BlogComment $comment)
    {
        abort_unless($comment->status === 'visible', 404);
        $data = $request->validate([
            'reaction' => ['required', 'in:like,dislike,emoji'],
            'emoji' => ['nullable', 'string', 'in:'.implode(',', self::EMOJIS)],
        ]);
        if ($data['reaction'] === 'emoji' && empty($data['emoji'])) {
            return back()->with('comment_filter_error', 'Bir emoji seçin.');
        }

        $query = BlogCommentReaction::where('blog_comment_id', $comment->id)->where('user_id', $request->user()->id);
        $existing = $query->first();
        $sameReaction = $existing
            && $existing->reaction === $data['reaction']
            && $existing->emoji === ($data['reaction'] === 'emoji' ? $data['emoji'] : null);

        if ($sameReaction) {
            $existing->delete();
        } else {
            BlogCommentReaction::updateOrCreate(
                ['blog_comment_id' => $comment->id, 'user_id' => $request->user()->id],
                ['reaction' => $data['reaction'], 'emoji' => $data['reaction'] === 'emoji' ? $data['emoji'] : null]
            );
        }

        return back()->with('comment_notice', 'Tepkiniz kaydedildi.');
    }

    public function report(Request $request, BlogComment $comment)
    {
        abort_unless($comment->status === 'visible', 404);
        abort_if((int) $comment->user_id === (int) $request->user()->id, 403);
        $data = $request->validate([
            'reason' => ['required', 'in:spam,abuse,hate,other'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        BlogCommentReport::firstOrCreate(
            ['blog_comment_id' => $comment->id, 'user_id' => $request->user()->id],
            ['reason' => $data['reason'], 'details' => $data['details'] ?? null, 'status' => 'open']
        );

        return back()->with('comment_notice', 'Bildiriminiz yönetim ekibine iletildi.');
    }

    private function depth(BlogComment $comment): int
    {
        $depth = 0;
        while ($comment->parent_id) {
            $depth++;
            $comment = $comment->parent;
            if (! $comment || $depth > 3) {
                break;
            }
        }

        return $depth;
    }
}
