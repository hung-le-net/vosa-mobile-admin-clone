<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\MinningReport\SummaryByGoodOwnerService;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // $service = new SummaryByGoodOwnerService();
        // return $service->createReport(78);
        return view('welcome');
    }
}
