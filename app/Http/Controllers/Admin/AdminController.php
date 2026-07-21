<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalApplicants = Applicant::count();
        return view('admin.dashboard', compact('totalApplicants'));
    }
}
