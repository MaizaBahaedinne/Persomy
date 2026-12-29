<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $request->validate(['user' => ['nullable', 'integer'], 'action' => ['nullable', 'string', 'max:40']]);
        $logs = AuditLog::query()->with('user.admin')
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->integer('user')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->string('action') . '%'))
            ->latest('id')->paginate(50)->withQueryString();
        return view('admin.audit', ['logs' => $logs, 'users' => User::query()->with('admin')->get()->mapWithKeys(fn (User $u) => [$u->id => $u->name ?? ('#' . $u->id)])->sort()]);
    }
}
