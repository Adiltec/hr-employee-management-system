@extends('layout')
@section('title', $employee->name)
@section('body')
<h1 class="h4 mb-3">{{ $employee->name }}</h1><div class="card mb-3"><div class="card-body">@include('employee-form', ['record' => $employee])</div></div>
<div class="row g-3"><div class="col-lg-6"><div class="card h-100"><div class="card-body"><h2 class="h5">Leave</h2>@forelse($employee->leaves as $l)<div>{{ $l->first_day->toDateString() }} to {{ $l->last_day->toDateString() }}: {{ $l->type }}, {{ $l->status }}</div>@empty<p class="mb-0">None.</p>@endforelse</div></div></div>
<div class="col-lg-6"><div class="card h-100"><div class="card-body"><h2 class="h5">Payslips</h2>@forelse($employee->payslips as $p)<div><a href="/payslips/{{ $p->id }}">{{ $p->month }}</a>, Rs. {{ number_format($p->net_cents / 100, 2) }}</div>@empty<p class="mb-0">None.</p>@endforelse</div></div></div></div>
@endsection
