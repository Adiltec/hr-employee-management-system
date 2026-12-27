@extends('layout')
@section('title', 'Attendance')
@section('body')
<h1 class="h4 mb-3">Attendance</h1>@include('month', ['report' => 'attendance'])
<div class="card mb-3"><div class="card-body table-responsive"><table class="table mb-0"><thead><tr><th>Name</th><th class="num">Days present</th><th class="num">Hours</th><th class="num">Leave days</th></tr></thead><tbody>
@forelse($rows as $r)<tr><td><a href="/employees/{{ $r['employee']->id }}">{{ $r['employee']->name }}</a></td><td class="num">{{ $r['present'] }}</td><td class="num">{{ \App\Support\WorkTime::hours($r['minutes']) }}</td><td class="num">{{ $r['leave'] }}</td></tr>@empty<tr><td colspan="4">Nobody was employed in this month.</td></tr>@endforelse</tbody></table></div></div>
<div class="card"><div class="card-body"><h2 class="h5">Correct a day</h2><form method="post" action="/attendance" class="row g-3 align-items-end">@csrf
<div class="col-md-4"><label class="form-label" for="employee_id">Employee</label><select class="form-select" id="employee_id" name="employee_id">@foreach($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>{{ $e->name }}</option>@endforeach</select></div>
@foreach(['day' => ['Day', 'date'], 'came' => ['Came', 'time'], 'went' => ['Left', 'time']] as $f => [$label, $type])<div class="col-md-2"><label class="form-label" for="{{ $f }}">{{ $label }}</label><input class="form-control" id="{{ $f }}" name="{{ $f }}" type="{{ $type }}" value="{{ old($f) }}" @required($f !== 'went')></div>@endforeach
<div class="col-md-2"><button class="btn btn-primary w-100">Save</button></div></form></div></div>
@endsection
