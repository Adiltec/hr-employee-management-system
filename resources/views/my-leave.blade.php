@extends('layout')
@section('title', 'My leave')
@section('body')
<h1 class="h4 mb-3">My leave</h1>
<div class="card mb-3"><div class="card-body"><p>{{ $left }} days of annual leave left this year. Weekends do not count.</p><form method="post" action="/my-leave" class="row g-3 align-items-end">@csrf
<div class="col-md-2"><label class="form-label" for="type">Type</label><select class="form-select" id="type" name="type">@foreach(\App\Models\Leave::TYPES as $t)<option @selected(old('type') === $t)>{{ $t }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label" for="first_day">First day</label><input class="form-control" id="first_day" type="date" name="first_day" value="{{ old('first_day') }}" required></div>
<div class="col-md-2"><label class="form-label" for="last_day">Last day</label><input class="form-control" id="last_day" type="date" name="last_day" value="{{ old('last_day') }}" required></div>
<div class="col-md-4"><label class="form-label" for="reason">Reason (optional)</label><input class="form-control" id="reason" name="reason" maxlength="255" value="{{ old('reason') }}"></div>
<div class="col-md-2"><button class="btn btn-primary w-100">Request</button></div></form></div></div>
<div class="card"><div class="card-body table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Days</th><th>Type</th><th class="num">Working days</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($leaves as $l)<tr><td>{{ $l->first_day->toDateString() }} to {{ $l->last_day->toDateString() }}</td><td>{{ $l->type }}</td><td class="num">{{ $l->days }}</td><td>{{ $l->status }}{{ $l->decider ? ' by '.$l->decider->name : '' }}</td><td class="text-end">@if($l->status === 'pending')<form method="post" action="/my-leave/{{ $l->id }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form>@endif</td></tr>@empty<tr><td colspan="5">No requests yet.</td></tr>@endforelse</tbody></table></div></div>
<div class="mt-3">{{ $leaves->links('pagination::bootstrap-5') }}</div>
@endsection
