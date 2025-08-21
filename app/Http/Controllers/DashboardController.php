<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $userTasks = Task::where('team_id', Auth::user()->currentTeam->id)
            ->where('assigned_user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();
        return view('dashboard', compact('userTasks'));
    }
}
