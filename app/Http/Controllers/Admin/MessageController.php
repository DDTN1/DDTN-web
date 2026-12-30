<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;

class MessageController extends Controller
{
    public function index()
    {
        return view('admin.messages', ['messages' => ContactMessage::latest()->paginate(20)]);
    }

    public function update(ContactMessage $message)
    {
        $message->forceFill(['read_at' => $message->read_at ? null : now()])->save();

        return back();
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return back()->with('status', 'Meldingen er slettet.');
    }
}
