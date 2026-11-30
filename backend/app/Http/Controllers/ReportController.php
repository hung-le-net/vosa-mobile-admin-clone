<?php

namespace App\Http\Controllers;

use App\Models\Report;

class ReportController extends Controller
{
    public function show($uid)
    {
        $report = Report::where('uid', $uid)->first();
        if (!$report) {
            abort(404);
        }
        return view('report-web-view', compact('report'));
    }
}
