<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        return view('admin.events.index', ['events' => Event::latest('starts_at')->paginate(20)]);
    }

    public function create()
    {
        return view('admin.events.form', ['event' => new Event(['visibility' => 'public'])]);
    }

    public function store(Request $request)
    {
        Event::create($this->data($request));

        return redirect()->route('admin.events.index')->with('status', 'Arrangementet er lagt til.');
    }

    public function edit(Event $event)
    {
        return view('admin.events.form', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $event->update($this->data($request));

        return redirect()->route('admin.events.index')->with('status', 'Arrangementet er lagret.');
    }

    public function destroy(Event $event)
    {
        $event->delete();

        return redirect()->route('admin.events.index')->with('status', 'Arrangementet er slettet.');
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'place' => ['required', 'string', 'max:200'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'visibility' => ['required', 'in:public,members'],
        ]);
    }
}
