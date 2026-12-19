<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Services\DashboardLists;
use App\Services\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardStats $stats, DashboardLists $lists): View
    {
        $user = $request->user();

        return view('dashboard.lecturer', ['stats' => $stats->lecturer($user)] + $lists->lecturer($user));
    }
}
