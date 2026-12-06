<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Services\Security\SecurityActivityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    /**
     * Display platform security audit events and model activity logs.
     */
    public function index(Request $request, SecurityActivityService $securityActivity): View
    {
        $tab = $request->input('tab') === 'security' ? 'security' : 'activity';
        $search = trim((string) $request->input('search', ''));

        $activityQuery = Activity::with(['causer', 'subject']);
        if ($search !== '') {
            $activityQuery->where(function ($q) use ($search): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('log_name', 'like', "%{$search}%");
            });
        }
        $logs = $activityQuery->latest()->paginate(25, ['*'], 'page')->withQueryString();

        $securityQuery = SecurityLog::with(['user', 'business']);
        if ($search !== '') {
            $securityQuery->where(function ($q) use ($search): void {
                $q->where('event_type', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', static function ($userQuery) use ($search): void {
                        $userQuery->where('email', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }
        $securityLogs = $securityQuery->orderByDesc('created_at')->paginate(25, ['*'], 'security_page')->withQueryString();

        $securityCount = SecurityLog::count();
        $failedAuthCount24h = SecurityLog::whereIn('event_type', ['login_failed', 'login_locked', '2fa_failed'])
            ->where('created_at', '>=', now()->subHours(24))
            ->count();

        return view('admin.activity-logs.index', compact(
            'tab',
            'search',
            'logs',
            'securityLogs',
            'securityCount',
            'failedAuthCount24h',
            'securityActivity'
        ));
    }
}
