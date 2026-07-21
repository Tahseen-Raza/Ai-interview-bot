@extends('layouts.admin')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <h3 class="mb-0">Questions</h3>
</div>

<div class="table-responsive">
  <table class="table table-hover align-middle mb-0 questions-table">
    <thead>
      <tr>
        <th>Question</th>
        <th class="text-end">Sequence</th>
      </tr>
    </thead>
    <tbody>
      @forelse($questions as $q)
      <tr>
        <td class="question-text">{{ $q->question_text }}</td>
        <td class="text-end fw-semibold">{{ $q->sequence }}</td>
      </tr>
      @empty
      <tr>
        <td colspan="2" class="text-center text-muted py-5">No questions found.</td>
      </tr>
      @endforelse
    </tbody>
  </table>
</div>

{{-- Theme styling close to site colors --}}
<style>
  /* header strip like site red */
  .questions-table thead th{
      background:#d72b2b;      /* site red tone */
      color:#fff;
      border-color:#d72b2b;
  }
  .questions-table tbody tr:nth-child(even){
      background:#f7f7f7;
  }
  .questions-table tbody tr:hover{
      background:#ffe9e9;
  }
  .questions-table .question-text{
      max-width: 1000px;       /* long text handle */
      white-space: normal;
  }
</style>
@endsection
