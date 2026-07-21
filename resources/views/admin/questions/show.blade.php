@extends('layouts.admin')

@section('content')
<h3 class="mb-3">{{ $question->exists ? 'Edit' : 'Add' }} Question</h3>

<form method="POST" action="{{ $question->exists ? route('admin.questions.update',$question) : route('admin.questions.store') }}">
    @csrf
    @if($question->exists) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Slug</label>
            <input name="slug" class="form-control" value="{{ old('slug',$question->slug) }}" required>
        </div>
        <div class="col-md-8">
            <label class="form-label">Question Text</label>
            <input name="question_text" class="form-control" value="{{ old('question_text',$question->question_text) }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Type</label>
            <select name="question_type" class="form-select" required>
                @foreach(['boolean','text','select'] as $t)
                    <option value="{{ $t }}" @selected(old('question_type',$question->question_type)==$t)>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Options (CSV)</label>
            <input name="options" class="form-control"
                   value="{{ old('options', $question->options ? implode(',', json_decode($question->options,true)) : '') }}"
                   placeholder="Yes,No">
        </div>
        <div class="col-md-2">
            <label class="form-label">Weight</label>
            <input type="number" step="0.1" name="weight_default" class="form-control"
                   value="{{ old('weight_default',$question->weight_default) }}">
        </div>
        <div class="col-md-2">
            <label class="form-label">Sequence</label>
            <input type="number" name="sequence" class="form-control"
                   value="{{ old('sequence',$question->sequence ?? 0) }}" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_required" value="1"
                       @checked(old('is_required',$question->is_required))>
                <label class="form-check-label">Required</label>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mt-3">
            <ul class="mb-0">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="mt-3">
        <button class="btn btn-primary">Save</button>
        <a href="{{ route('admin.questions.index') }}" class="btn btn-secondary">Cancel</a>
    </div>
</form>
@endsection
