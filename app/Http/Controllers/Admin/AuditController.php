<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'event' => ['nullable', Rule::in(AuditLog::EVENTS)],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = $filters['search'] ?? null;

        return Inertia::render('admin/Audit', [
            'filters' => ['event' => $filters['event'] ?? null, 'search' => $search],
            'events' => AuditLog::EVENTS,
            'logs' => AuditLog::with('user', 'actor', 'client')
                ->when($filters['event'] ?? null, fn ($query, $event) => $query->where('event', $event))
                ->when($search, fn ($query) => $query->where(fn ($query) => $query
                    ->where('ip', $search)
                    ->orWhere('meta->email', $search)
                    ->orWhereIn('user_id', UserController::search($search)->select('id'))))
                ->latest('id')->simplePaginate(50)->withQueryString()->through(fn (AuditLog $log) => $log->toProps()),
        ]);
    }
}
