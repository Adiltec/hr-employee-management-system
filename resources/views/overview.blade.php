@extends('layout')
@section('title', 'Overview')
@section('body')
<h1 class="h4 mb-3">Today, {{ today()->format('j F Y') }}</h1>
<div class="row g-3 mb-3">@foreach(['Employees' => $staff, 'Clocked in' => $present, 'On leave' => $away->count(), 'Leave requests' => $pending->count()] as $label => $n)<div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-secondary">{{ $label }}</div><div class="stat">{{ $n }}</div></div></div></div>@endforeach</div>
<div class="card mb-3"><div class="card-body table-responsive"><h2 class="h5">Leave requests</h2><table class="table align-middle mb-0"><tbody>
@forelse($pending as $l)<tr><td><a href="/employees/{{ $l->employee_id }}">{{ $l->employee->name }}</a></td><td>{{ $l->type }}, {{ $l->days }} days<br><span class="text-secondary">{{ $l->first_day->toDateString() }} to {{ $l->last_day->toDateString() }}</span></td><td>{{ $l->reason }}</td><td class="text-end"><form method="post" action="/leaves/{{ $l->id }}">@csrf<button class="btn btn-sm btn-success" name="status" value="approved">Approve</button> <button class="btn btn-sm btn-outline-danger" name="status" value="rejected">Reject</button></form></td></tr>@empty<tr><td>No open requests.</td></tr>@endforelse</tbody></table></div></div>
<div class="card"><div class="card-body"><h2 class="h5">On leave today</h2>@forelse($away as $l)<div>{{ $l->employee->name }}, back after {{ $l->last_day->toDateString() }}</div>@empty<p class="mb-0">Nobody.</p>@endforelse</div></div>
@endsection
