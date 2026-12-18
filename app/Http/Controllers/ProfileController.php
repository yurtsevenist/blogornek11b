<?php

namespace App\Http\Controllers;

use App\Models\BlogComment;
use App\Models\User;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function mine(Request $request)
    {
        return $this->commentsFor($request->user(), true);
    }

    public function show(User $user)
    {
        return $this->commentsFor($user, (int) auth()->id() === (int) $user->id);
    }

    private function commentsFor(User $user, bool $isOwner)
    {
        $comments = BlogComment::with('blog:id,title,slug')
            ->where('user_id', $user->id)
            ->when(! $isOwner, fn ($query) => $query->where('status', 'visible'))
            ->whereHas('blog', fn ($query) => $query->visibleToPublic())
            ->latest()
            ->paginate(20);

        return view('profile.show', compact('user', 'comments', 'isOwner'));
    }
}
