<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\UserErrorController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\BlogCommentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\BlogCommentController as AdminBlogCommentController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Models\Blog;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [BlogController::class, 'index']);
Route::get('/hakkimda', function () {
    return view('hakkimda', ['settings' => \App\Models\SiteSetting::current()]);
});
Route::get('/iletisim', function () {
    return view('iletisim');
});
Route::post('/iletisim', [ContactMessageController::class, 'store'])->middleware('throttle:5,1')->name('contact-messages.store');
Route::get('/blog-yazilarim', [BlogController::class, 'list'])->name('blogs.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blogs.show');
Route::get('/blog/{slug}/comments', [BlogCommentController::class, 'index'])->middleware('throttle:60,1')->name('blogs.comments.index');
Route::post('/blog/{slug}/reaction', [BlogController::class, 'react'])->middleware('throttle:30,1')->name('blogs.reaction');
Route::get('/profilim', [ProfileController::class, 'mine'])->middleware('auth')->name('profile.mine');
Route::get('/bildirimler', [NotificationController::class, 'index'])->middleware('auth')->name('notifications.index');
Route::patch('/bildirimler/okundu', [NotificationController::class, 'markAllRead'])->middleware('auth')->name('notifications.read-all');
Route::get('/bildirimler/{notification}/ac', [NotificationController::class, 'open'])->middleware('auth')->name('notifications.open');
Route::patch('/bildirimler/{notification}/okundu', [NotificationController::class, 'markRead'])->middleware('auth')->name('notifications.read');
Route::delete('/bildirimler/{notification}', [NotificationController::class, 'destroy'])->middleware('auth')->name('notifications.destroy');
Route::get('/profil/{user}', [ProfileController::class, 'show'])->name('profiles.show');
Route::post('/blog/{slug}/comments', [BlogCommentController::class, 'store'])->middleware(['auth', 'throttle:8,1'])->name('blogs.comments.store');
Route::put('/yorumlar/{comment}', [BlogCommentController::class, 'update'])->middleware(['auth', 'throttle:12,1'])->name('comments.update');
Route::delete('/yorumlar/{comment}', [BlogCommentController::class, 'destroy'])->middleware('auth')->name('comments.destroy');
Route::post('/yorumlar/{comment}/reaction', [BlogCommentController::class, 'react'])->middleware(['auth', 'throttle:30,1'])->name('comments.reaction');
Route::post('/yorumlar/{comment}/report', [BlogCommentController::class, 'report'])->middleware(['auth', 'throttle:10,1'])->name('comments.report');
Route::get('/yorumlar/{comment}/replies', [BlogCommentController::class, 'replies'])->middleware('throttle:60,1')->name('comments.replies');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/yonetici-oturumuna-don', [ImpersonationController::class, 'stop'])->middleware('auth')->name('impersonation.stop');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/contact-messages', [AdminContactMessageController::class, 'index'])->name('contact-messages.index');
    Route::get('/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'show'])->name('contact-messages.show');
    Route::post('/contact-messages/{contactMessage}/reply', [AdminContactMessageController::class, 'reply'])->name('contact-messages.reply');
    Route::delete('/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
    Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/send', [AdminNotificationController::class, 'send'])->name('notifications.send');
    Route::post('/notifications/bulk-delete', [AdminNotificationController::class, 'bulkDestroy'])->name('notifications.bulk-delete');
    Route::get('/notifications/campaign/{campaign}/report', [AdminNotificationController::class, 'report'])->name('notifications.report');
    Route::patch('/notifications/read-all', [AdminNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/{notification}/open', [AdminNotificationController::class, 'open'])->name('notifications.open');
    Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markRead'])->name('notifications.read');
    Route::delete('/notifications/{notification}', [AdminNotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role');
    Route::patch('/users/{user}/suspension', [UserManagementController::class, 'updateSuspension'])->name('users.suspension');
    Route::put('/users/{user}/details', [UserManagementController::class, 'updateDetails'])->name('users.details');
    Route::put('/users/{user}/password', [UserManagementController::class, 'updatePassword'])->name('users.password');
    Route::post('/users/{user}/impersonate', [UserManagementController::class, 'impersonate'])->name('users.impersonate');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::get('/comments', [AdminBlogCommentController::class, 'index'])->name('comments.index');
    Route::patch('/comments/{comment}/status', [AdminBlogCommentController::class, 'updateStatus'])->name('comments.status');
    Route::patch('/comment-reports/{report}', [AdminBlogCommentController::class, 'updateReport'])->name('comments.reports.update');
    Route::delete('/comments/{comment}', [AdminBlogCommentController::class, 'destroy'])->name('comments.destroy');
    Route::get('/site-ayarlari', [SiteSettingController::class, 'edit'])->name('site-settings.edit');
    Route::put('/site-ayarlari', [SiteSettingController::class, 'update'])->name('site-settings.update');
    Route::get('/user-errors', [UserErrorController::class, 'index'])->name('user-errors.index');
    Route::get('/user-errors/{userError}', [UserErrorController::class, 'show'])->name('user-errors.show');
    Route::patch('/user-errors/{userError}/status', [UserErrorController::class, 'updateStatus'])->name('user-errors.status');
    Route::delete('/user-errors/{userError}', [UserErrorController::class, 'destroy'])->name('user-errors.destroy');
    Route::get('/blogs', [AdminBlogController::class, 'index'])->name('blogs.index');
    Route::get('/blogs/create', [AdminBlogController::class, 'create'])->name('blogs.create');
    Route::post('/blogs', [AdminBlogController::class, 'store'])->name('blogs.store');
    Route::post('/blog-images', [AdminBlogController::class, 'uploadImage'])->name('blogs.images.store');
    Route::get('/blogs/{blog}/edit', [AdminBlogController::class, 'edit'])->name('blogs.edit');
    Route::put('/blogs/{blog}', [AdminBlogController::class, 'update'])->name('blogs.update');
    Route::patch('/blogs/{blog}/publication', [AdminBlogController::class, 'togglePublication'])->name('blogs.publication.toggle');
    Route::patch('/blogs/{blog}/schedule', [AdminBlogController::class, 'schedulePublication'])->name('blogs.publication.schedule');
    Route::delete('/blogs/{blog}', [AdminBlogController::class, 'destroy'])->name('blogs.destroy');
});

Route::get('/admin/dashboard', function () {
    abort_unless(in_array(auth()->user()->role, ['yönetici', 'editör'], true), 403);

    $blogCount = Blog::count();
    $publishedBlogCount = Blog::visibleToPublic()->count();
    $scheduledBlogCount = Blog::where('is_published', true)
        ->where('published_at', '>', now())
        ->count();

    return view('admin.dashboard', [
        'userCount' => User::count(),
        'adminCount' => User::where('role', 'yönetici')->count(),
        'editorCount' => User::where('role', 'editör')->count(),
        'memberCount' => User::where('role', 'kullanıcı')->count(),
        'blogCount' => $blogCount,
        'publishedBlogCount' => $publishedBlogCount,
        'scheduledBlogCount' => $scheduledBlogCount,
        'draftBlogCount' => $blogCount - $publishedBlogCount - $scheduledBlogCount,
        'recentBlogs' => Blog::with('categories')->latest()->take(6)->get(),
    ]);
})->middleware('auth')->name('admin.dashboard');
