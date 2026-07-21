@extends('layouts.admin')

@section('content')
<h3 class="mb-3">Questions</h3>
@if(session('ok')) <div class="alert alert-success">{{ session('ok') }}</div> @endif

<a href="{{ route('admin.questions.create') }}" class="btn btn-primary mb-3">+ Add Question</a>

<table class="table table-striped">
    <thead>
        <tr>
            <th>#</th><th>Slug</th><th>Question</th><th>Type</th><th>Seq</th><th>Required</th><th></th>
        </tr>
    </thead>
    <tbody>
        @forelse($questions as $q)
        <tr>
            <td>{{ $q->id }}</td>
            <td>{{ $q->slug }}</td>
            <td>{{ Str::limit($q->question_text, 60) }}</td>
            <td>{{ $q->question_type }}</td>
            <td>{{ $q->sequence }}</td>
            <td>{{ $q->is_required ? 'Yes' : 'No' }}</td>
            <td class="text-end">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.questions.edit',$q) }}">Edit</a>
                <form action="{{ route('admin.questions.destroy',$q) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Delete this question?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="7">No questions yet.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $questions->links() }}
@endsection
