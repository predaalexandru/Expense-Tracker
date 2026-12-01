<?php

namespace App\Http\Controllers;

use App\Support\DashboardSummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardSummaryService $summaryService): View
    {
        return view('dashboard', ['summary' => $summaryService->summarize($request->user())]);
    }
}
