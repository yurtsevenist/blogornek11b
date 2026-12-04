<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserError;
use Illuminate\Http\Request;

class UserErrorController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'yönetici', 403);
    }

    public function index()
    {
        $this->authorizeAdmin();
        $status = request()->query('status', 'pending');
        $query = UserError::with('user')->latest('occurred_at');
        if (in_array($status, ['pending', 'resolved', 'archived'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }
        $errors = $query->paginate(25)->withQueryString();

        return view('admin.user-errors.index', compact('errors', 'status'));
    }

    public function show(UserError $userError)
    {
        $this->authorizeAdmin();

        return view('admin.user-errors.show', ['error' => $userError->load('user')]);
    }

    public function updateStatus(Request $request, UserError $userError)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'status' => ['required', 'in:pending,resolved,archived'],
        ]);
        $userError->update($data);

        return redirect()->back()->with('success', 'Hata kaydının durumu güncellendi.');
    }

    public function destroy(UserError $userError)
    {
        $this->authorizeAdmin();
        $userError->delete();

        return redirect()->route('admin.user-errors.index')->with('success', 'Hata kaydı kalıcı olarak silindi.');
    }
}
