<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class LogController extends Controller
{
    public function __invoke()
    {
        return view('admin.log', ['log' => AuditLog::with('user')->latest('id')->paginate(50)]);
    }
}
