@extends('layouts.admin')

@section('content')
<h3 class="mb-3">Applicants</h3>

@if(session('ok'))
  <div class="alert alert-success py-2">{{ session('ok') }}</div>
@endif

<div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead class="table-light">
      <tr>
        <th style="width:70px;">#</th>
        <th style="min-width:160px;">Name</th>
        <th style="min-width:220px;">Email</th>
        <th style="min-width:140px;">Phone</th>
        <th style="min-width:160px;">Applied</th>
        <th style="min-width:160px;">Total Score</th>
        <th style="min-width:170px;">Status</th>
        <th style="width:90px;"></th>
      </tr>
    </thead>
    <tbody>
      @forelse($apps as $a)
      <tr>
        <td>{{ $a->id }}</td>
        <td>{{ $a->name }}</td>
        <td class="text-truncate" style="max-width:240px">{{ $a->email }}</td>
        <td>{{ $a->phone }}</td>
        <td>{{ $a->created_at->format('Y-m-d H:i') }}</td>
        <td>{{ $a->total_score ?? 0 }}</td>

        {{-- Status dropdown (inline update) --}}
        <td>
  
  @php $map=['approved'=>'success','rejected'=>'danger','pending'=>'secondary']; @endphp
<span class="badge text-bg-{{ $map[$a->email_status] ?? 'secondary' }}">
  {{ ucfirst($a->email_status ?? 'pending') }}
</span>

</td>


        <td class="text-end">
          <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applicants.show', $a) }}">View</a>
        </td>
      </tr>
      @empty
      <tr><td colspan="7" class="text-center text-muted py-4">No applicants found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="mt-2">
  {{ $apps->links() }}
</div>
@endsection
