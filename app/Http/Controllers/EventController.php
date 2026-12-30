<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function show(Request $request, Event $event)
    {
        abort_unless($event->isVisibleTo($request->user()), 404);

        return view('pages.event', [
            'event' => $event,
            'attending' => $event->attending(),
            'mine' => $request->user() ? $event->signups()->where('user_id', $request->user()->id)->first() : null,
        ]);
    }

    public function join(Request $request, Event $event)
    {
        $guests = (int) $request->validate(['guests' => ['required', 'integer', 'between:0,9']])['guests'];

        DB::transaction(function () use ($request, $event, $guests) {
            // Låser arrangementet, så to personer ikke kan ta den siste plassen samtidig.
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if (! $event->signupOpen()) {
                throw ValidationException::withMessages(['guests' => 'Påmeldingen er stengt.']);
            }

            $mine = $event->signups()->where('user_id', $request->user()->id)->first();
            $others = $event->attending() - ($mine ? 1 + $mine->guests : 0);
            if ($event->capacity && $others + 1 + $guests > $event->capacity) {
                $left = max(0, $event->capacity - $others);
                throw ValidationException::withMessages(['guests' => $left ? "Det er bare $left plasser igjen." : 'Arrangementet er fullt.']);
            }
            $event->signups()->updateOrCreate(['user_id' => $request->user()->id], ['guests' => $guests]);
        });

        return redirect()->route('event', $event)->with('status', 'Du er påmeldt.');
    }

    public function leave(Request $request, Event $event)
    {
        $event->signups()->where('user_id', $request->user()->id)->delete();

        return redirect()->route('event', $event)->with('status', 'Påmeldingen er avmeldt.');
    }

    public function calendar(Request $request, Event $event)
    {
        abort_unless($event->isVisibleTo($request->user()), 404);
        $text = fn (string $s) => str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], $s);
        $time = fn ($t) => $t->copy()->utc()->format('Ymd\THis\Z');

        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//DDTN//NO', 'BEGIN:VEVENT',
            "UID:event-{$event->id}@ddtn.no",
            'DTSTAMP:'.$time($event->updated_at),
            'DTSTART:'.$time($event->starts_at),
            'DTEND:'.$time($event->ends_at ?? $event->starts_at->copy()->addHours(2)),
            'SUMMARY:'.$text($event->title),
            'LOCATION:'.$text($event->place),
            'URL:'.route('event', $event),
            'END:VEVENT', 'END:VCALENDAR', '',
        ];

        return response(implode("\r\n", $lines))
            ->header('Content-Type', 'text/calendar; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="ddtn-arrangement.ics"');
    }
}
