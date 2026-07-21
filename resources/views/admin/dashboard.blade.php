@extends('layouts.admin')

@php
    use App\Models\Applicant;

    // Fallbacks if controller didn't pass these
    $approvedCount = $approvedCount ?? Applicant::where('email_status','approved')->count();
    $rejectedCount = $rejectedCount ?? Applicant::where('email_status','rejected')->count();
    $pendingCount  = $pendingCount  ?? Applicant::where('email_status','pending')->count();

    // Total fallback (either sum of above or direct count)
    $totalApplicants = $totalApplicants ?? ($approvedCount + $rejectedCount + $pendingCount);
    // OR: $totalApplicants = $totalApplicants ?? Applicant::count();
@endphp


@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <h3 class="mb-0">Dashboard <span class="text-muted fs-6">({{ $monthLabel }})</span></h3>

    {{-- Month/Year filter --}}
    <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex gap-2">
        <select name="m" class="form-select form-select-sm">
            @foreach($months as $num=>$label)
                <option value="{{ $num }}" @selected($num==$month)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="y" class="form-select form-select-sm">
            @foreach($years as $y)
                <option value="{{ $y }}" @selected($y==$year)>{{ $y }}</option>
            @endforeach
        </select>
        <button class="btn btn-brand btn-sm text-white">Apply</button>
    </form>
</div>

<div class="row g-3">
    {{-- Row 1 --}}
    <div class="col-12 col-md-6">
        <div class="card stat-card shadow-sm border-0">
            <div class="card-body d-flex align-items-center">
                <div class="me-3 rounded-circle icon-wrap"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="small opacity-75">Total Applicants (month)</div>
                    <div class="fs-2 fw-bold mb-0">{{ number_format($totalApplicants) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="card bg-success text-white shadow-sm border-0">
            <div class="card-body d-flex align-items-center">
                <div class="me-3 rounded-circle icon-wrap" style="background:rgba(255,255,255,.2)"><i class="bi bi-check2-circle"></i></div>
                <div>
                    <div class="small opacity-75 text-white-50">Approved (month)</div>
                    <div class="fs-2 fw-bold mb-0">{{ number_format($approvedCount) }}</div>
                </div>
            </div>
        </div>
    </div>

   
    <div class="col-12 col-md-6">
        <div class="card bg-warning text-dark shadow-sm border-0">
            <div class="card-body d-flex align-items-center">
                <div class="me-3 rounded-circle icon-wrap" style="background:rgba(0,0,0,.08)"><i class="bi bi-hourglass-split"></i></div>
                <div>
                    <div class="small opacity-75">Pending (month)</div>
                    <div class="fs-2 fw-bold mb-0">{{ number_format($pendingCount) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2 --}}
    <div class="col-12 col-md-6">
        <div class="card bg-danger text-white shadow-sm border-0">
            <div class="card-body d-flex align-items-center">
                <div class="me-3 rounded-circle icon-wrap" style="background:rgba(255,255,255,.2)"><i class="bi bi-x-circle"></i></div>
                <div>
                    <div class="small opacity-75 text-white-50">Rejected (month)</div>
                    <div class="fs-2 fw-bold mb-0">{{ number_format($rejectedCount) }}</div>
                </div>
            </div>
        </div>
    </div>


</div>

<style>
.stat-card{
    background: royalblue;
    color:#fff;
}
.stat-card .icon-wrap{
    width:46px;height:46px;display:grid;place-items:center;color:#fff;
    background: rgba(255,255,255,.2); font-size:1.25rem;
}
</style>
@endsection
