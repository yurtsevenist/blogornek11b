<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\SiteNotification;
use App\Models\WebBanner;
use App\Models\NotificationCampaign;
use App\Models\User;
use App\Support\SiteNotificationService;
use App\Support\SafeNotificationUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $query = $request->user()->notifications();
        if ($request->filled('q')) {
            $query->where('data->title', 'like', '%'.$request->input('q').'%');
        }
        if ($request->input('status') === 'read') $query->whereNotNull('read_at');
        if ($request->input('status') === 'unread') $query->whereNull('read_at');
        if ($request->filled('category')) $query->where('data->category', $request->input('category'));
        $campaigns = NotificationCampaign::latest()->paginate(10, ['*'], 'campaign_page');
        foreach ($campaigns as $campaign) {
            $campaign->read_count = DB::table('notifications')->where('data->campaign_id', $campaign->id)->whereNotNull('read_at')->count();
        }

        return view('admin.notifications.index', [
            'notifications' => $query->latest()->paginate(25)->withQueryString(),
            'unreadCount' => $request->user()->unreadNotifications()->count(),
            'webBanner' => WebBanner::first(),
            'campaigns' => $campaigns,
        ]);
    }

    public function bulkDestroy(Request $request)
    {
        $this->authorizeAdmin();
        $data = $request->validate(['selected' => ['required', 'array', 'min:1', 'max:100'], 'selected.*' => ['required', 'uuid']]);
        $deleted = $request->user()->notifications()->whereIn('id', $data['selected'])->delete();

        return back()->with('success', "{$deleted} bildirim silindi.");
    }

    public function report(string $campaign)
    {
        $this->authorizeAdmin();
        $item = NotificationCampaign::findOrFail($campaign);
        $users = DB::table('notifications')
            ->join('users', 'users.id', '=', 'notifications.notifiable_id')
            ->where('notifications.notifiable_type', User::class)
            ->where('notifications.data->campaign_id', $item->id)
            ->select('users.name', 'users.email', 'notifications.read_at')
            ->orderBy('users.name')->paginate(50);
        $readCount = DB::table('notifications')->where('data->campaign_id', $item->id)->whereNotNull('read_at')->count();

        return view('admin.notifications.report', ['campaign' => $item, 'users' => $users, 'readCount' => $readCount]);
    }

    public function send(Request $request, SiteNotificationService $service)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:'.(in_array($request->input('channel'), ['banner', 'both'], true) ? 500 : 2000)],
            'category' => ['required', 'in:message,feature,blog,system'],
            'audience' => ['required', 'in:all,yönetici,editör,kullanıcı'],
            'channel' => ['required', 'in:users,banner,both'],
            'url' => ['nullable', 'string', 'max:500', function ($attribute, $value, $fail) {
                if (! SafeNotificationUrl::allows($value)) $fail('Bağlantı / ile başlayan site içi bir yol veya http:// ya da https:// adresi olmalıdır.');
            }],
            'icon' => ['required', 'string', 'max:80', 'regex:/^bi-[a-z0-9-]+$/'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'banner_active' => ['nullable', 'boolean'],
        ]);

        $icons = ['message' => 'bi-chat-left-text', 'feature' => 'bi-stars', 'blog' => 'bi-journal-text', 'system' => 'bi-info-circle'];
        $count = null;
        if (in_array($data['channel'], ['users', 'both'], true)) {
            $campaignId = (string) Str::uuid();
            $campaign = NotificationCampaign::create([
                'id' => $campaignId,
                'created_by' => $request->user()->id,
                'title' => $data['title'],
                'message' => $data['message'],
                'category' => $data['category'],
                'audience' => $data['audience'],
            ]);
            $count = $service->sendToAudience(
                new SiteNotification($data['title'], $data['message'], $data['category'], $data['url'] ?? null, $icons[$data['category']], $campaignId),
                $data['audience']
            );
            $campaign->update(['recipient_count' => $count]);
            if ($count === 0) $campaign->delete();
        }

        if (in_array($data['channel'], ['banner', 'both'], true)) {
            WebBanner::query()->delete();
            WebBanner::create([
                'icon' => $data['icon'], 'title' => $data['title'], 'message' => $data['message'],
                'url' => $data['url'] ?? null, 'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null, 'is_active' => $request->boolean('banner_active'),
            ]);
        }

        if ($count === null) return back()->with('success', 'Web üst bant bildirimi kaydedildi.');

        return back()->with($count ? 'success' : 'error', $count
            ? "Bildirim {$count} kullanıcıya gönderildi.".($data['channel'] === 'both' ? ' Web üst bant bildirimi de kaydedildi.' : '')
            : 'Bu hedef kitlede etkin kullanıcı bulunamadı.');
    }

    public function open(Request $request, string $notification)
    {
        $this->authorizeAdmin();
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();
        $url = $item->data['url'] ?? null;

        return SafeNotificationUrl::allows($url)
            ? redirect($url)
            : redirect()->route('admin.notifications.index');
    }

    public function markRead(Request $request, string $notification)
    {
        $this->authorizeAdmin();
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return back()->with('success', 'Bildirim okundu olarak işaretlendi.');
    }

    public function markAllRead(Request $request)
    {
        $this->authorizeAdmin();
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Tüm bildirimler okundu olarak işaretlendi.');
    }

    public function destroy(Request $request, string $notification)
    {
        $this->authorizeAdmin();
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->delete();

        return back()->with('success', 'Bildirim silindi.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'yönetici', 403);
    }
}
