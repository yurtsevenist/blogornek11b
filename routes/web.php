<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\UserErrorController;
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
    return view('hakkimda');
});
Route::get('/iletisim', function () {
    return view('iletisim');
});
Route::get('/blog-yazilarim', [BlogController::class, 'list'])->name('blogs.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blogs.show');
Route::post('/blog/{slug}/reaction', [BlogController::class, 'react'])->middleware('throttle:30,1')->name('blogs.reaction');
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

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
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
