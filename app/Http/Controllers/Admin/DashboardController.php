<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'pending' => User::where('status', 'pending')->count(),
            'active' => User::where('status', 'active')->count(),
            'unread' => ContactMessage::whereNull('read_at')->count(),
            'published' => Article::published()->count(),
            'drafts' => Article::whereNull('published_at')->count(),
            'upcoming' => Event::upcoming()->count(),
            'waiting' => User::where('status', 'pending')->oldest()->take(5)->get(),
            'events' => Event::upcoming()->withCount('signups')->withSum('signups', 'guests')->take(5)->get(),
            'log' => AuditLog::with('user')->latest('id')->take(8)->get(),
        ]);
    }
}
