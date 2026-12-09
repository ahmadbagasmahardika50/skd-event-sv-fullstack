<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSecurityLogController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = SecurityLog::query()->latest('id');

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->input('event_type'));
        }

        if ($request->filled('search')) {
            $term = '%'.$request->input('search').'%';
            $query->where(function ($q) use ($term) {
                $q->where('email', 'like', $term)
                    ->orWhere('ip_address', 'like', $term)
                    ->orWhere('endpoint', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        $logs = $query->limit(150)->get();

        $summary = [
            'total' => SecurityLog::count(),
            'login_failed' => SecurityLog::where('event_type', 'login_failed')->count(),
            'forbidden' => SecurityLog::whereIn('event_type', ['forbidden', 'unauthorized'])->count(),
            'rate_limited' => SecurityLog::where('event_type', 'rate_limited')->count(),
            'system_error' => SecurityLog::where('event_type', 'system_error')->count(),
        ];

        return $this->ok([
            'summary' => $summary,
            'logs' => $logs,
        ]);
    }

    public function logClientForbidden(Request $request): JsonResponse
    {
        $attemptedPath = substr((string) $request->input('attempted_path', '/403'), 0, 200);

        SecurityLog::record(
            'forbidden',
            "Percobaan akses rute frontend terlarang: {$attemptedPath}",
            $request,
            $request->user()?->id,
            $request->user()?->email,
            403
        );

        return $this->ok(null);
    }
}