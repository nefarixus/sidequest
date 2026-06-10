<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Support\PgBool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = Notification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();
        return response()->json($notifications);
    }

    public function unreadCount(Request $request)
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->whereBool('is_read', false)
            ->count();
        return response()->json(['count' => $count]);
    }

    public function markRead(Request $request, $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
        DB::table('notifications')
            ->where('id', $notification->id)
            ->update(['is_read' => PgBool::raw(true), 'read_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Уведомление отмечено прочитанным.']);
    }

    public function markAllRead(Request $request)
    {
        DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->whereRaw('is_read IS FALSE')
            ->update(['is_read' => PgBool::raw(true), 'read_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Все уведомления прочитаны.']);
    }
}