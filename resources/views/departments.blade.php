@extends('layout')
@section('title', 'Departments')
@section('body')
<h1 class="h4 mb-3">Departments</h1><div class="card" style="max-width: 36rem"><div class="card-body">
@foreach($departments->push(null) as $d)<form method="post" action="/departments{{ $d ? '/'.$d->id : '' }}" class="d-flex gap-2 align-items-center mb-2">@csrf @if($d) @method('PUT') @endif<input class="form-control" name="name" value="{{ $d?->name }}" aria-label="{{ $d ? 'Name' : 'New department' }}" placeholder="New department" required><span class="text-nowrap text-secondary">{{ $d ? $d->employees_count.' people' : '' }}</span><button class="btn btn-primary">{{ $d ? 'Save' : 'Add' }}</button></form>@endforeach
</div></div>
@endsection
