<?php

// app/Http/Controllers/Admin/DashboardController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Defaults: current month & year
        $month = (int) ($request->get('m') ?? now()->month);
        $year  = (int) ($request->get('y') ?? now()->year);

        // helper closure to avoid code repeat
        $scope = function () use ($year, $month) {
            return Applicant::query()
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month);
        };

        // NOTE: adjust these status values if your project uses different ones
        $total     = (clone $scope())->count();
        $approved  = (clone $scope())->where('email_status', 'approved')->count();
        $rejected  = (clone $scope())->where('email_status', 'rejected')->count();
        $pending   = (clone $scope())->where('email_status', 'pending')->count();

        // For month/year dropdowns
        $months = [
            1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'May',6=>'Jun',
            7=>'Jul',8=>'Aug',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dec'
        ];
        $years = range(now()->year, now()->year-5); // last 6 years

        return view('admin.dashboard', [
            'totalApplicants' => $total,
            'approvedCount'   => $approved,
            'rejectedCount'   => $rejected,
            'pendingCount'    => $pending,
            'month'           => $month,
            'year'            => $year,
            'months'          => $months,
            'years'           => $years,
            'monthLabel'      => Carbon::create($year,$month,1)->isoFormat('MMMM YYYY'),
        ]);
    }
}
