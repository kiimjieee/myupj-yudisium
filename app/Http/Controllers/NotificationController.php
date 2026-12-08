<?php

namespace App\Http\Controllers;

use App\Models\YudisiumNotification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()->notifications()->paginate(25);
        return view('notifications.index',compact('notifications'));
    }

    public function read(YudisiumNotification $notification)
    {
        abort_unless((int)$notification->user_id === (int)Auth::id(),403);
        $notification->update(['read_at'=>now()]);
        return $notification->application_id
            ? redirect()->route('applications.show',$notification->application_id)
            : back()->with('success','Notifikasi ditandai sudah dibaca.');
    }
}
