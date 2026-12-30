<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index()
    {
        return view('admin.activities.index', ['activities' => Activity::orderBy('weekday')->orderBy('starts')->get()]);
    }

    public function create()
    {
        return view('admin.activities.form', ['activity' => new Activity]);
    }

    public function store(Request $request)
    {
        $activity = Activity::create($this->data($request));
        AuditLog::record("La til «{$activity->title}» i timeplanen");

        return redirect()->route('admin.activities.index')->with('status', 'Aktiviteten er lagt til.');
    }

    public function edit(Activity $activity)
    {
        return view('admin.activities.form', compact('activity'));
    }

    public function update(Request $request, Activity $activity)
    {
        $activity->update($this->data($request));
        AuditLog::record("Endret «{$activity->title}» i timeplanen");

        return redirect()->route('admin.activities.index')->with('status', 'Aktiviteten er lagret.');
    }

    public function destroy(Activity $activity)
    {
        $activity->delete();
        AuditLog::record("Slettet «{$activity->title}» fra timeplanen");

        return redirect()->route('admin.activities.index')->with('status', 'Aktiviteten er slettet.');
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'weekday' => ['required', 'integer', 'between:1,7'],
            'starts' => ['required', 'date_format:H:i'],
            'ends' => ['required', 'date_format:H:i', 'after:starts'],
            'title' => ['required', 'string', 'max:200'],
            'place' => ['required', 'string', 'max:200'],
        ]);
    }
}
