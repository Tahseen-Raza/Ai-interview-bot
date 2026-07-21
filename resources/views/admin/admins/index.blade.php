@extends('layouts.admin')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <h3 class="mb-0">Admins</h3>
    <a href="{{ route('admin.admins.create') }}" class="btn btn-brand text-white">
        <i class="bi bi-plus-lg"></i> Add Admin
    </a>
</div>

@if(session('ok'))
    <div class="alert alert-success">{{ session('ok') }}</div>
@endif
@if(session('err'))
    <div class="alert alert-danger">{{ session('err') }}</div>
@endif

<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th style="width:70px">#</th>
                <th>Name</th>
                <th>Email</th>
                <th style="width:180px">Created</th>
                <th style="width:140px"></th>
            </tr>
        </thead>
        <tbody>
            @forelse($admins as $a)
                <tr>
                    <td>{{ $a->id }}</td>
                    <td>{{ $a->name }}</td>
                    <td>{{ $a->email }}</td>
                    <td>{{ $a->created_at->format('Y-m-d H:i') }}</td>
                    <td class="text-end">
    <div class="d-flex flex-column flex-sm-row gap-1 justify-content-end">
        <a class="btn btn-sm btn-outline-primary flex-fill" 
           href="{{ route('admin.admins.edit', $a) }}">
            Edit
        </a>

        @php $self = auth()->id() === $a->id; @endphp

        <form action="{{ route('admin.admins.destroy',$a) }}" method="POST" class="d-inline flex-fill"
              onsubmit="return confirm('Delete this admin?')">
            @csrf @method('DELETE')

            <button class="btn btn-sm btn-outline-danger w-100"
                    @if($self) disabled title="You cannot delete yourself" @endif>
                Delete
            </button>
        </form>
    </div>
</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No admins yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $admins->links() }}
@endsection
