<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Notifications\SiteNotification;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $messages = ContactMessage::with('user')->latest()->paginate(20);

        return view('admin.contact-messages.index', [
            'messages' => $messages,
            'unreadCount' => ContactMessage::whereNull('read_at')->count(),
        ]);
    }

    public function show(ContactMessage $contactMessage)
    {
        $this->authorizeAdmin();
        $contactMessage->load('user');
        if (! $contactMessage->read_at) {
            $contactMessage->update(['read_at' => now()]);
        }

        return view('admin.contact-messages.show', ['contactMessage' => $contactMessage]);
    }

    public function reply(Request $request, ContactMessage $contactMessage)
    {
        $this->authorizeAdmin();
        $data = $request->validate(['reply' => ['required', 'string', 'min:2', 'max:5000']]);
        $contactMessage->update(['admin_reply' => trim($data['reply']), 'replied_at' => now(), 'read_at' => $contactMessage->read_at ?? now()]);

        if ($contactMessage->user) {
            $contactMessage->user->notify(new SiteNotification(
                'Mesajınıza yanıt verildi',
                $contactMessage->admin_reply,
                'message',
                '/bildirimler',
                'bi-reply'
            ));
        }

        return redirect()->route('admin.contact-messages.show', $contactMessage)->with('success', 'Yanıt kaydedildi ve kullanıcıya bildirildi.');
    }

    public function destroy(ContactMessage $contactMessage)
    {
        $this->authorizeAdmin();
        $contactMessage->delete();

        return redirect()->route('admin.contact-messages.index')->with('success', 'Mesaj silindi.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'yönetici', 403);
    }
}
