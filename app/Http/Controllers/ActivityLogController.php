<?php
namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')->orderByDesc('created_at');

        if ($request->filled('module') && $request->module !== 'all') {
            $query->where('module', $request->module);
        }
        if ($request->filled('action') && $request->action !== 'all') {
            $query->where('action', $request->action);
        }
        if ($request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('record_label', 'like', "%{$q}%")
                    ->orWhere('user_name',   'like', "%{$q}%")
                    ->orWhere('note',        'like', "%{$q}%");
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // ✅ Per page support (default 50)
        $perPage = in_array((int) $request->get('per_page', 50), [25, 50, 100, 200])
            ? (int) $request->get('per_page', 50)
            : 50;

        $logs  = $query->paginate($perPage)->withQueryString();
        $users = \App\Models\User::orderBy('name')->get(['id', 'name']);

        $summary = ActivityLog::selectRaw("
            COUNT(*) as total,
            COUNT(CASE WHEN action = 'created'           THEN 1 END) as created_count,
            COUNT(CASE WHEN action = 'edited'            THEN 1 END) as edited_count,
            COUNT(CASE WHEN action = 'deleted'           THEN 1 END) as deleted_count,
            COUNT(CASE WHEN action = 'payment'           THEN 1 END) as payment_count,
            COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_count
        ")->first();

        return view('activity-logs.index', compact('logs', 'users', 'summary'));
    }

    public function show(ActivityLog $activityLog)
    {
        return response()->json([
            'status' => 'success',
            'log'    => [
                'module'       => $activityLog->module,
                'action'       => $activityLog->action,
                'record_label' => $activityLog->record_label,
                'user_name'    => $activityLog->user_name,
                'ip_address'   => $activityLog->ip_address,
                'note'         => $activityLog->note,
                'old_values'   => $activityLog->old_values,
                'new_values'   => $activityLog->new_values,
                // ✅ g:i:s A = 1:38:53 PM  (g = no leading zero on hour)
                'created_at'   => $activityLog->created_at->format('d M Y, g:i:s A'),
            ],
        ]);
    }
}