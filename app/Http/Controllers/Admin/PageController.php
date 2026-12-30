<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function index()
    {
        return view('admin.pages.index', ['pages' => collect(Page::TITLES)->keys()->map(fn ($slug) => Page::current($slug))]);
    }

    public function edit(string $slug)
    {
        return view('admin.pages.form', ['page' => Page::current($slug)]);
    }

    public function update(Request $request, string $slug)
    {
        $page = Page::current($slug);
        $page->fill($request->validate(['body' => ['required', 'string', 'max:100000']]))->save();
        AuditLog::record("Endret siden «{$page->title()}»");

        return redirect()->route('admin.pages')->with('status', 'Siden er lagret.');
    }
}
