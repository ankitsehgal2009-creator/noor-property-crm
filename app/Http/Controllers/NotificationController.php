<?php

namespace App\Http\Controllers;

use App\Models\InboxNotification;

class NotificationController extends Controller
{
    public function index()
    {
        $items = InboxNotification::where('user_id', auth()->id())->latest()->paginate(30);
        return view('notifications', ['items' => $items, 'title' => __('Notifications'), 'active' => '']);
    }

    public function readAll()
    {
        InboxNotification::where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);
        return back();
    }
}
