<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
        ]);
        $data['user_id'] = $request->user()?->id;
        ContactMessage::create($data);

        return back()->with('contact_success', 'Mesajınız bize ulaştı. Teşekkür ederiz.');
    }
}
