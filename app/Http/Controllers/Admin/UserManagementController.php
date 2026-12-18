<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $today = today();
        $periodStart = $today->copy()->subDays(13)->startOfDay();
        $periodEnd = $today->copy()->endOfDay();
        $days = collect(range(13, 0))->map(fn ($offset) => $today->copy()->subDays($offset));

        $registrationCounts = User::whereBetween('created_at', [$periodStart, $periodEnd])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');
        $visitCounts = PageVisit::whereBetween('visited_at', [$periodStart, $periodEnd])
            ->selectRaw('DATE(visited_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(visited_at)')
            ->pluck('total', 'day');

        $query = User::query()->withCount(['pageVisits', 'blogComments'])->latest();
        if ($request->filled('q')) {
            $term = trim($request->query('q'));
            $query->where(fn ($users) => $users->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'));
        }
        if ($request->filled('role') && in_array($request->query('role'), ['yönetici', 'editör', 'kullanıcı'], true)) {
            $query->where('role', $request->query('role'));
        }
        if ($request->query('status') === 'suspended') {
            $query->where('is_suspended', true);
        } elseif ($request->query('status') === 'active') {
            $query->where('is_suspended', false);
        }
        $users = $query->paginate(25)->withQueryString();

        $topPages = PageVisit::select('path', DB::raw('COUNT(*) as visits'))
            ->whereBetween('visited_at', [$periodStart, $periodEnd])
            ->groupBy('path')->orderByDesc('visits')->take(8)->get();
        $topBlogs = PageVisit::query()->join('blogs', 'blogs.id', '=', 'page_visits.blog_id')
            ->select('blogs.id', 'blogs.title', 'blogs.slug', DB::raw('COUNT(*) as visits'))
            ->whereBetween('page_visits.visited_at', [$periodStart, $periodEnd])
            ->groupBy('blogs.id', 'blogs.title', 'blogs.slug')->orderByDesc('visits')->take(8)->get();

        return view('admin.users.index', [
            'users' => $users,
            'days' => $days,
            'registrationCounts' => $registrationCounts,
            'visitCounts' => $visitCounts,
            'registrationsToday' => User::whereDate('created_at', $today)->count(),
            'visitsToday' => PageVisit::whereDate('visited_at', $today)->count(),
            'uniqueVisitorsToday' => PageVisit::whereDate('visited_at', $today)->distinct('session_hash')->count('session_hash'),
            'suspendedCount' => User::where('is_suspended', true)->count(),
            'topPages' => $topPages,
            'topBlogs' => $topBlogs,
            'filters' => $request->only(['q', 'role', 'status']),
        ]);
    }

    public function show(User $user)
    {
        $this->authorizeAdmin();
        $user->loadCount(['pageVisits', 'blogComments']);

        $blogReads = PageVisit::query()->join('blogs', 'blogs.id', '=', 'page_visits.blog_id')
            ->where('page_visits.user_id', $user->id)
            ->select('blogs.id', 'blogs.title', 'blogs.slug', DB::raw('COUNT(*) as visits'), DB::raw('MAX(page_visits.visited_at) as last_visited_at'))
            ->groupBy('blogs.id', 'blogs.title', 'blogs.slug')
            ->orderByDesc('last_visited_at')->take(30)->get();
        $visits = $user->pageVisits()->with('blog:id,title,slug')->latest('visited_at')->paginate(50);

        return view('admin.users.show', compact('user', 'blogReads', 'visits'));
    }

    public function updateDetails(Request $request, User $user)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($data);

        return back()->with('success', 'Kullanıcı bilgileri güncellendi.');
    }

    public function updatePassword(Request $request, User $user)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:50', 'confirmed'],
        ], ['password.confirmed' => 'Şifre tekrarı eşleşmiyor.']);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('success', 'Kullanıcı şifresi güncellendi.');
    }

    public function impersonate(Request $request, User $user)
    {
        $this->authorizeAdmin();
        abort_if((int) $user->id === (int) auth()->id(), 403);
        abort_if($user->role === 'yönetici', 403, 'Başka bir yönetici hesabı görüntülenemez.');
        abort_if($user->is_suspended, 403, 'Askıya alınmış hesap görüntülenemez.');
        abort_if($request->session()->has('impersonator_id'), 409, 'Bir kullanıcı oturumu zaten açık.');

        $request->session()->put('impersonator_id', auth()->id());
        $request->session()->put('impersonated_user_id', $user->id);
        auth()->login($user);
        $request->session()->regenerate();

        return redirect('/')->with('impersonation_started', true);
    }

    public function updateRole(Request $request, User $user)
    {
        $this->authorizeAdmin();
        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Kendi yönetici yetkinizi bu ekrandan değiştiremezsiniz.');
        }
        $data = $request->validate(['role' => ['required', 'in:yönetici,editör,kullanıcı']]);

        if ($user->role === 'yönetici' && $data['role'] !== 'yönetici' && User::where('role', 'yönetici')->count() <= 1) {
            return back()->with('error', 'Sistemde en az bir yönetici bulunmalıdır.');
        }

        $user->update($data);

        return back()->with('success', 'Kullanıcı yetkisi güncellendi.');
    }

    public function updateSuspension(Request $request, User $user)
    {
        $this->authorizeAdmin();
        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Kendi hesabınızı askıya alamaz veya askıdan çıkaramazsınız.');
        }
        $data = $request->validate([
            'is_suspended' => ['required', 'boolean'],
            'suspension_reason' => ['nullable', 'string', 'max:500'],
        ]);
        $suspend = $request->boolean('is_suspended');

        if ($suspend && $user->role === 'yönetici' && User::where('role', 'yönetici')->where('is_suspended', false)->count() <= 1) {
            return back()->with('error', 'Sistemde en az bir etkin yönetici bulunmalıdır.');
        }

        $user->update([
            'is_suspended' => $suspend,
            'suspended_at' => $suspend ? now() : null,
            'suspension_reason' => $suspend ? ($data['suspension_reason'] ?? null) : null,
        ]);

        return back()->with('success', $suspend ? 'Kullanıcı hesabı askıya alındı.' : 'Kullanıcı hesabı yeniden etkinleştirildi.');
    }

    public function destroy(User $user)
    {
        $this->authorizeAdmin();
        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Kendi hesabınızı silemezsiniz.');
        }

        if ($user->role === 'yönetici' && User::where('role', 'yönetici')->count() <= 1) {
            return back()->with('error', 'Sistemde en az bir yönetici hesabı bulunmalıdır.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Kullanıcı hesabı silindi.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'yönetici', 403);
    }
}
