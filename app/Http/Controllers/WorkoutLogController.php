<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class WorkoutLogController extends Controller
{
    public function index(?string $session = null): View
    {
        if ($session !== null) {
            return view('log.index', ['session' => $session]);
        }

        return $this->shell();
    }

    public function shell(): View
    {
        // The service worker caches this view. Account data comes from the authenticated API.
        return view('log.workout');
    }
}
