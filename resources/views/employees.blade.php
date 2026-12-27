@extends('layout')
@section('title', 'Employees')
@section('body')
<h1 class="h4 mb-3">Employees</h1>
<form class="row g-2 mb-3 align-items-center"><div class="col-auto"><input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Name, code or job" aria-label="Search"></div><div class="col-auto"><select class="form-select" name="department_id" aria-label="Department"><option value="">All departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div><div class="col-auto form-check ms-2"><input class="form-check-input" type="checkbox" id="left" name="left" value="1" @checked(request('left'))><label class="form-check-label" for="left">Include people who left</label></div><div class="col-auto"><button class="btn btn-primary">Search</button></div></form>
<div class="card mb-3"><div class="card-body"><div class="table-responsive"><table class="table"><thead><tr><th>Code</th><th>Name</th><th>Job</th><th>Department</th><th>Phone</th></tr></thead><tbody>
@forelse($employees as $e)<tr><td>{{ $e->code }}</td><td><a href="/employees/{{ $e->id }}">{{ $e->name }}</a>{{ $e->left_on ? ' (left)' : '' }}</td><td>{{ $e->job_title }}</td><td>{{ $e->department->name }}</td><td>{{ $e->phone }}</td></tr>@empty<tr><td colspan="5">Nobody found.</td></tr>@endforelse</tbody></table></div>
Export: @foreach(['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $f => $label)<a class="me-2" href="/employees-export/{{ $f }}?{{ http_build_query(request()->only('q', 'department_id', 'left')) }}">{{ $label }}</a>@endforeach</div></div>{{ $employees->links('pagination::bootstrap-5') }}
<div class="card"><div class="card-body"><h2 class="h5">Add employee</h2>@if($departments->isEmpty())<a href="/departments">Add a department first</a>@else @include('employee-form', ['record' => null]) @endif</div></div>
@endsection
