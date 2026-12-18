<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('student.notifications.index', [
            'notifications' => $request->user()->notifications()->latest('id')->paginate(20),
            'unread' => $request->user()->notifications()->unread()->count(),
        ]);
    }

    /** Menandai dibaca lalu membuka tujuan. Pencarian dibatasi pada milik pengguna (404 untuk milik orang lain). */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);

        if ($item->read_at === null) {
            $item->forceFill(['read_at' => now()])->save();
        }

        return redirect($item->url() ?? route('student.notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->notifications()->unread()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
